<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Tool;

/** Mọi truy vấn dữ liệu của MCP đi qua lớp này để luôn bị giới hạn theo quyền của người dùng. */
abstract class FoupTool extends Tool
{
    /** Công cụ ghi chỉ hiện ra và gọi được với mã có quyền ghi. */
    protected const WRITES = false;

    public function name(): string
    {
        return Str::snake(class_basename($this));
    }

    public function shouldRegister(): bool
    {
        return ! static::WRITES || $this->user()->tokenCan('write');
    }

    protected function user(): User
    {
        return Auth::user();
    }

    protected function workspaces(): BelongsToMany
    {
        return $this->user()->workspaces()->where('mcp_enabled', true)->orderBy('name');
    }

    protected function workspace(?string $slug): Workspace
    {
        return $this->workspaces()->where('slug', (string) $slug)->first()
            ?? throw new AuthorizationException('Workspace not found, or MCP is turned off in its settings.');
    }

    protected function projects(Workspace $workspace): Builder
    {
        return $workspace->projectsVisibleTo($this->user());
    }

    protected function project(?string $workspace, ?string $key): Project
    {
        $workspace = $this->workspace($workspace);
        $project = $this->projects($workspace)->where('key', (string) $key)->first()
            ?? throw new AuthorizationException('Project not found.');

        return $project->setRelation('workspace', $workspace);
    }

    protected function task(?string $workspace, ?string $ref): Task
    {
        [$key, $number] = [Str::beforeLast((string) $ref, '-'), Str::afterLast((string) $ref, '-')];
        $project = $this->project($workspace, $key);
        $task = ctype_digit($number) ? $project->tasks()->where('number', $number)->first() : null;

        return $task?->setRelation('project', $project) ?? throw new AuthorizationException('Task not found.');
    }

    protected function authorizeContribute(Project $project): void
    {
        Gate::forUser($this->user())->allows('contribute', $project)
            || throw new AuthorizationException('This user can only view this project.');
    }

    protected function taskUrl(Project $project, Task $task): string
    {
        return route('project', [$project->workspace, $project->key, $task->number]);
    }
}
