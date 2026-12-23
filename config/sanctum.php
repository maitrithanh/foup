<?php

return [
    // Sanctum chỉ dùng cho mã truy cập MCP, không nhận phiên đăng nhập trên web.
    'guard' => [],
    // Tiền tố giúp nhận ra mã khi lỡ bị lộ trong code hay log.
    'token_prefix' => 'foup_',
];
