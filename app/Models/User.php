<?php

namespace App\Models;

use App\Support\IconUpload;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'avatar'])]
#[Hidden(['password', 'remember_token', 'pivot'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** Số hình vẽ có sẵn cho avatar và icon workspace; khớp với DRAWINGS trong lib.js. */
    public const DRAWINGS = 16;

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = ['is_admin' => false, 'locked_at' => null, 'avatar' => null, 'locale' => null];

    protected static function booted(): void
    {
        static::deleted(fn (User $user) => IconUpload::delete($user->avatar));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Lời mời còn hạn gửi tới email này, để báo trong app.
     * Chỉ email đã xác minh mới thấy, vì ai cũng đăng ký được bằng email của người khác.
     */
    public function pendingInvitations(): Collection
    {
        if (! $this->hasVerifiedEmail()) {
            return new Collection;
        }

        return Invitation::where('email', $this->email)->whereHas('workspace')->where('expires_at', '>', now())->with('workspace', 'inviter')->latest('updated_at')->get()
            ->filter->isFor($this)->values();
    }

    /** Workspace vừa mở nếu vẫn còn là thành viên, không thì workspace đầu tiên. */
    public function lastWorkspace(?int $id): ?Workspace
    {
        return $this->workspaces()->orderByRaw('workspaces.id = ? desc', [$id ?? 0])->orderBy('name')->first();
    }

    /** Thư gửi cho người này dùng ngôn ngữ họ đã chọn. */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class)->withPivot('role')->withTimestamps();
    }
}
