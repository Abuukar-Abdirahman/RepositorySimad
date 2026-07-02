<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            $table->string('extraction_status', 20)->default('pending')->after('metadata_extracted');
            $table->text('extraction_error')->nullable()->after('extraction_status');
            $table->text('ai_abstract')->nullable()->after('abstract');
        });
    }

    public function down(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            $table->dropColumn(['extraction_status', 'extraction_error', 'ai_abstract']);
        });
    }
};
