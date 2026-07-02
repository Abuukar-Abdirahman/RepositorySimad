<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thesis_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained()->cascadeOnDelete();
            $table->string('keyword', 100);
            $table->decimal('relevance_score', 5, 4);

            $table->index('keyword');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thesis_keywords');
    }
};
