<?php

namespace App\Filament\Resources\ThesisWithoutPdfResource\Pages;

use App\Filament\Concerns\InteractsWithThesisSimilarity;
use App\Filament\Resources\ThesisWithoutPdfResource;
use App\Jobs\ProcessThesisJob;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditThesisWithoutPdf extends EditRecord
{
    use InteractsWithThesisSimilarity;

    protected static string $resource = ThesisWithoutPdfResource::class;

    /**
     * Set during save when the user attaches a PDF to a record that had none,
     * so afterSave() knows to kick off the AI pipeline.
     */
    protected bool $pdfJustAttached = false;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return Action::make('save')
            ->label('Save')
            ->action(fn () => $this->checkAndSubmit())
            ->keyBindings(['mod+s']);
    }

    // ── Similarity gate hooks (only when a PDF is attached) ─────────────

    protected function similarityUploadedPdfPath(): ?string
    {
        return $this->resolvePdfPath(data_get($this->data, 'file_path') ?: $this->record->file_path);
    }

    protected function similarityExcludedThesisId(): ?int
    {
        return $this->record?->id;
    }

    public function forceSimilaritySubmit(): void
    {
        $this->save();
    }

    /**
     * If the user attached a PDF (this record came from the "no PDF" list, so
     * it had none before), store the file properly and queue the AI pipeline.
     * Otherwise this is a plain metadata update and we leave the data untouched.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $newFile = $data['file_path'] ?? null;

        if (! empty($newFile) && empty($this->record->file_path)) {
            $this->pdfJustAttached = true;

            // Mirror the create flow: record the size, make it downloadable,
            // and mark it pending so the AI status badge reflects the queued job.
            $data['file_size'] = $this->resolveFileSize($newFile);
            $data['is_downloadable'] = true;
            $data['extraction_status'] = 'pending';
            $data['extraction_error'] = null;
            $data['metadata_extracted'] = false;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if (! $this->pdfJustAttached) {
            return;
        }

        // Run the same pipeline as a normal PDF upload: GROBID extraction,
        // references/chapters/TOC/keywords, embedding, and similarity check
        // (which flags & hides duplicates). Existing title/authors are kept.
        ProcessThesisJob::dispatch($this->record);

        Notification::make()
            ->title('PDF attached — AI processing started')
            ->body('The PDF was stored and the AI is now extracting references, chapters and keywords and checking for similar theses in the background.')
            ->success()
            ->send();
    }

    /**
     * Resolve the on-disk size of a freshly stored upload. The default disk
     * stores under app/private; older setups use app/public — check both.
     */
    protected function resolveFileSize(string $path): int
    {
        foreach (['app/private/', 'app/public/'] as $prefix) {
            $full = storage_path($prefix . $path);
            if (is_file($full)) {
                return filesize($full);
            }
        }

        return 0;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
