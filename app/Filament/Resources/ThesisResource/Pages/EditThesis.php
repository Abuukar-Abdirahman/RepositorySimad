<?php

namespace App\Filament\Resources\ThesisResource\Pages;

use App\Filament\Concerns\InteractsWithThesisSimilarity;
use App\Filament\Resources\ThesisResource;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditThesis extends EditRecord
{
    use InteractsWithThesisSimilarity;

    protected static string $resource = ThesisResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return Action::make('save')
            ->label('Check & Save')
            ->action(fn () => $this->checkAndSubmit())
            ->keyBindings(['mod+s']);
    }

    // ── Similarity gate hooks ───────────────────────────────────────────

    /**
     * On edit we only re-run the similarity check when the PDF is actually
     * replaced. A freshly uploaded file is still a Livewire temporary upload
     * object at this point; if the state is just the stored path (the PDF was
     * not touched) we return null so the check is skipped and the metadata
     * change (e.g. supervisor) saves straight away.
     */
    protected function similarityUploadedPdfPath(): ?string
    {
        $state = data_get($this->data, 'file_path');

        if (is_array($state)) {
            $state = $state === [] ? null : reset($state);
        }

        // Newly uploaded PDF → compare it against the library.
        if (is_object($state) && method_exists($state, 'getRealPath')) {
            return $this->resolvePdfPath($state);
        }

        // PDF unchanged (or removed) → nothing new to check.
        return null;
    }

    protected function similarityExcludedThesisId(): ?int
    {
        return $this->record?->id;
    }

    public function forceSimilaritySubmit(): void
    {
        $this->save();
    }
}
