<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });
        Schema::table('projects', function (Blueprint $table) {
            // Xoá thư mục thì dự án trở về ngoài cùng, không mất.
            $table->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $table->mediumText('description')->nullable()->change();
        });
        Schema::table('tasks', fn (Blueprint $table) => $table->mediumText('description')->nullable()->change());

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->mediumText('content')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        // Mô tả cũ là văn bản thuần: mỗi dòng thành một đoạn.
        $this->convert(fn (string $text) => collect(preg_split('/\R/', $text))->map(fn ($line) => '<p>'.e($line).'</p>')->implode(''));
    }

    public function down(): void
    {
        $this->convert(fn (string $html) => trim(html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>', '<br />'], "\n", $html)), ENT_QUOTES)));
        Schema::drop('documents');
        Schema::table('projects', fn (Blueprint $table) => $table->dropConstrainedForeignId('folder_id'));
        Schema::drop('folders');
    }

    private function convert(callable $fn): void
    {
        foreach (['tasks', 'projects'] as $table) {
            DB::table($table)->whereNotNull('description')->select('id', 'description')->lazyById()
                ->each(fn ($row) => DB::table($table)->where('id', $row->id)->update(['description' => $fn($row->description)]));
        }
    }
};
