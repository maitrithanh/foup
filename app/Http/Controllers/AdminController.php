<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Quản trị hệ thống: tài khoản và danh sách workspace, không đọc được nội dung công việc. */
class AdminController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('q')->trim()->value();
        $like = '%'.addcslashes($search, '%_\\').'%';

        return Inertia::render('Admin', [
            'q' => $search,
            'accounts' => User::withCount('workspaces')
                ->when($search !== '', fn ($q) => $q->whereAny(['name', 'email'], 'like', $like))
                ->orderBy('name')->paginate(50)->withQueryString()
                ->through(fn (User $u) => [
                    ...$u->only('id', 'name', 'email', 'avatar', 'is_admin', 'workspaces_count'),
                    'locked' => $u->locked_at !== null,
                ]),
            'allWorkspaces' => Workspace::withCount(['members', 'projects'])
                ->with(['members' => fn ($q) => $q->wherePivot('role', 'owner')])
                ->orderBy('name')->paginate(50, pageName: 'wpage')->withQueryString()
                ->through(fn (Workspace $w) => [
                    ...$w->only('id', 'name', 'icon', 'members_count', 'projects_count'),
                    'owner' => $w->members->first()?->name,
                ]),
        ]);
    }

    public function updateUser(Request $request, User $user)
    {
        // Không tự khoá hay tự hạ quyền, nên luôn còn ít nhất một quản trị hệ thống.
        abort_if($user->is($request->user()), 403);
        $data = $request->validate(['is_admin' => 'sometimes|required|boolean', 'locked' => 'sometimes|required|boolean']);
        if (array_key_exists('is_admin', $data)) {
            $user->is_admin = $data['is_admin'];
        }
        if (array_key_exists('locked', $data)) {
            $user->locked_at = $data['locked'] ? now() : null;
        }
        $user->save();
        Inertia::flash('message', __('Đã cập nhật tài khoản'));

        return back();
    }
}
