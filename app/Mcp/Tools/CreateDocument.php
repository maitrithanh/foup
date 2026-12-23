<?php

namespace App\Mcp\Tools;

use App\Support\RichText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a document in a project.')]
class CreateDocument extends FoupTool
{
    protected const WRITES = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'project' => $schema->string()->description('Project key')->required(),
            'title' => $schema->string()->required(),
            'content' => $schema->string()->description('Markdown. Tables and images are not supported.')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $project = $this->project($request->get('workspace'), $request->get('project'));
        $this->authorizeContribute($project);
        $data = $request->validate(['title' => 'required|string|max:255', 'content' => 'required|string|max:1000000']);
        $document = $project->addDocument($this->user(), $data['title'], RichText::fromMarkdown($data['content']));

        return Response::json([
            'document' => $document->id,
            'version' => $document->version,
            'url' => route('document', [$project->workspace, $project->key, $document]),
        ]);
    }
}
