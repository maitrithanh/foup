<?php

use App\Mcp\FoupServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', FoupServer::class)->middleware(['auth:sanctum', 'throttle:120,1'])->name('mcp');
