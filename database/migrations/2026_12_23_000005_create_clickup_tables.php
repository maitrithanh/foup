<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clickup_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Mã hoá; ngắt kết nối chỉ xoá mã, giữ các bảng dưới để kết nối lại không tạo việc trùng.
            $table->text('token')->nullable();
            $table->json('teams');
            $table->string('team_id', 40);
            $table->string('timezone', 64);
            $table->string('status', 20)->default('idle'); // idle | running | failed
            $table->string('message')->nullable();
            $table->timestamp('heartbeat_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
        Schema::create('clickup_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clickup_connection_id')->constrained()->cascadeOnDelete();
            $table->string('clickup_id', 40);
            $table->string('name');
            $table->string('folder')->nullable();
            $table->boolean('is_private')->default(false);
            $table->boolean('enabled')->default(true);
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('watermark')->default(0); // date_updated lớn nhất đã nhập, mili giây
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->unique(['clickup_connection_id', 'clickup_id']);
        });
        Schema::create('clickup_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clickup_connection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clickup_list_id')->constrained()->cascadeOnDelete();
            $table->string('clickup_id', 40);
            // null = đã xoá trong FoUp, không nhập lại.
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('source_updated_at');
            $table->json('pending_assignees')->nullable(); // [{name, email}] chưa có trong FoUp
            $table->boolean('comments_pending')->default(true);
            $table->unsignedBigInteger('comments_until')->default(0);
            $table->unique(['clickup_connection_id', 'clickup_id']);
        });
        // Tên người viết bên ClickUp khi họ chưa có tài khoản FoUp.
        Schema::table('comments', fn (Blueprint $table) => $table->string('author_name')->nullable());
    }

    public function down(): void
    {
        Schema::table('comments', fn (Blueprint $table) => $table->dropColumn('author_name'));
        foreach (['clickup_tasks', 'clickup_lists', 'clickup_connections'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
