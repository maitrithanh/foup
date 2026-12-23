<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Nhãn dùng chung trong một workspace. Cột color là vị trí trong LABEL_COLORS ở lib.js. */
#[Fillable(['name', 'color'])]
class Label extends Model
{
    public const COLORS = 8;
}
