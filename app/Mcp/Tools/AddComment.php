<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Add a plain-text comment to a task, posted under the user\'s name. Write @Full Name to notify someone in the project.')]
class AddComment extends FoupTool
{
    protected const WRITES = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'task' => $schema->string()->description('Task reference, for example WEB-2')->required(),
            'body' => $schema->string()->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        // Ai xem được dự án thì bình luận được, giống trên web.
        $task = $this->task($request->get('workspace'), $request->get('task'));
        $task->addComment($this->user(), $request->all());

        return Response::json(['url' => $this->taskUrl($task->project, $task)]);
    }
}
