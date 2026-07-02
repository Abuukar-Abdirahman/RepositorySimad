<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Single-column dashboard so every widget spans the full width and stacks
 * cleanly. The stat-cards widget then lays out its own 5 tiles in a row.
 */
class Dashboard extends BaseDashboard
{
    public function getColumns(): int | array
    {
        return 1;
    }
}
