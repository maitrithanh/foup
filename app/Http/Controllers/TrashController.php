<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/** Thùng rác của một workspace. Ai xoá được thứ gì thì thấy, khôi phục và xoá hẳn được thứ đó. */
class TrashController extends Controller
{
    public const DAYS = 30;

    public function index(Request $request, Workspace $workspace)
    {
        $user = $request->user();
        $items = collect(['task', 'document', 'project'])
            // ponytail: 200 mục mới nhất mỗi loại; phân trang khi có người xoá nhiều hơn thế trong 30 ngày.
            ->flatMap(fn (string $type) => $this->query($workspace, $user, $type)->latest('deleted_at')->limit(200)->get()
                ->filter(fn (Model $item) => $this->allowed($user, $workspace, $item))
                ->map(fn (Model $item) => [
                    'type' => $type,
                    'id' => $item->id,
                    'title' => $item->title ?? $item->name,
                    'project' => $item instanceof Project ? null : $item->project->name,
                    'deleted_at' => $item->deleted_at,
                    'days' => max(0, (int) ceil(now()->diffInDays($item->deleted_at->addDays(self::DAYS)))),
                ]))
            ->sortByDesc('deleted_at')->values();

        return Inertia::render('Trash', ['items' => $items, 'days' => self::DAYS]);
    }

    public function restore(Request $request, Workspace $workspace, string $type, int $id)
    {
        $item = $this->find($request, $workspace, $type, $id);
        $item->restore();
        Inertia::flash('message', __('Đã khôi phục “:name”', ['name' => $item->title ?? $item->name]));

        return back();
    }

    public function destroy(Request $request, Workspace $workspace, string $type, int $id)
    {
        $item = $this->find($request, $workspace, $type, $id);
        $item->forceDelete();
        Inertia::flash('message', __('Đã xoá vĩnh viễn “:name”', ['name' => $item->title ?? $item->name]));

        return back();
    }

    public function restoreWorkspace(Request $request, int $id)
    {
        $workspace = $this->trashedWorkspace($request, $id);
        $workspace->restore();
        Inertia::flash('message', __('Đã khôi phục :name', ['name' => $workspace->name]));

        return redirect()->route('workspace', $workspace);
    }

    public function destroyWorkspace(Request $request, int $id)
    {
        $workspace = $this->trashedWorkspace($request, $id);
        $workspace->forceDelete();
        Inertia::flash('message', __('Đã xoá vĩnh viễn :name', ['name' => $workspace->name]));

        return back();
    }

    private function trashedWorkspace(Request $request, int $id): Workspace
    {
        $workspace = Workspace::onlyTrashed()->findOrFail($id);
        abort_unless($workspace->roleOf($request->user()) === 'owner', 404);

        return $workspace;
    }

    private function find(Request $request, Workspace $workspace, string $type, int $id): Model
    {
        $item = $this->query($workspace, $request->user(), $type)->findOrFail($id);
        abort_unless($this->allowed($request->user(), $workspace, $item), 403);

        return $item;
    }

    private function query(Workspace $workspace, User $user, string $type): Builder
    {
        $visible = $workspace->projectsVisibleTo($user)->reorder();

        return match ($type) {
            'project' => $visible->onlyTrashed(),
            'document' => Document::onlyTrashed()->with('project')->whereIn('project_id', $visible->select('id')),
            // Việc con bị xoá theo việc cha thì đi cùng việc cha.
            'task' => Task::onlyTrashed()->with('project')->whereIn('project_id', $visible->select('id'))
                ->where(fn ($q) => $q->whereNull('parent_id')->orWhereHas('parent')),
        };
    }

    private function allowed(User $user, Workspace $workspace, Model $item): bool
    {
        $project = $item instanceof Project ? $item : $item->project;
        $project->setRelation('workspace', $workspace);

        return Gate::forUser($user)->allows('manage', $project)
            || (! $item instanceof Project && $item->creator_id === $user->id && Gate::forUser($user)->allows('contribute', $project));
    }
}
