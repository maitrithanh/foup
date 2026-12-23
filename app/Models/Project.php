<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'key', 'description', 'is_private', 'folder_id'])]
class Project extends Model
{
    public const ROLES = ['admin', 'member', 'viewer'];

    protected $attributes = ['is_private' => false];

    private array $roles = [];

    protected function casts(): array
    {
        return ['is_private' => 'boolean'];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Vai trò thực tế = vai trò workspace kết hợp vai trò được gán trong dự án. */
    public function roleOf(User $user): ?string
    {
        if (! array_key_exists($user->id, $this->roles)) {
            $this->roles[$user->id] = $this->resolveRole(
                $this->workspace->roleOf($user),
                $this->members()->whereKey($user->id)->first()?->pivot->role,
            );
        }

        return $this->roles[$user->id];
    }

    private function resolveRole(?string $workspaceRole, ?string $projectRole): ?string
    {
        return match ($workspaceRole) {
            'owner', 'admin' => 'admin',
            'member' => $projectRole ?? ($this->is_private ? null : 'member'),
            'guest' => $projectRole ? 'viewer' : null,
            default => null,
        };
    }

    /** Người có thể nhận việc: mọi thành viên workspace có quyền sửa trong dự án. */
    public function assignableUsers(): Collection
    {
        $projectRoles = $this->members()->get()->pluck('pivot.role', 'id');

        return $this->workspace->members()->whereNull('locked_at')->orderBy('name')->get()
            ->filter(fn (User $u) => in_array($this->resolveRole($u->pivot->role, $projectRoles[$u->id] ?? null), ['admin', 'member'], true))
            ->map(fn (User $u) => $u->only('id', 'name', 'avatar'))
            ->values();
    }

    /** Kiểm tra và lưu thay đổi của một việc; dùng chung cho web và MCP. Người gọi tự kiểm tra quyền. */
    public function updateTask(Task $task, array $input, User $actor): Task
    {
        $data = Validator::validate($input, [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string|max:200000',
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'assignee_ids' => 'sometimes|array',
            // Người đang giữ việc được giữ lại dù không còn quyền sửa; người mới thì phải có quyền.
            'assignee_ids.*' => ['integer', 'distinct', Rule::in($this->assignableUsers()->pluck('id')->merge($task->assignees()->pluck('users.id')))],
            'start_date' => 'sometimes|nullable|date_format:Y-m-d',
            'due_date' => 'sometimes|nullable|date_format:Y-m-d',
            'position' => 'sometimes|required|numeric',
        ]);
        if (array_key_exists('description', $data)) {
            $data['description'] = RichText::clean($data['description']);
        }
        $task->fill(Arr::except($data, 'assignee_ids'));
        if ($task->isDirty(['start_date', 'due_date']) && $task->start_date && $task->due_date && $task->start_date->gt($task->due_date)) {
            throw ValidationException::withMessages(['due_date' => 'Hạn chót phải sau ngày bắt đầu.']);
        }
        DB::transaction(function () use ($task, $data, $actor) {
            $before = $task->assignees()->pluck('users.id');
            $moved = $task->exists && $task->isDirty('status');
            $task->save();
            if (isset($data['assignee_ids'])) {
                $task->assignees()->sync($data['assignee_ids']);
            }
            $now = isset($data['assignee_ids']) ? collect($data['assignee_ids'])->map(intval(...)) : $before;
            InboxItem::send($task, $actor, $now->diff($before), 'assigned');
            if ($moved) {
                // Người vừa được giao chỉ cần một thông báo.
                InboxItem::send($task, $actor, $now->intersect($before)->push($task->creator_id), 'status', ['status' => $task->status]);
            }
        });

        return $task;
    }

    public function addDocument(User $creator, string $title, ?string $content = null): Document
    {
        $document = $this->documents()->make(['title' => $title, 'content' => $content]);
        $document->creator_id = $document->editor_id = $creator->id;
        $document->save();

        return $document;
    }

    public function addTask(?User $creator, array $data): Task
    {
        return DB::transaction(function () use ($creator, $data) {
            // Khoá dòng dự án để hai người tạo cùng lúc không trùng số.
            $locked = self::whereKey($this->id)->lockForUpdate()->first();
            $locked->increment('last_number');

            $task = new Task(Arr::except($data, ['parent_id', 'assignee_ids']));
            $task->project_id = $this->id;
            $task->parent_id = $data['parent_id'] ?? null;
            $task->number = $locked->last_number;
            $task->creator_id = $creator?->id;
            $task->position = $locked->last_number * 1000;
            $task->save();
            $task->assignees()->attach($data['assignee_ids'] ?? []);

            return $task;
        });
    }
}
