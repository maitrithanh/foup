<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mặc định tắt: quản trị phải chủ động cho công cụ AI đọc dữ liệu workspace.
        Schema::table('workspaces', fn (Blueprint $table) => $table->boolean('mcp_enabled')->default(false));
    }

    public function down(): void
    {
        Schema::table('workspaces', fn (Blueprint $table) => $table->dropColumn('mcp_enabled'));
    }
};
