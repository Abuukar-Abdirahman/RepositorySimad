<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The single source of truth for academic years. Managed by super admins
 * and read everywhere a year dropdown / validation list is needed.
 *
 * The "current" year is simply the highest name (e.g. "2026-2027" beats
 * "2025-2026"), so adding a newer year automatically makes it current.
 */
class AcademicYear extends Model
{
    protected $fillable = ['name'];

    /** Years ordered oldest → newest. */
    public function scopeOrdered($query)
    {
        return $query->orderBy('name');
    }

    /** Plain list of year names, oldest → newest. */
    public static function names(): array
    {
        return static::ordered()->pluck('name')->all();
    }

    /** [name => name] map for Filament/HTML selects, oldest → newest. */
    public static function options(): array
    {
        $names = static::names();

        return array_combine($names, $names);
    }

    /** The current (most recent) academic year name, or null if none set. */
    public static function current(): ?string
    {
        return static::query()->orderByDesc('name')->value('name');
    }
}
