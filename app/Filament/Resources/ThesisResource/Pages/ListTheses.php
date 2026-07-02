<?php

namespace App\Filament\Resources\ThesisResource\Pages;

use App\Filament\Concerns\HasThesisExcelActions;
use App\Filament\Resources\ThesisResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTheses extends ListRecords
{
    use HasThesisExcelActions;

    protected static string $resource = ThesisResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->thesisExcelActions(),
            CreateAction::make(),
        ];
    }
}
