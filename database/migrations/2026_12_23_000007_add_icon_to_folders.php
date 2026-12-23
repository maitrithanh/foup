<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            // null: chữ cái đầu; tên icon có sẵn; hoặc đường dẫn ảnh tải lên (có dấu /).
            $table->string('icon')->nullable();
            $table->unsignedTinyInteger('color')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('folders', fn (Blueprint $table) => $table->dropColumn(['icon', 'color']));
    }
};
