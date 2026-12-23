<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Mã truy cập để công cụ AI kết nối tới /mcp thay mặt người dùng. */
class McpController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Mcp', [
            'url' => url('/mcp'),
            'allowed' => $request->user()->workspaces()->where('mcp_enabled', true)->orderBy('name')->pluck('name'),
            'tokens' => $request->user()->tokens()->latest('id')->get()->map(fn ($t) => [
                ...$t->only('id', 'name', 'last_used_at', 'expires_at'),
                'writes' => $t->can('write'),
                'expired' => (bool) $t->expires_at?->isPast(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'writes' => 'required|boolean',
            'days' => ['nullable', Rule::in([30, 90, 365])],
        ]);
        $token = $request->user()->createToken(
            $data['name'],
            $data['writes'] ? ['read', 'write'] : ['read'],
            ($data['days'] ?? null) ? now()->addDays((int) $data['days']) : null,
        );
        // Chỉ hiện một lần; database chỉ lưu bản băm.
        Inertia::flash(['message' => __('Đã tạo mã truy cập'), 'token' => $token->plainTextToken]);

        return back();
    }

    public function destroy(Request $request, int $token)
    {
        $request->user()->tokens()->whereKey($token)->delete();
        Inertia::flash('message', __('Đã thu hồi mã'));

        return back();
    }
}
