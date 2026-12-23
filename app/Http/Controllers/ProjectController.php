<?php

namespace App\Http\Controllers;

use App\Models\InboxItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function store(Request $request, Workspace $workspace)
    {
        Gate::authorize('manage', $workspace);
        $request->merge(['key' => Str::upper((string) $request->input('key'))]);
        $project = $workspace->projects()->create($request->validate([
            'name' => 'required|string|max:80',
            'key' => ['required', 'regex:/^[A-Z][A-Z0-9]{1,5}$/', Rule::unique('projects')->where('workspace_id', $workspace->id)],
            'is_private' => 'boolean',
            'folder_id' => ['nullable', Rule::exists('folders', 'id')->where('workspace_id', $workspace->id)],
        ]));
        Inertia::flash('message', __('Đã tạo dự án'));

        return redirect()->route('project', [$workspace, $project->key]);
    }

    /** Trang dự án; khi URL có số việc thì mở kèm bảng chi tiết. */
    public function show(Request $request, Workspace $workspace, Project $project, ?Task $task = null)
    {
        Gate::authorize('view', $project);
        $user = $request->user();
        // Mở việc là đã đọc các thông báo của việc đó.
        $task && InboxItem::where('user_id', $user->id)->where('task_id', $task->id)->whereNull('read_at')->update(['read_at' => now()]);

        return Inertia::render('Project', [
            'project' => fn () => [
                ...$project->only('id', 'name', 'key', 'description', 'is_private'),
                'role' => $project->roleOf($user),
            ],
            // ponytail: tải mọi việc của dự án một lần, phân trang khi dự án vượt vài nghìn việc.
            'tasks' => fn () => $project->tasks()->with(['assignees:id,name,avatar', 'labels:id,name,color', 'parent:id,title'])
                ->orderBy('position')->orderBy('id')
                ->get(['id', 'parent_id', 'number', 'title', 'status', 'priority', 'due_date', 'repeat', 'position', DB::raw("coalesce(description, '') <> '' as has_description")]),
            'assignable' => fn () => $project->assignableUsers(),
            'viewers' => fn () => $project->viewers(),
            'labels' => fn () => $workspace->labels()->get(['id', 'name', 'color']),
            'task' => fn () => $task ? $this->detail($task, $user, $project) : null,
        ]);
    }

    private function detail(Task $task, User $user, Project $project): array
    {
        $task->load(['creator:id,name', 'assignees:id,name,avatar', 'parent:id,number,title', 'subtasks:id,parent_id,number,title,status', 'comments.user:id,name,avatar', 'comments.files', 'files', 'events.user:id,name', 'labels:id,name,color', 'clickup:id,task_id,clickup_id']);
        $isAdmin = $project->roleOf($user) === 'admin';

        return [
            ...$task->only('id', 'number', 'title', 'description', 'status', 'priority', 'assignees', 'creator', 'parent', 'subtasks', 'repeat', 'labels', 'created_at'),
            'files' => $task->files->map->summary(),
            'events' => $task->events->map->only('id', 'field', 'old', 'new', 'user', 'created_at'),
            'start_date' => $task->start_date?->toDateString(),
            'due_date' => $task->due_date?->toDateString(),
            'clickup_url' => $task->clickup ? "https://app.clickup.com/t/{$task->clickup->clickup_id}" : null,
            'can_delete' => $isAdmin || ($task->creator_id === $user->id && $project->roleOf($user) === 'member'),
            'comments' => $task->comments->map(fn ($c) => [
                ...$c->only('id', 'body', 'mentions', 'created_at', 'user', 'author_name'),
                'files' => $c->files->map->summary(),
                'can_delete' => $isAdmin || $c->user_id === $user->id,
            ]),
        ];
    }

    public function settings(Workspace $workspace, Project $project)
    {
        Gate::authorize('manage', $project);

        return Inertia::render('ProjectSettings', [
            'project' => $project->only('id', 'name', 'key', 'description', 'is_private'),
            'members' => $project->members()->orderBy('name')->get()
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'avatar' => $u->avatar, 'role' => $u->pivot->role]),
            // Chủ sở hữu và quản trị workspace luôn có toàn quyền nên không cần thêm.
            'candidates' => $workspace->members()->wherePivotIn('role', ['member', 'guest'])
                ->whereNotIn('users.id', $project->members()->select('users.id'))->orderBy('name')->get()
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'avatar' => $u->avatar, 'role' => $u->pivot->role]),
            'guestIds' => $workspace->members()->wherePivot('role', 'guest')->pluck('users.id'),
        ]);
    }

    public function update(Request $request, Workspace $workspace, Project $project)
    {
        Gate::authorize('manage', $project);
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:20000',
            'is_private' => 'boolean',
        ]);
        $data['description'] = RichText::clean($data['description'] ?? null);
        $project->update($data);
        Inertia::flash('message', __('Đã lưu dự án'));

        return back();
    }

    public function destroy(Workspace $workspace, Project $project)
    {
        Gate::authorize('manage', $project);
        $project->delete();
        Inertia::flash('message', __('Đã chuyển dự án vào thùng rác'));

        return redirect()->route('workspace', $workspace);
    }

    public function setMember(Request $request, Workspace $workspace, Project $project, User $user)
    {
        Gate::authorize('manage', $project);
        $role = $request->validate(['role' => ['required', Rule::in(Project::ROLES)]])['role'];
        $workspaceRole = $workspace->roleOf($user) ?? abort(404);
        abort_if($workspaceRole === 'guest' && $role !== 'viewer', 422, __('Khách chỉ được xem và bình luận.'));
        $project->members()->syncWithoutDetaching([$user->id => ['role' => $role]]);
        Inertia::flash('message', __('Đã cập nhật người trong dự án'));

        return back();
    }

    public function removeMember(Workspace $workspace, Project $project, User $user)
    {
        Gate::authorize('manage', $project);
        $project->members()->detach($user);
        Inertia::flash('message', __('Đã xoá khỏi dự án'));

        return back();
    }
}
