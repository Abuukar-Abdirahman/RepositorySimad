<?php

namespace App\Filament\Resources\ThesisResource\Pages;

use App\Filament\Resources\ThesisResource;
use App\Jobs\ProcessThesisJob;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ViewThesis extends ViewRecord
{
    protected static string $resource = ThesisResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('reprocess')
                ->label('Re-extract with AI')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function () {
                    ProcessThesisJob::dispatch($this->record);
                    Notification::make()
                        ->title('AI extraction job dispatched')
                        ->body('The thesis will be reprocessed in the background.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // ── Top Section: Key Info (always visible) ──
                Section::make('Thesis Information')
                    ->schema([
                        TextEntry::make('title')
                            ->columnSpanFull(),
                        TextEntry::make('author_name')->label('Author'),
                        TextEntry::make('supervisor_name')->label('Supervisor'),
                        TextEntry::make('department.name')->label('Department')->badge(),
                        TextEntry::make('academic_year')->label('Year')->badge()->color('gray'),
                        TextEntry::make('language')
                            ->formatStateUsing(fn (string $state) => match ($state) {
                                'en' => 'English',
                                'so' => 'Somali',
                                default => $state,
                            }),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state) => match ($state) {
                                'active' => 'success',
                                'archived' => 'gray',
                                'hidden' => 'danger',
                            }),
                        TextEntry::make('extraction_status')
                            ->label('AI Status')
                            ->badge()
                            ->color(fn (string $state) => match ($state) {
                                'completed' => 'success',
                                'processing' => 'info',
                                'failed' => 'danger',
                                'flagged' => 'danger',
                                default => 'warning',
                            }),
                        TextEntry::make('page_count')->label('Pages'),
                        TextEntry::make('file_size')
                            ->label('File Size')
                            ->formatStateUsing(fn ($state) => $state >= 1048576
                                ? number_format($state / 1048576, 1) . ' MB'
                                : number_format($state / 1024, 1) . ' KB'
                            ),
                        TextEntry::make('downloads_count')->label('Downloads'),
                        TextEntry::make('views_count')->label('Views'),
                        TextEntry::make('uploader.name')->label('Uploaded By'),
                        TextEntry::make('created_at')->label('Uploaded')->dateTime(),
                        TextEntry::make('ai_processed_at')->label('AI Processed')->dateTime(),
                    ])
                    ->columns(4),

                // ── Extraction Error (only if failed/flagged) ──
                Section::make('Extraction Error')
                    ->schema([
                        TextEntry::make('extraction_error')
                            ->label('')
                            ->columnSpanFull(),
                    ])
                    ->icon('heroicon-o-exclamation-triangle')
                    ->iconColor('danger')
                    ->visible(fn ($record) => in_array($record->extraction_status, ['failed', 'flagged'])),

                // ── Tabs for extracted data ──
                Tabs::make('Extracted Data')
                    ->tabs([
                        // Tab 1: Abstract
                        Tab::make('Abstract')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                TextEntry::make('abstract')
                                    ->label('Manual Abstract')
                                    ->placeholder('Not provided')
                                    ->columnSpanFull(),
                                TextEntry::make('ai_abstract')
                                    ->label('AI-Extracted Abstract')
                                    ->placeholder('Not extracted yet')
                                    ->columnSpanFull(),
                            ]),

                        // Tab 2: Keywords
                        Tab::make('Keywords')
                            ->icon('heroicon-o-tag')
                            ->badge(fn ($record) => $record->keywords->count())
                            ->schema([
                                RepeatableEntry::make('keywords')
                                    ->label('')
                                    ->schema([
                                        TextEntry::make('keyword')->badge()->color('primary'),
                                        TextEntry::make('relevance_score')
                                            ->label('Relevance')
                                            ->formatStateUsing(fn ($state) => round($state * 100, 1) . '%')
                                            ->badge()
                                            ->color(fn ($state) => $state >= 0.5 ? 'success' : ($state >= 0.3 ? 'warning' : 'gray')),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                            ]),

                        // Tab 3: Chapters & TOC
                        Tab::make('Chapters & TOC')
                            ->icon('heroicon-o-list-bullet')
                            ->badge(fn ($record) => $record->chapters->count() + $record->tableOfContents->count())
                            ->schema([
                                Section::make('Chapters')
                                    ->description(fn ($record) => $record->chapters->count() . ' chapters')
                                    ->schema([
                                        RepeatableEntry::make('chapters')
                                            ->label('')
                                            ->schema([
                                                TextEntry::make('chapter_number')->label('Ch.')->badge()->color('primary'),
                                                TextEntry::make('title'),
                                                // TextEntry::make('page_start')->label('Start'),
                                                // TextEntry::make('page_end')->label('End'),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull(),
                                    ])
                                    ->collapsible(),

                                Section::make('Table of Contents')
                                    ->description(fn ($record) => $record->tableOfContents->count() . ' entries')
                                    ->schema([
                                        RepeatableEntry::make('tableOfContents')
                                            ->label('')
                                            ->schema([
                                                TextEntry::make('title')
                                                    ->formatStateUsing(fn ($state, $record) => str_repeat('— ', $record->depth) . $state),
                                                TextEntry::make('page_number')->label('Page')->badge()->color('gray'),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull(),
                                    ])
                                    ->collapsible(),
                            ]),

                        // Tab 4: References
                        Tab::make('References')
                            ->icon('heroicon-o-book-open')
                            ->badge(fn ($record) => $record->references->count())
                            ->schema([
                                RepeatableEntry::make('references')
                                    ->label('')
                                    ->schema([
                                        TextEntry::make('order')->label('#')->badge()->color('gray'),
                                        TextEntry::make('title')->label('Title')->placeholder('—'),
                                        TextEntry::make('authors')->label('Authors')->placeholder('—'),
                                        TextEntry::make('year')->label('Year')->badge()->color('gray'),
                                        TextEntry::make('source')->label('Source')->placeholder('—'),
                                        TextEntry::make('doi')
                                            ->label('DOI')
                                            ->placeholder('—')
                                            ->url(fn ($state) => $state ? "https://doi.org/{$state}" : null)
                                            ->openUrlInNewTab(),
                                    ])
                                    ->columns(3)
                                    ->columnSpanFull(),
                            ]),

                        // Tab 5: Similarity
                        Tab::make('Similarity')
                            ->icon('heroicon-o-scale')
                            ->badge(fn ($record) => $record->similarities->count() ?: null)
                            ->badgeColor(fn ($record) => match (true) {
                                $record->similarities->whereIn('level', ['high', 'blocked'])->count() > 0 => 'danger',
                                $record->similarities->whereIn('level', ['related', 'warning', 'notice'])->count() > 0 => 'warning',
                                $record->similarities->count() > 0 => 'info',
                                default => 'gray',
                            })
                            ->schema([
                                RepeatableEntry::make('similarities')
                                    ->label('')
                                    ->schema([
                                        TextEntry::make('similarThesis.title')
                                            ->label('Thesis')
                                            ->url(fn ($record) => ThesisResource::getUrl('view', ['record' => $record->similar_thesis_id])),
                                        TextEntry::make('similarThesis.author_name')
                                            ->label('Author'),
                                        TextEntry::make('similarThesis.academic_year')
                                            ->label('Year')
                                            ->badge()
                                            ->color('gray'),
                                        TextEntry::make('similarity_score')
                                            ->label('Similarity')
                                            ->formatStateUsing(fn ($state) => round($state * 100, 1) . '%')
                                            ->badge()
                                            ->color(fn ($state) => match (true) {
                                                $state >= 0.40 => 'danger',
                                                $state >= 0.20 => 'warning',
                                                default => 'success',
                                            }),
                                        TextEntry::make('level')
                                            ->badge()
                                            ->color(fn (string $state) => match ($state) {
                                                'high', 'blocked' => 'danger',
                                                'related', 'warning' => 'warning',
                                                'notice' => 'info',
                                                default => 'gray',
                                            }),
                                    ])
                                    ->columns(5)
                                    ->columnSpanFull(),
                            ]),

                        // Tab 6: AI Info
                        Tab::make('AI Info')
                            ->icon('heroicon-o-cpu-chip')
                            ->schema([
                                TextEntry::make('vector.model_version')->label('Embedding Model'),
                                TextEntry::make('vector.id')
                                    ->label('Embedding Status')
                                    ->formatStateUsing(fn ($state) => $state ? 'Generated (384 dimensions)' : 'Not generated')
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'success' : 'danger'),
                                TextEntry::make('file_path')->label('File Path'),
                                TextEntry::make('is_downloadable')
                                    ->label('Downloadable')
                                    ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No')
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'success' : 'danger'),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
