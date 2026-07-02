<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            // A thesis can have up to 3 authors. author_name = author 1 (required),
            // these two are optional co-authors.
            $table->string('author_name_2')->nullable()->after('author_name');
            $table->string('author_name_3')->nullable()->after('author_name_2');
        });
    }

    public function down(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            $table->dropColumn(['author_name_2', 'author_name_3']);
        });
    }
};
