<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->string('dean_email', 255)->nullable()->after('dean_name');
            $table->foreignId('dean_user_id')->nullable()->after('dean_email')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->dropForeign(['dean_user_id']);
            $table->dropColumn(['dean_email', 'dean_user_id']);
        });
    }
};
