<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thesis_table_of_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained('theses')->cascadeOnDelete();
            $table->string('title', 500);
            $table->unsignedTinyInteger('depth')->default(0);
            $table->unsignedInteger('page_number')->nullable();
            $table->unsignedInteger('order')->default(0);

            $table->index('thesis_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thesis_table_of_contents');
    }
};
