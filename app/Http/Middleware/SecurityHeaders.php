<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            // Liên kết mời và đặt lại mật khẩu có mã trong địa chỉ, không để lộ sang trang khác.
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }
        // Bỏ qua khi chạy Vite dev và ở trang báo lỗi chi tiết của Laravel, vì cả hai dùng script riêng.
        if (! Vite::isRunningHot() && ! ($response->isServerError() && config('app.debug'))) {
            $headers['Content-Security-Policy'] = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob: https:",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]);
        }
        foreach ($headers as $name => $value) {
            // Tệp đính kèm tự đặt chính sách chặt hơn, giữ nguyên.
            $response->headers->has($name) || $response->headers->set($name, $value);
        }

        return $response;
    }
}
