<?php

namespace App\Filament\Resources\ThesisWithoutPdfResource\Pages;

use App\Filament\Concerns\HasThesisExcelActions;
use App\Filament\Resources\ThesisWithoutPdfResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListThesisWithoutPdfs extends ListRecords
{
    use HasThesisExcelActions;

    protected static string $resource = ThesisWithoutPdfResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->thesisExcelActions(),
            CreateAction::make()
                ->label('New Thesis (No PDF)'),
        ];
    }
}
