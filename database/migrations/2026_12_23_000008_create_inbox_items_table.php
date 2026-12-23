<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            // Có khi là bình luận; xoá bình luận thì thông báo cũng mất.
            $table->foreignId('comment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('status', 20)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_items');
    }
};
