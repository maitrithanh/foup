<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Cột icon chứa tên hình có sẵn hoặc đường dẫn ảnh tải lên; chỉ loại sau có dấu gạch chéo. */
class IconUpload
{
    // Không nhận SVG vì có thể chứa mã độc.
    public const RULES = 'image|mimes:png,jpg,jpeg,webp|max:2048';

    /** Giá trị mới cho cột: số của hình có sẵn, hoặc đường dẫn ảnh vừa lưu. */
    public static function fromRequest(Request $request, string $directory): string
    {
        $request->validate([
            'drawing' => ['required_without:file', 'integer', 'between:1,'.User::DRAWINGS],
            'file' => 'required_without:drawing|'.self::RULES,
        ]);

        return $request->file('file')?->store($directory, 'public') ?? (string) $request->integer('drawing');
    }

    public static function delete(?string $icon): void
    {
        if ($icon && str_contains($icon, '/')) {
            Storage::disk('public')->delete($icon);
        }
    }
}
