<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description("Get a project's description, the user's role in it, the people who can be assigned tasks, and its documents.")]
#[IsReadOnly]
class GetProject extends FoupTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'project' => $schema->string()->description('Project key, for example WEB')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $project = $this->project($request->get('workspace'), $request->get('project'));

        return Response::json([
            ...$project->only('key', 'name', 'description', 'is_private'),
            'role' => $project->roleOf($this->user()),
            'assignable_people' => $project->assignableUsers()->map(fn ($u) => ['id' => $u['id'], 'name' => $u['name']]),
            'documents' => $project->documents()->latest('updated_at')->get(['id', 'title', 'updated_at']),
        ]);
    }
}
