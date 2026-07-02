<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theses', function (Blueprint $table) {
            $table->id();
            $table->string('title', 500);
            $table->string('slug', 500)->unique();
            $table->string('author_name');
            $table->string('supervisor_name')->nullable();
            $table->text('abstract')->nullable();
            $table->string('academic_year', 20);
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('file_path', 500);
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('page_count')->nullable();
            $table->string('language', 10)->default('en');
            $table->string('status')->default('active');
            $table->boolean('is_downloadable')->default(true);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->unsignedInteger('views_count')->default(0);
            $table->boolean('metadata_extracted')->default(false);
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('ai_processed_at')->nullable();
            $table->timestamps();

            $table->fullText(['title', 'author_name']);
            $table->index('academic_year');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theses');
    }
};
