<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class DocumentController extends Controller
{
    public function show(Request $request, Workspace $workspace, Project $project, ?Document $document = null)
    {
        Gate::authorize('view', $project);
        $user = $request->user();
        $document?->load('editor:id,name');

        return Inertia::render('Documents', [
            'project' => [...$project->only('id', 'name', 'key', 'is_private'), 'role' => $project->roleOf($user)],
            'documents' => $project->documents()->latest('updated_at')->latest('id')->get(['id', 'title', 'updated_at']),
            'document' => $document ? [
                ...$document->only('id', 'title', 'content', 'version', 'updated_at', 'editor'),
                'can_delete' => $this->canDelete($document, $project, $request),
            ] : null,
        ]);
    }

    public function store(Request $request, Workspace $workspace, Project $project)
    {
        Gate::authorize('contribute', $project);
        $document = $project->addDocument($request->user(), __('Tài liệu chưa đặt tên'));
        Inertia::flash('message', __('Đã tạo tài liệu'));

        return redirect()->route('document', [$workspace, $project->key, $document]);
    }

    public function update(Request $request, Workspace $workspace, Project $project, Document $document)
    {
        Gate::authorize('contribute', $project);
        $document->saveVersion($request->user(), $request->all());

        return back();
    }

    public function destroy(Request $request, Workspace $workspace, Project $project, Document $document)
    {
        Gate::authorize('contribute', $project);
        abort_unless($this->canDelete($document, $project, $request), 403);
        $document->delete();
        Inertia::flash('message', __('Đã chuyển tài liệu vào thùng rác'));

        return redirect()->route('document', [$workspace, $project->key]);
    }

    private function canDelete(Document $document, Project $project, Request $request): bool
    {
        $role = $project->roleOf($request->user());

        return $role === 'admin' || ($role === 'member' && $document->creator_id === $request->user()->id);
    }
}
