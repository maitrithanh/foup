<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Cột icon chứa tên hình có sẵn hoặc đường dẫn ảnh tải lên; chỉ loại sau có dấu gạch chéo. */
class IconUpload
{
    // Không nhận SVG vì có thể chứa mã độc.
    public const RULES = 'image|mimes:png,jpg,jpeg,webp|max:2048';

    public static function delete(?string $icon): void
    {
        if ($icon && str_contains($icon, '/')) {
            Storage::disk('public')->delete($icon);
        }
    }
}
