<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Một danh sách ClickUp ứng với một dự án FoUp. */
#[Unguarded]
class ClickUpList extends Model
{
    protected $table = 'clickup_lists';

    protected $attributes = ['enabled' => true, 'project_id' => null, 'watermark' => 0, 'synced_at' => null];

    protected function casts(): array
    {
        return ['is_private' => 'boolean', 'enabled' => 'boolean', 'watermark' => 'integer', 'synced_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ClickUpTask::class, 'clickup_list_id');
    }
}
