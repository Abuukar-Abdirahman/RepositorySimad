<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thesis_similarities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained('theses')->cascadeOnDelete();
            $table->foreignId('similar_thesis_id')->constrained('theses')->cascadeOnDelete();
            $table->decimal('similarity_score', 5, 4);
            $table->string('level', 10); // blocked, warning, notice
            $table->boolean('admin_approved')->default(false);
            $table->timestamp('checked_at')->useCurrent();

            $table->unique(['thesis_id', 'similar_thesis_id']);
            $table->index('thesis_id');
            $table->index('similar_thesis_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thesis_similarities');
    }
};
