<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Số hình có sẵn, hoặc đường dẫn ảnh tải lên (có dấu /).
        Schema::table('users', fn (Blueprint $table) => $table->string('avatar')->nullable()->change());
    }

    public function down(): void
    {
        DB::table('users')->where('avatar', 'like', '%/%')->update(['avatar' => null]);
        Schema::table('users', fn (Blueprint $table) => $table->unsignedTinyInteger('avatar')->nullable()->change());
    }
};
