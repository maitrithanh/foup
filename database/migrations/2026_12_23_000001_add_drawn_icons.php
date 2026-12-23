<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** null = hình vẽ mặc định suy ra từ id (xem lib.js). */
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->unsignedTinyInteger('avatar')->nullable());
        // Số thứ tự hình có sẵn, hoặc đường dẫn ảnh tải lên trong disk public.
        Schema::table('workspaces', fn (Blueprint $table) => $table->string('icon')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar'));
        Schema::table('workspaces', fn (Blueprint $table) => $table->dropColumn('icon'));
    }
};
