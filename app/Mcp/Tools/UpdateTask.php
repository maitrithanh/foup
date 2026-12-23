<?php

namespace App\Mcp\Tools;

use App\Models\Task;
use App\Support\RichText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Description('Change a task. Only the fields you send are changed.')]
#[IsIdempotent]
class UpdateTask extends FoupTool
{
    protected const WRITES = true;

    /** Các trường AI được sửa ngoài tiêu đề; kiểm tra giá trị nằm ở Project::updateTask(). */
    public const FIELDS = ['description', 'status', 'priority', 'assignee_ids', 'labels', 'repeat', 'start_date', 'due_date'];

    public static function fields(JsonSchema $schema): array
    {
        return [
            'description' => $schema->string()->description('Markdown. Replaces the whole description. Tables and images are not supported.'),
            'status' => $schema->string()->enum(Task::STATUSES),
            'priority' => $schema->string()->enum(Task::PRIORITIES),
            'assignee_ids' => $schema->array()->items($schema->integer())->description('Full list of assignees; ids come from get_project. Replaces the current list.'),
            'labels' => $schema->array()->items($schema->string())->description('Full list of label names. Unknown names are created. Replaces the current list.'),
            'repeat' => $schema->string()->enum(Task::REPEATS)->nullable()->description('When the task is done, the next one is created automatically. null to stop.'),
            'start_date' => $schema->string()->nullable()->description('YYYY-MM-DD, or null to clear'),
            'due_date' => $schema->string()->nullable()->description('YYYY-MM-DD, or null to clear'),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'task' => $schema->string()->description('Task reference, for example WEB-2')->required(),
            'title' => $schema->string(),
            ...self::fields($schema),
        ];
    }

    public function handle(Request $request): Response
    {
        $task = $this->task($request->get('workspace'), $request->get('task'));
        $this->authorizeContribute($task->project);
        $data = Arr::only($request->all(), ['title', ...self::FIELDS]);
        if (isset($data['description'])) {
            $data['description'] = RichText::fromMarkdown($request->string('description'));
        }
        $task->project->updateTask($task, $data, $this->user());

        return Response::json(['updated' => array_keys($data), 'url' => $this->taskUrl($task->project, $task)]);
    }
}
