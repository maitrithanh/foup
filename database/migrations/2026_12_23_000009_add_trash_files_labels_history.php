<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TRASHABLE = ['workspaces', 'projects', 'tasks', 'documents'];

    public function up(): void
    {
        foreach (self::TRASHABLE as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->softDeletes()->index());
        }
        Schema::table('tasks', fn (Blueprint $table) => $table->string('repeat', 10)->nullable());
        Schema::table('comments', fn (Blueprint $table) => $table->json('mentions')->nullable());
        // Mặc định true để lần đồng bộ kế tiếp lấy tệp và nhãn của cả những việc đã nhập từ trước.
        Schema::table('clickup_tasks', fn (Blueprint $table) => $table->boolean('files_pending')->default(true));

        Schema::create('labels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->unsignedTinyInteger('color');
            $table->timestamps();
            $table->unique(['workspace_id', 'name']);
        });
        Schema::create('label_task', function (Blueprint $table) {
            $table->foreignId('label_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->primary(['label_id', 'task_id']);
        });
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            // Cả hai null: ảnh hoặc tệp nằm trong mô tả, tài liệu.
            $table->foreignId('task_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('path');
            $table->string('mime', 150);
            $table->unsignedBigInteger('size');
            $table->string('clickup_id')->nullable();
            $table->timestamps();
            $table->unique(['task_id', 'clickup_id']);
        });
        Schema::create('task_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field', 20);
            $table->text('old')->nullable();
            $table->text('new')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Tài khoản có trước khi FoUp biết xác minh email thì coi như đã xác minh.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        foreach (['task_events', 'attachments', 'label_task', 'labels'] as $name) {
            Schema::drop($name);
        }
        Schema::table('clickup_tasks', fn (Blueprint $table) => $table->dropColumn('files_pending'));
        Schema::table('comments', fn (Blueprint $table) => $table->dropColumn('mentions'));
        Schema::table('tasks', fn (Blueprint $table) => $table->dropColumn('repeat'));
        foreach (self::TRASHABLE as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropSoftDeletes());
        }
    }
};
