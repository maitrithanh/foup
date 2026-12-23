<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clickup_connections', function (Blueprint $table) {
            // Bước đang chạy (1 việc, 2 bình luận, 3 nhãn và tệp) và phần trăm của bước đó.
            $table->unsignedTinyInteger('step')->default(1);
            $table->unsignedTinyInteger('percent')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('clickup_connections', fn (Blueprint $table) => $table->dropColumn(['step', 'percent']));
    }
};
