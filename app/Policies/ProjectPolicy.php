<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProjectPolicy
{
    // Ai xem được dự án thì bình luận được.
    public function view(User $user, Project $project): Response
    {
        return $project->roleOf($user) ? Response::allow() : Response::denyAsNotFound();
    }

    public function contribute(User $user, Project $project): bool
    {
        return in_array($project->roleOf($user), ['admin', 'member'], true);
    }

    public function manage(User $user, Project $project): bool
    {
        return $project->roleOf($user) === 'admin';
    }
}
