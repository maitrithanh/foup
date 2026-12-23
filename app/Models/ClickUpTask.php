<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nối một việc ClickUp với việc đã nhập trong FoUp. */
#[Unguarded]
class ClickUpTask extends Model
{
    public $timestamps = false;

    protected $table = 'clickup_tasks';

    protected $attributes = ['comments_until' => 0, 'comments_pending' => true];

    protected function casts(): array
    {
        return ['pending_assignees' => 'array', 'comments_pending' => 'boolean', 'source_updated_at' => 'integer', 'comments_until' => 'integer'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
