<?php

namespace App\Filament\Concerns;

use App\Support\ThesisSpreadsheet;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Shared Excel header actions (sample download + import) for the thesis
 * list pages.
 */
trait HasThesisExcelActions
{
    /**
     * @return array<int, Action>
     */
    protected function thesisExcelActions(): array
    {
        return [
            Action::make('downloadSample')
                ->label('Download Sample Excel')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(fn () => response()
                    ->download(ThesisSpreadsheet::sample(), 'thesis-sample-template.xlsx')
                    ->deleteFileAfterSend()),

            Action::make('importExcel')
                ->label('Import from Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->modalHeading('Import theses from Excel')
                ->modalDescription('Upload an .xlsx using the sample template format. Use the department code (e.g. PUL, CS) in the department column. Repeated theses are inserted only once.')
                ->modalSubmitActionLabel('Import')
                ->form([
                    FileUpload::make('file')
                        ->label('Excel file (.xlsx)')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $upload = $data['file'];
                    // FileUpload with storeFiles(false) yields the temp upload(s).
                    if (is_array($upload)) {
                        $upload = reset($upload);
                    }

                    $result = ThesisSpreadsheet::import($upload->getRealPath(), auth()->user());

                    $lines = [
                        "✅ Inserted: {$result['imported']} new thesis(es)",
                        "🔁 Duplicates skipped: {$result['duplicates']}",
                    ];

                    Notification::make()
                        ->title('Import finished')
                        ->body(new HtmlString(implode('<br>', array_map('e', $lines))))
                        ->success()
                        ->persistent()
                        ->send();
                }),
        ];
    }
}
