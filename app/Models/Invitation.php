<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['email', 'role', 'token', 'expires_at', 'invited_by', 'user_id'])]
class Invitation extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isFor(?User $user): bool
    {
        return $user && Str::lower($this->email) === Str::lower($user->email);
    }

    /** Phần người được mời nhìn thấy, ở trang lời mời và ở thông báo. */
    public function summary(): array
    {
        return [
            'token' => $this->token,
            'role' => $this->role,
            'expires_at' => $this->expires_at->timezone(config('app.timezone'))->toDateString(),
            'workspace' => $this->workspace->only('id', 'name', 'icon'),
            'inviter' => $this->inviter?->only('id', 'name', 'avatar'),
        ];
    }
}
