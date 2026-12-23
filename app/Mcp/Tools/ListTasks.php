<?php

namespace App\Mcp\Tools;

use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('List tasks in a workspace, soonest due date first. Filter by project, status, assignee or title.')]
#[IsReadOnly]
class ListTasks extends FoupTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'project' => $schema->string()->description('Project key. Omit for every project.'),
            'status' => $schema->array()->items($schema->string()->enum(Task::STATUSES))->description('Omit for every status.'),
            'assigned_to_me' => $schema->boolean(),
            'query' => $schema->string()->description('Text to find in the title'),
            'page' => $schema->integer()->description('Page number, 50 tasks a page. Starts at 1.'),
        ];
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'status' => 'nullable|array',
            'status.*' => Rule::in(Task::STATUSES),
            'assigned_to_me' => 'nullable|boolean',
            'query' => 'nullable|string|max:255',
            'page' => 'nullable|integer|min:1',
        ]);
        $projects = $request->get('project')
            ? [$this->project($request->get('workspace'), $request->get('project'))->id]
            : $this->projects($this->workspace($request->get('workspace')))->select('id')->reorder();
        $tasks = Task::with(['project:id,key', 'assignees:id,name'])
            ->whereIn('project_id', $projects)
            ->when($data['status'] ?? null, fn ($q, $status) => $q->whereIn('status', $status))
            ->when($data['assigned_to_me'] ?? false, fn ($q) => $q->whereHas('assignees', fn ($q) => $q->whereKey($this->user()->id)))
            ->when($data['query'] ?? null, fn ($q, $text) => $q->where('title', 'like', '%'.addcslashes($text, '%_\\').'%'))
            ->orderByRaw('due_date is null, due_date')->orderBy('id')
            ->paginate(50, page: $data['page'] ?? 1);

        return Response::json([
            'total' => $tasks->total(),
            'page' => $tasks->currentPage(),
            'last_page' => $tasks->lastPage(),
            'tasks' => $tasks->getCollection()->map(fn (Task $t) => [
                'task' => "{$t->project->key}-{$t->number}",
                ...$t->only('title', 'status', 'priority'),
                'due_date' => $t->due_date?->toDateString(),
                'assignees' => $t->assignees->map->only('id', 'name'),
            ]),
        ]);
    }
}
