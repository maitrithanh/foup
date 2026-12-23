<?php

return [
    // Địa chỉ reverse proxy đứng trước FoUp, cách nhau bằng dấu phẩy; "*" nếu chỉ proxy mới tới được FoUp.
    'proxies' => env('TRUSTED_PROXIES'),
];
