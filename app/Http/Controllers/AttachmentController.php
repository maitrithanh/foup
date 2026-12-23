<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AttachmentController extends Controller
{
    /** Tệp chèn trong mô tả hoặc tài liệu; trình soạn thảo cần địa chỉ ngay nên trả JSON. */
    public function store(Request $request, Workspace $workspace, Project $project)
    {
        Gate::authorize('contribute', $project);
        $request->validate(['file' => ['required', ...Attachment::rules()]]);

        return response()->json(Attachment::upload($project->id, $request->file('file'), $request->user())->summary(), 201);
    }

    public function attach(Request $request, Workspace $workspace, Project $project, Task $task)
    {
        Gate::authorize('contribute', $project);
        $request->validate(['file' => ['required', ...Attachment::rules()]]);
        $file = Attachment::upload($project->id, $request->file('file'), $request->user(), ['task_id' => $task->id]);
        $task->record($request->user(), 'files', null, $file->name);
        Inertia::flash('message', __('Đã đính kèm :name', ['name' => $file->name]));

        return back();
    }

    public function show(Attachment $attachment)
    {
        $this->authorizeView($attachment);
        $image = in_array($attachment->mime, Attachment::IMAGES, true);

        return Storage::disk('local')->response($attachment->path, $attachment->name, [
            'Content-Type' => $attachment->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
            // Người lạ có thể tải lên bất cứ gì, nên chỉ ảnh và PDF được mở thẳng trong trình duyệt.
            ...($attachment->mime === 'application/pdf' ? [] : ['Content-Security-Policy' => "default-src 'none'; sandbox"]),
        ], $image || $attachment->mime === 'application/pdf' ? 'inline' : 'attachment');
    }

    public function destroy(Request $request, Attachment $attachment)
    {
        $this->authorizeView($attachment);
        $user = $request->user();
        $project = $attachment->project;
        abort_unless($attachment->user_id === $user->id || Gate::allows('manage', $project), 403);
        if ($attachment->task_id && ! $attachment->comment_id) {
            Task::find($attachment->task_id)?->record($user, 'files', $attachment->name, null);
        }
        Attachment::purge(Attachment::whereKey($attachment->id));
        Inertia::flash('message', __('Đã xoá :name', ['name' => $attachment->name]));

        return back();
    }

    private function authorizeView(Attachment $attachment): void
    {
        $attachment->load('project.workspace');
        // Dự án hoặc workspace đang ở thùng rác thì tệp cũng không mở được.
        abort_unless($attachment->project?->workspace, 404);
        Gate::authorize('view', $attachment->project);
    }
}
