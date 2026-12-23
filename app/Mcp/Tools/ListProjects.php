<?php

namespace App\Mcp\Tools;

use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('List the workspaces and projects this user can access, and who the user is. Call this first.')]
#[IsReadOnly]
class ListProjects extends FoupTool
{
    public function handle(): Response
    {
        return Response::json([
            'user' => $this->user()->only('id', 'name'),
            'workspaces' => $this->workspaces()->get()->map(fn ($w) => [
                ...$w->only('slug', 'name'),
                'role' => $w->roleOf($this->user()),
                'projects' => $this->projects($w)->get()->map->only('key', 'name', 'is_private'),
            ]),
        ]);
    }
}
