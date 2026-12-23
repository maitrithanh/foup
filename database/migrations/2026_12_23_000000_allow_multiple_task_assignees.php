<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_user', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['task_id', 'user_id']);
        });

        DB::table('task_user')->insertUsing(
            ['task_id', 'user_id'],
            DB::table('tasks')->whereNotNull('assignee_id')->select('id', 'assignee_id'),
        );

        Schema::table('tasks', fn (Blueprint $table) => $table->dropConstrainedForeignId('assignee_id'));
    }

    /** Chỉ giữ lại một người cho mỗi việc. */
    public function down(): void
    {
        Schema::table('tasks', fn (Blueprint $table) => $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete());
        DB::table('tasks')->update([
            'assignee_id' => DB::raw('(select min(user_id) from task_user where task_id = tasks.id)'),
        ]);
        Schema::drop('task_user');
    }
};
