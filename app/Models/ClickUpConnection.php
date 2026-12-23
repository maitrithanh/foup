<?php

namespace App\Models;

use App\Jobs\SyncClickUp;
use App\Support\ClickUp;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kết nối ClickUp của một workspace. Chỉ đọc từ ClickUp, không bao giờ ghi ngược lại. */
#[Unguarded]
#[Hidden(['token'])]
class ClickUpConnection extends Model
{
    protected $table = 'clickup_connections';

    protected $attributes = ['status' => 'idle', 'message' => null, 'heartbeat_at' => null, 'synced_at' => null];

    protected function casts(): array
    {
        return ['token' => 'encrypted', 'teams' => 'array', 'heartbeat_at' => 'datetime', 'synced_at' => 'datetime'];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lists(): HasMany
    {
        return $this->hasMany(ClickUpList::class, 'clickup_connection_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ClickUpTask::class, 'clickup_connection_id');
    }

    public function client(): ClickUp
    {
        return new ClickUp((string) $this->token);
    }

    /** Tiến trình nền bị tắt giữa chừng thì sau 5 phút coi như đã dừng. */
    public function isRunning(): bool
    {
        return $this->status === 'running' && $this->heartbeat_at?->gt(now()->subMinutes(5));
    }

    /** Giành quyền chạy trong một câu lệnh nên không bao giờ có hai lần đồng bộ cùng lúc. */
    public function startSync(): bool
    {
        // Người kết nối rời workspace hoặc mất quyền quản trị thì mã của họ không được dùng tiếp.
        if (! $this->token || ! $this->user || $this->user->locked_at || ! $this->workspace->isManagedBy($this->user)) {
            return false;
        }
        $claimed = static::whereKey($this->id)
            ->where(fn ($q) => $q->where('status', '!=', 'running')->orWhere('heartbeat_at', '<', now()->subMinutes(5)))
            ->update(['status' => 'running', 'step' => 1, 'percent' => 0, 'message' => __('Đang kết nối tới ClickUp'), 'heartbeat_at' => now()]);
        if ($claimed) {
            // Tiến trình riêng, không cần bật queue worker.
            SyncClickUp::dispatch($this->id)->onConnection('background');
        }

        return (bool) $claimed;
    }
}
