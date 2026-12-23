<?php

namespace App\Mcp\Tools;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Read a project document (HTML). Document ids come from get_project. Keep the version if you plan to edit it.')]
#[IsReadOnly]
class GetDocument extends FoupTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'workspace' => $schema->string()->description('Workspace slug')->required(),
            'project' => $schema->string()->description('Project key')->required(),
            'document' => $schema->integer()->description('Document id')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $document = $this->project($request->get('workspace'), $request->get('project'))
            ->documents()->whereKey($request->integer('document'))->first()
            ?? throw new AuthorizationException('Document not found.');

        return Response::json($document->only('id', 'title', 'content', 'version', 'updated_at'));
    }
}
