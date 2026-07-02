<?php

namespace App\Filament\Resources\ThesisResource\Pages;

use App\Filament\Concerns\InteractsWithThesisSimilarity;
use App\Filament\Resources\ThesisResource;
use App\Jobs\ProcessThesisJob;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateThesis extends CreateRecord
{
    use InteractsWithThesisSimilarity;

    protected static string $resource = ThesisResource::class;

    protected function getCreateFormAction(): Action
    {
        return Action::make('create')
            ->label('Check & Upload')
            ->action(fn () => $this->checkAndSubmit())
            ->extraAttributes([
                'wire:loading.attr' => 'disabled',
                'wire:loading.class' => 'opacity-50 cursor-wait',
            ])
            ->keyBindings(['mod+s']);
    }

    // ── Similarity gate hooks ───────────────────────────────────────────

    protected function similarityUploadedPdfPath(): ?string
    {
        return $this->resolvePdfPath(data_get($this->data, 'file_path'));
    }

    public function forceSimilaritySubmit(): void
    {
        $this->createThesisRecord();
    }

    // ── Record creation ─────────────────────────────────────────────────

    protected function createThesisRecord(): void
    {
        $data = $this->form->getState();
        $data = $this->mutateFormDataBeforeCreate($data);

        $this->callHook('beforeCreate');
        $this->record = $this->handleRecordCreation($data);
        $this->form->model($this->getRecord())->saveRelationships();
        $this->callHook('afterCreate');

        Notification::make()
            ->title('Thesis created successfully')
            ->success()
            ->send();

        $this->redirect($this->getResource()::getUrl('index'));
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['uploaded_by'] = auth()->id();
        $data['file_size'] = 0;

        if (isset($data['file_path'])) {
            $filePath = storage_path('app/private/' . $data['file_path']);
            if (!file_exists($filePath)) {
                $filePath = storage_path('app/public/' . $data['file_path']);
            }
            if (file_exists($filePath)) {
                $data['file_size'] = filesize($filePath);
            }
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        ProcessThesisJob::dispatch($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
