<?php

namespace App\Mcp\Tools;

use App\Support\RichText;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Replace the title or the whole content of a document. Read it with get_document first and pass its version; the call fails if someone edited it since.')]
class UpdateDocument extends FoupTool
{
    protected const WRITES = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'project' => $schema->string()->description('Project key')->required(),
            'document' => $schema->integer()->description('Document id')->required(),
            'version' => $schema->integer()->description('Version returned by get_document')->required(),
            'title' => $schema->string()->description('Omit to keep'),
            'content' => $schema->string()->description('Markdown or HTML for the whole document. Omit to keep.'),
        ];
    }

    public function handle(Request $request): Response
    {
        $project = $this->project($request->get('workspace'), $request->get('project'));
        $this->authorizeContribute($project);
        $data = $request->validate(['title' => 'sometimes|string', 'content' => 'sometimes|string|max:1000000']);
        $document = $project->documents()->whereKey($request->integer('document'))->first()
            ?? throw new AuthorizationException('Document not found.');
        $document->saveVersion($this->user(), [
            'title' => $data['title'] ?? $document->title,
            'content' => isset($data['content']) ? RichText::fromMarkdown($data['content']) : $document->content,
            'version' => $request->get('version'),
        ]);

        return Response::json(['document' => $document->id, 'version' => $request->integer('version') + 1]);
    }
}
