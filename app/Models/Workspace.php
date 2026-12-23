<?php

namespace App\Models;

use App\Support\IconUpload;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'slug', 'mcp_enabled'])]
class Workspace extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::forceDeleting(function (self $workspace) {
            $workspace->projects()->withTrashed()->pluck('id')->each(fn (int $id) => Storage::disk('local')->deleteDirectory(Attachment::directory($id)));
            $workspace->folders()->pluck('icon')->push($workspace->icon)->each(fn (?string $icon) => IconUpload::delete($icon));
        });
    }

    /** Vai trò có thể gán; 'owner' chỉ đổi qua chuyển quyền sở hữu. */
    public const ROLES = ['admin', 'member', 'guest'];

    protected $attributes = ['icon' => null, 'mcp_enabled' => false];

    protected function casts(): array
    {
        return ['mcp_enabled' => 'boolean'];
    }

    private array $roles = [];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class)->orderBy('name');
    }

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    public function clickup(): HasOne
    {
        return $this->hasOne(ClickUpConnection::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function roleOf(User $user): ?string
    {
        // Nhớ theo instance (một request) vì policy gọi lặp lại nhiều lần.
        return $this->roles[$user->id] ??= $this->members()->whereKey($user->id)->first()?->pivot->role;
    }

    public function isManagedBy(User $user): bool
    {
        return in_array($this->roleOf($user), ['owner', 'admin'], true);
    }

    /** Phải khớp với Project::roleOf(): mọi dự án mà roleOf() khác null. */
    public function projectsVisibleTo(User $user): Builder
    {
        $role = $this->roleOf($user);

        return Project::where('workspace_id', $this->id)
            ->when($role === null, fn ($q) => $q->whereRaw('1 = 0'))
            ->when(in_array($role, ['member', 'guest'], true), fn ($q) => $q->where(
                fn ($q) => $q
                    ->whereHas('members', fn ($q) => $q->whereKey($user->id))
                    ->when($role === 'member', fn ($q) => $q->orWhere('is_private', false))
            ))
            ->orderBy('name');
    }
}
