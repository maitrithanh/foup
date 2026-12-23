<?php

namespace App\Mcp\Tools;

use App\Support\RichText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a task, or a subtask when parent is given.')]
class CreateTask extends FoupTool
{
    protected const WRITES = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'project' => $schema->string()->description('Project key')->required(),
            'title' => $schema->string()->required(),
            ...UpdateTask::fields($schema),
            'parent' => $schema->string()->description('Parent task reference, for example WEB-2. A subtask cannot have subtasks.'),
        ];
    }

    public function handle(Request $request): Response
    {
        $project = $this->project($request->get('workspace'), $request->get('project'));
        $this->authorizeContribute($project);
        $data = $request->validate(['title' => 'required|string|max:255', 'parent' => 'nullable|string']);
        $parent = null;
        if ($data['parent'] ?? null) {
            $parent = $this->task($request->get('workspace'), $data['parent']);
            if ($parent->project_id !== $project->id || $parent->parent_id) {
                throw ValidationException::withMessages(['parent' => 'The parent must be a top-level task in the same project.']);
            }
        }
        $fields = Arr::whereNotNull(Arr::only($request->all(), UpdateTask::FIELDS));
        if (isset($fields['description'])) {
            $fields['description'] = RichText::fromMarkdown($request->string('description'));
        }
        $task = DB::transaction(function () use ($project, $data, $parent, $fields) {
            $task = $project->addTask($this->user(), ['title' => $data['title'], 'parent_id' => $parent?->id]);
            $project->updateTask($task, $fields, $this->user());

            return $task;
        });

        return Response::json(['task' => "{$project->key}-{$task->number}", 'url' => $this->taskUrl($project, $task)]);
    }
}
