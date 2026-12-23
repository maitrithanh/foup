<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Label;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\WorkspaceInvite;
use App\Support\IconUpload;
use App\Support\Mailing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class WorkspaceController extends Controller
{
    public function home(Request $request)
    {
        $workspace = $request->user()->lastWorkspace($request->session()->get('workspace'));

        return $workspace ? redirect()->route('workspace', $workspace) : Inertia::render('Home');
    }

    public function create(Request $request)
    {
        return Inertia::render('WorkspaceCreate', [
            'trashed' => $request->user()->workspaces()->onlyTrashed()->wherePivot('role', 'owner')->latest('workspaces.deleted_at')->get()
                ->map(fn (Workspace $w) => [...$w->only('id', 'name', 'icon'), 'days' => max(0, (int) ceil(now()->diffInDays($w->deleted_at->addDays(TrashController::DAYS))))]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80']);

        $workspace = DB::transaction(function () use ($data, $request) {
            $slug = Str::slug($data['name']) ?: 'workspace';
            if (Workspace::withTrashed()->where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(5));
            }
            $workspace = Workspace::create(['name' => $data['name'], 'slug' => $slug]);
            $workspace->members()->attach($request->user(), ['role' => 'owner']);

            return $workspace;
        });
        Inertia::flash('message', __('Đã tạo workspace'));

        return redirect()->route('workspace', $workspace);
    }

    /** Trang chủ workspace: việc đang mở được giao cho tôi. */
    public function show(Request $request, Workspace $workspace)
    {
        $user = $request->user();

        $visible = fn () => $workspace->projectsVisibleTo($user);

        return Inertia::render('MyTasks', [
            'progress' => $visible()->withCount([
                'tasks as total' => fn ($q) => $q->where('status', '!=', 'cancelled'),
                'tasks as done' => fn ($q) => $q->where('status', 'done'),
            ])->get()->map->only('id', 'name', 'key', 'total', 'done'),
            'recent' => Task::with(['project:id,key,name', 'assignees:id,name,avatar'])
                ->whereIn('project_id', $visible()->select('id')->reorder())
                ->latest('updated_at')->latest('id')->limit(8)->get(['id', 'project_id', 'number', 'title', 'status', 'updated_at']),
            'tasks' => Task::with('project:id,key,name')
                ->whereIn('project_id', $visible()->select('id')->reorder())
                ->whereHas('assignees', fn ($q) => $q->whereKey($user->id))
                ->whereNotIn('status', ['done', 'cancelled'])
                ->orderByRaw('due_date is null, due_date')->orderBy('id')
                ->get(['id', 'project_id', 'number', 'title', 'status', 'priority', 'due_date']),
        ]);
    }

    public function members(Request $request, Workspace $workspace)
    {
        return Inertia::render('WorkspaceMembers', [
            'members' => $workspace->members()->orderBy('name')->get()
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'avatar' => $u->avatar, 'role' => $u->pivot->role, 'joined_at' => $u->pivot->created_at]),
            'invitations' => $workspace->isManagedBy($request->user())
                ? $workspace->invitations()->where('expires_at', '>', now())->latest()->get()
                    ->map(fn (Invitation $i) => [...$i->only('id', 'email', 'role', 'expires_at'), 'url' => route('invite', $i->token)])
                : [],
        ]);
    }

    public function settings(Workspace $workspace)
    {
        return Inertia::render('WorkspaceSettings', [
            'labels' => $workspace->labels()->get(['id', 'name', 'color']),
            'mcpEnabled' => $workspace->mcp_enabled,
        ]);
    }

    public function update(Request $request, Workspace $workspace)
    {
        Gate::authorize('manage', $workspace);
        $workspace->update($request->validate([
            'name' => 'sometimes|required|string|max:80',
            'mcp_enabled' => 'sometimes|required|boolean',
        ]));
        Inertia::flash('message', $request->has('mcp_enabled') ? ($workspace->mcp_enabled ? __('Đã bật kết nối AI') : __('Đã tắt kết nối AI')) : __('Đã lưu workspace'));

        return back();
    }

    public function updateIcon(Request $request, Workspace $workspace)
    {
        Gate::authorize('manage', $workspace);
        $request->validate([
            'drawing' => ['required_without:file', 'integer', 'between:1,'.User::DRAWINGS],
            'file' => 'required_without:drawing|'.IconUpload::RULES,
        ]);
        $old = $workspace->icon;
        $workspace->icon = $request->file('file')?->store('workspaces', 'public') ?? (string) $request->integer('drawing');
        $workspace->save();
        IconUpload::delete($old);
        Inertia::flash('message', __('Đã đổi icon'));

        return back();
    }

    public function destroy(Request $request, Workspace $workspace)
    {
        Gate::authorize('own', $workspace);
        $request->validate(['confirm' => ['required', Rule::in([$workspace->name])]]);
        $workspace->delete();
        Inertia::flash('message', __('Đã chuyển workspace vào thùng rác'));

        return redirect('/');
    }

    public function updateLabel(Request $request, Workspace $workspace, Label $label)
    {
        Gate::authorize('manage', $workspace);
        $label->update($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:40', Rule::unique('labels')->where('workspace_id', $workspace->id)->ignore($label)],
            'color' => 'sometimes|required|integer|between:0,'.(Label::COLORS - 1),
        ]));
        Inertia::flash('message', __('Đã lưu nhãn'));

        return back();
    }

    public function destroyLabel(Workspace $workspace, Label $label)
    {
        Gate::authorize('manage', $workspace);
        $label->delete();
        Inertia::flash('message', __('Đã xoá nhãn :name', ['name' => $label->name]));

        return back();
    }

    public function updateMember(Request $request, Workspace $workspace, User $user)
    {
        Gate::authorize('manage', $workspace);
        $role = $request->validate(['role' => ['required', Rule::in([...Workspace::ROLES, 'owner'])]])['role'];

        DB::transaction(function () use ($request, $workspace, $user, $role) {
            $this->lockMembers($workspace);
            abort_if($this->freshRole($workspace, $user) === 'owner', 403);
            if ($role === 'owner') {
                // Chuyển quyền sở hữu: luôn có đúng một chủ sở hữu.
                abort_unless($this->freshRole($workspace, $request->user()) === 'owner', 403);
                $workspace->members()->updateExistingPivot($request->user()->id, ['role' => 'admin']);
            }
            $workspace->members()->updateExistingPivot($user->id, ['role' => $role]);
        });
        Inertia::flash('message', __('Đã đổi vai trò'));

        return back();
    }

    /** Quản trị xoá thành viên, hoặc thành viên tự rời đi. */
    public function removeMember(Request $request, Workspace $workspace, User $user)
    {
        $leaving = $user->is($request->user());
        $leaving || Gate::authorize('manage', $workspace);

        DB::transaction(function () use ($workspace, $user) {
            $this->lockMembers($workspace);
            abort_if($this->freshRole($workspace, $user) === 'owner', 403);
            // Cả dự án và việc trong thùng rác, để khôi phục sau này không trả lại quyền.
            $projects = $workspace->projects()->withTrashed()->pluck('id');
            DB::table('project_user')->whereIn('project_id', $projects)->where('user_id', $user->id)->delete();
            DB::table('task_user')->where('user_id', $user->id)
                ->whereIn('task_id', Task::withTrashed()->whereIn('project_id', $projects)->select('id'))->delete();
            $workspace->members()->detach($user);
        });

        Inertia::flash('message', $leaving ? __('Bạn đã rời :name', ['name' => $workspace->name]) : __('Đã xoá :name khỏi workspace', ['name' => $user->name]));

        return $leaving ? redirect('/') : back();
    }

    private function lockMembers(Workspace $workspace): void
    {
        DB::table('user_workspace')->where('workspace_id', $workspace->id)->lockForUpdate()->get();
    }

    private function freshRole(Workspace $workspace, User $user): string
    {
        return $workspace->members()->whereKey($user->id)->firstOrFail()->pivot->role;
    }

    public function invite(Request $request, Workspace $workspace)
    {
        Gate::authorize('manage', $workspace);
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'role' => ['required', Rule::in(Workspace::ROLES)],
        ]);
        if ($workspace->members()->where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => __('Người này đã ở trong workspace.')]);
        }
        // Mời lại cùng email thì thay liên kết cũ.
        $invitation = $workspace->invitations()->updateOrCreate(
            ['email' => $data['email']],
            ['role' => $data['role'], 'token' => Str::random(48), 'expires_at' => now()->addDays(7),
                'invited_by' => $request->user()->id],
        );
        if (! Mailing::enabled()) {
            Inertia::flash('message', __('Đã tạo lời mời'));

            return back();
        }
        try {
            Notification::route('mail', $invitation->email)->notify(new WorkspaceInvite($invitation->load('workspace', 'inviter')));
            Inertia::flash('message', __('Đã gửi lời mời tới :email', ['email' => $invitation->email]));
        } catch (Throwable $e) {
            report($e);
            Inertia::flash('message', __('Đã tạo lời mời nhưng chưa gửi được thư. Hãy sao chép liên kết để gửi.'));
        }

        return back();
    }

    public function revokeInvite(Workspace $workspace, Invitation $invitation)
    {
        Gate::authorize('manage', $workspace);
        $invitation->delete();
        Inertia::flash('message', __('Đã thu hồi lời mời'));

        return back();
    }

    public function showInvite(Request $request, string $token)
    {
        $invitation = Invitation::with('workspace', 'inviter')->whereHas('workspace')->where('token', $token)->where('expires_at', '>', now())->first();
        $user = $request->user();
        if ($invitation && ! $user) {
            // Đăng nhập hoặc đăng ký xong thì quay lại đây.
            redirect()->setIntendedUrl($request->url());
        }

        return Inertia::render('Invite', [
            'invite' => $invitation ? [
                ...$invitation->summary(),
                'email' => $invitation->email,
                'matches' => $invitation->isFor($user),
                'members' => $invitation->workspace->members()->count(),
            ] : null,
        ])->toResponse($request)->setStatusCode($invitation ? 200 : 404);
    }

    public function acceptInvite(Request $request, string $token)
    {
        $invitation = $this->findInvite($token);
        abort_unless($invitation->isFor($request->user()), 403);

        DB::transaction(function () use ($invitation, $request) {
            // Không ghi đè vai trò nếu đã là thành viên.
            DB::table('user_workspace')->insertOrIgnore([
                'workspace_id' => $invitation->workspace_id, 'user_id' => $request->user()->id,
                'role' => $invitation->role, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $invitation->delete();
        });

        Inertia::flash('message', __('Bạn đã vào :name', ['name' => $invitation->workspace->name]));

        return redirect()->route('workspace', $invitation->workspace);
    }

    public function declineInvite(Request $request, string $token)
    {
        $invitation = $this->findInvite($token);
        abort_unless($invitation->isFor($request->user()), 403);
        $invitation->delete();
        Inertia::flash('message', __('Đã từ chối lời mời'));

        // Trang lời mời không còn gì để xem sau khi từ chối.
        return url()->previous() === route('invite', $token) ? redirect('/') : back();
    }

    private function findInvite(string $token): Invitation
    {
        return Invitation::with('workspace')->whereHas('workspace')->where('token', $token)->where('expires_at', '>', now())->firstOrFail();
    }
}
