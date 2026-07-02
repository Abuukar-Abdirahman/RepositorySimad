<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thesis_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained('theses')->cascadeOnDelete();
            $table->text('raw_text');
            $table->text('authors')->nullable();
            $table->string('title', 500)->nullable();
            $table->string('year', 10)->nullable();
            $table->string('source', 500)->nullable();
            $table->string('volume', 50)->nullable();
            $table->string('pages', 50)->nullable();
            $table->string('doi', 255)->nullable();
            $table->string('url', 500)->nullable();
            $table->unsignedInteger('order')->default(0);

            $table->index('thesis_id');
            $table->index('doi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thesis_references');
    }
};
