<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Get one task with its description (HTML), subtasks and comments.')]
#[IsReadOnly]
class GetTask extends FoupTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'task' => $schema->string()->description('Task reference, for example WEB-2')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $task = $this->task($request->get('workspace'), $request->get('task'));
        $task->load(['parent:id,number', 'subtasks', 'assignees:id,name', 'labels', 'files', 'comments.user:id,name']);
        $key = $task->project->key;

        return Response::json([
            'task' => "$key-{$task->number}",
            ...$task->only('title', 'description', 'status', 'priority', 'repeat'),
            'labels' => $task->labels->pluck('name'),
            'files' => $task->files->map->only('name', 'size'),
            'start_date' => $task->start_date?->toDateString(),
            'due_date' => $task->due_date?->toDateString(),
            'assignees' => $task->assignees->map->only('id', 'name'),
            'parent' => $task->parent ? "$key-{$task->parent->number}" : null,
            'subtasks' => $task->subtasks->map(fn ($s) => ['task' => "$key-{$s->number}", ...$s->only('title', 'status')]),
            'comments' => $task->comments->map(fn ($c) => ['author' => $c->user?->name ?? $c->author_name, 'body' => $c->body, 'created_at' => $c->created_at]),
            'url' => $this->taskUrl($task->project, $task),
        ]);
    }
}
