<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\Workspace;
use App\Support\IconUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FolderController extends Controller
{
    public function store(Request $request, Workspace $workspace)
    {
        return $this->save($request, $workspace, $workspace->folders()->make());
    }

    public function update(Request $request, Workspace $workspace, Folder $folder)
    {
        return $this->save($request, $workspace, $folder);
    }

    private function save(Request $request, Workspace $workspace, Folder $folder)
    {
        Gate::authorize('manage', $workspace);
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'icon' => ['nullable', 'string', Rule::when(fn ($input) => $input->icon !== $folder->icon, 'regex:/^[a-zA-Z0-9]{1,20}$/')],
            'color' => 'nullable|integer|between:0,7',
            'file' => 'nullable|'.IconUpload::RULES,
            // Biểu mẫu kèm ảnh không gửi được mảng rỗng nên gửi null.
            'project_ids' => 'present|nullable|array',
            'project_ids.*' => ['integer', Rule::exists('projects', 'id')->where('workspace_id', $workspace->id)],
        ]);
        $old = $folder->icon;
        $icon = $request->file('file')?->store('folders', 'public') ?? $data['icon'] ?? null;
        DB::transaction(function () use ($workspace, $folder, $data, $icon) {
            $folder->fill(['name' => $data['name'], 'color' => $data['color'] ?? null, 'icon' => $icon])->save();
            $workspace->projects()->where('folder_id', $folder->id)->update(['folder_id' => null]);
            $workspace->projects()->whereIn('id', $data['project_ids'] ?? [])->update(['folder_id' => $folder->id]);
        });
        if ($old !== $icon) {
            IconUpload::delete($old);
        }
        Inertia::flash('message', $folder->wasRecentlyCreated ? __('Đã tạo thư mục') : __('Đã lưu thư mục'));

        return back();
    }

    public function destroy(Workspace $workspace, Folder $folder)
    {
        Gate::authorize('manage', $workspace);
        $count = DB::transaction(function () use ($folder) {
            // Dự án vào thùng rác; khôi phục thì nằm ngoài, vì thư mục không còn.
            $count = $folder->projects()->delete();
            $folder->delete();

            return $count;
        });
        IconUpload::delete($folder->icon);
        Inertia::flash('message', $count ? __('Đã xoá thư mục và chuyển :count dự án vào thùng rác', ['count' => $count]) : __('Đã xoá thư mục'));

        // Trang đang mở có thể thuộc một dự án vừa xoá.
        return $count ? redirect()->route('workspace', $workspace) : back();
    }
}
