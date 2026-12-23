<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'avatar'])]
#[Hidden(['password', 'remember_token', 'pivot'])]
class User extends Authenticatable
{
    /** Số hình vẽ có sẵn cho avatar và icon workspace; khớp với DRAWINGS trong lib.js. */
    public const DRAWINGS = 16;

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    protected $attributes = ['is_admin' => false, 'locked_at' => null, 'avatar' => null];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** Lời mời còn hạn để báo trong app; người đổi email sau khi được mời thì phải dùng liên kết. */
    public function pendingInvitations(): Collection
    {
        return $this->hasMany(Invitation::class)->where('expires_at', '>', now())->with('workspace', 'inviter')->latest('updated_at')->get()
            ->filter->isFor($this)->values();
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class)->withPivot('role')->withTimestamps();
    }
}
