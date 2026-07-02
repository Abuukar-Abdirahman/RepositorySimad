<?php

namespace App\Filament\Resources\ThesisWithoutPdfResource\Pages;

use App\Filament\Resources\ThesisWithoutPdfResource;
use Filament\Resources\Pages\CreateRecord;

class CreateThesisWithoutPdf extends CreateRecord
{
    protected static string $resource = ThesisWithoutPdfResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['uploaded_by'] = auth()->id();

        // No PDF: leave file fields empty and skip AI processing.
        $data['file_path'] = null;
        $data['file_size'] = null;
        $data['metadata_extracted'] = false;
        $data['extraction_status'] = 'manual';

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
