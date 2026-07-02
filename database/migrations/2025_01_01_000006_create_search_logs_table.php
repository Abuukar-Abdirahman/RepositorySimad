<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('query', 500);
            $table->unsignedInteger('results_count');
            $table->decimal('top_similarity_score', 5, 4)->nullable();
            $table->string('department_filter', 50)->nullable();
            $table->string('year_filter', 20)->nullable();
            $table->timestamp('searched_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_logs');
    }
};
