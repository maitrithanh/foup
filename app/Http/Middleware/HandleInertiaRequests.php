<?php

namespace App\Http\Middleware;

use App\Models\Attachment;
use App\Models\InboxItem;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Mailing;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'user' => fn () => ($user = $request->user()) ? [...$user->only('id', 'name', 'email', 'avatar', 'is_admin'), 'verified' => $user->hasVerifiedEmail()] : null,
            'mail' => Mailing::enabled(),
            'maxUpload' => Attachment::maxBytes(),
            'workspaces' => fn () => $request->user()?->workspaces()->orderBy('name')->get(['workspaces.id', 'name', 'slug', 'icon'])
                ->map->only('id', 'name', 'slug', 'icon') ?? [],
            'invites' => fn () => $request->user()?->pendingInvitations()->map->summary() ?? [],
            'inbox' => fn () => $request->user() ? InboxItem::summary($request->user()) : null,
            'workspace' => fn () => $this->workspace($request),
        ];
    }

    private function workspace(Request $request): ?array
    {
        $workspace = $request->route('workspace');
        $user = $request->user();
        // Trang lỗi cũng đi qua đây: không chia sẻ gì cho người ngoài workspace.
        if (! $workspace instanceof Workspace || ! $user || ! $workspace->roleOf($user)) {
            return null;
        }

        return [
            'id' => $workspace->id,
            'icon' => $workspace->icon,
            'name' => $workspace->name,
            'slug' => $workspace->slug,
            'role' => $workspace->roleOf($user),
            'folders' => $this->folders($workspace, $user),
            'projects' => $workspace->projectsVisibleTo($user)
                ->withCount(['tasks as open_tasks' => fn ($q) => $q->whereNotIn('status', ['done', 'cancelled'])])
                ->get()->map->only('id', 'name', 'key', 'is_private', 'folder_id', 'open_tasks'),
        ];
    }

    /** Người thường chỉ thấy thư mục có dự án mà họ xem được. */
    private function folders(Workspace $workspace, User $user): Collection
    {
        return $workspace->folders()
            ->unless($workspace->isManagedBy($user), fn ($q) => $q->whereIn(
                'id', $workspace->projectsVisibleTo($user)->reorder()->whereNotNull('folder_id')->select('folder_id')
            ))
            ->orderBy('name')->get(['id', 'name', 'icon', 'color']);
    }
}
