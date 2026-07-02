<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            // e.g. "2025-2026" — sorts correctly as a string, so the highest
            // name is always the most recent ("current") academic year.
            $table->string('name', 9)->unique();
            $table->timestamps();
        });

        // Seed the years that were previously hard-coded across the app so
        // nothing breaks and the dropdowns stay populated.
        $now = now();
        $seed = ['2020-2021', '2021-2022', '2022-2023', '2023-2024', '2024-2025', '2025-2026'];

        DB::table('academic_years')->insert(
            array_map(fn (string $name) => [
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ], $seed)
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_years');
    }
};
