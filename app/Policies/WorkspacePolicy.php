<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\Response;

class WorkspacePolicy
{
    // 404 thay vì 403 để không lộ workspace nào đang tồn tại.
    public function view(User $user, Workspace $workspace): Response
    {
        return $workspace->roleOf($user) ? Response::allow() : Response::denyAsNotFound();
    }

    public function manage(User $user, Workspace $workspace): bool
    {
        return $workspace->isManagedBy($user);
    }

    public function own(User $user, Workspace $workspace): bool
    {
        return $workspace->roleOf($user) === 'owner';
    }
}
