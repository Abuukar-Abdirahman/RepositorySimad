<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ThesisResource\Pages;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Thesis;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ThesisResource extends Resource
{
    protected static ?string $model = Thesis::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static string | \UnitEnum | null $navigationGroup = 'Thesis Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        // super_admin sees everything
        if ($user->hasRole('super_admin')) {
            return $query;
        }

        // faculty (dean) AND head both READ across their whole faculty.
        // (A head's write access stays limited to their own department — that is
        // enforced by ThesisPolicy, not here.)
        if (($user->hasRole('faculty') || $user->hasRole('head')) && $user->faculty_id) {
            $deptIds = Department::where('faculty_id', $user->faculty_id)->pluck('id');
            return $query->whereIn('department_id', $deptIds);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getEloquentQuery()->whereIn('extraction_status', ['pending', 'processing', 'flagged'])->count();
        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string | array | null
    {
        $flagged = static::getEloquentQuery()->where('extraction_status', 'flagged')->count();
        return $flagged > 0 ? 'danger' : 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thesis File')
                    ->schema([
                        FileUpload::make('file_path')
                            ->label('PDF File')
                            ->acceptedFileTypes(['application/pdf'])
                            ->directory('theses')
                            ->required()
                            ->live()
                            ->helperText(fn (string $operation) => $operation === 'edit'
                                ? 'After upload, the AI reads the PDF and auto-fills Title, Authors, Academic Year and Supervisor.'
                                : 'After upload, the AI reads the PDF and auto-fills Title, Authors, Academic Year and Supervisor. Removing the file clears those fields again.')
                            ->afterStateUpdated(function ($state, callable $set, $livewire) {
                                static::autofillFromPdf($state, $set, $livewire);
                            })
                            ->columnSpanFull(),
                    ]),

                // AI progress checklist — shown only while a PDF is being read.
                View::make('filament.thesis-extract-progress')
                    ->columnSpanFull(),

                Section::make('Thesis Information')
                    // Hidden while the AI reads the PDF; reappears (filled) when done.
                    // Self-contained Alpine: listens to the upload + finish window
                    // events directly, so it works even after SPA navigation.
                    ->extraAttributes([
                        'x-data' => '{ extracting: false }',
                        'x-on:livewire-upload-start.window' => 'extracting = true',
                        'x-on:thesis-extract-finished.window' => 'extracting = false',
                        'x-on:livewire-upload-cancel.window' => 'extracting = false',
                        'x-on:livewire-upload-error.window' => 'extracting = false',
                        'x-show' => '! extracting',
                    ])
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull()
                            ->rules([
                                function ($get) {
                                    return function (string $attribute, $value, \Closure $fail) use ($get) {
                                        $query = \App\Models\Thesis::whereRaw('LOWER(title) = ?', [strtolower(trim($value))]);
                                        // Ignore the current record when editing, so changing
                                        // only metadata (e.g. supervisor) is not blocked by the
                                        // thesis's own title.
                                        if ($id = $get('id')) {
                                            $query->whereKeyNot($id);
                                        }
                                        if ($query->exists()) {
                                            $fail('A thesis with this exact title already exists in the repository.');
                                        }
                                    };
                                },
                            ]),

                        TextInput::make('author_name')
                            ->label('Author 1')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('author_name_2')
                            ->label('Author 2 (optional)')
                            ->maxLength(255),

                        TextInput::make('author_name_3')
                            ->label('Author 3 (optional)')
                            ->maxLength(255),

                        TextInput::make('supervisor_name')
                            ->maxLength(255),

                        Select::make('academic_year')
                            ->options(AcademicYear::options())
                            ->default(AcademicYear::current())
                            ->required(),

                        Select::make('department_id')
                            ->relationship('department', 'name', function ($query) {
                                $user = auth()->user();
                                if (!$user || $user->hasRole('super_admin')) {
                                    return $query;
                                }
                                // Faculty deans AND department heads choose from
                                // any department in their own faculty (a head reads
                                // and uploads across the whole faculty; the per-
                                // department limit only applies to editing/deleting
                                // existing theses — see ThesisPolicy).
                                if ($user->hasRole('faculty') || $user->hasRole('head')) {
                                    $facultyId = $user->faculty_id
                                        ?? Department::whereKey($user->department_id)->value('faculty_id');

                                    return $facultyId
                                        ? $query->where('faculty_id', $facultyId)
                                        : $query->whereRaw('1 = 0');
                                }
                                return $query->whereRaw('1 = 0');
                            })
                            ->default(fn () => auth()->user()?->hasRole('head') ? auth()->user()->department_id : null)
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('language')
                            ->options([
                                'en' => 'English',
                                'so' => 'Somali',
                            ])
                            ->default('en')
                            ->required(),

                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'archived' => 'Archived',
                                'hidden' => 'Hidden',
                            ])
                            ->default('active')
                            ->required(),

                        Toggle::make('is_downloadable')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * Called after a PDF is uploaded: ask the AI service to read the document
     * header and auto-fill Title, Authors, Academic Year and Supervisor.
     * Degrades gracefully (just notifies) when the AI service is unavailable.
     */
    public static function autofillFromPdf($state, callable $set, $livewire = null): void
    {
        // Tell the on-screen checklist the AI step has finished — this reveals
        // the (now filled) form. Without it the checklist would wait out its
        // 45s safety timeout even though extraction finished in a few seconds.
        $finish = fn () => $livewire?->js("window.dispatchEvent(new CustomEvent('thesis-extract-finished'))");

        // The inputs the AI fills — cleared again when the PDF is removed.
        $aiFields = ['title', 'author_name', 'author_name_2', 'author_name_3', 'supervisor_name', 'academic_year'];

        // Resolve the uploaded file to a real path on disk.
        $file = is_array($state) ? collect($state)->first() : $state;

        $realPath = null;
        if ($file instanceof TemporaryUploadedFile) {
            $realPath = $file->getRealPath();
            $fileName = $file->getClientOriginalName();
        } elseif (is_string($file) && $file !== '') {
            $disk = config('thesis.upload.storage_disk', 'local');
            $realPath = \Illuminate\Support\Facades\Storage::disk($disk)->path($file);
            $fileName = basename($file);
        }

        // No file (the user removed / cancelled the upload) → hide the checklist.
        // Only on CREATE do we also clear the AI-filled inputs; on EDIT, removing
        // the PDF must NOT erase the metadata the thesis already has.
        if (! $realPath || ! is_file($realPath)) {
            $isEditing = $livewire instanceof \Filament\Resources\Pages\EditRecord;
            if (! $isEditing) {
                foreach ($aiFields as $f) {
                    $set($f, null);
                }
            }
            $finish();

            return;
        }

        $aiServiceUrl = config('thesis.ai.service_url', 'http://localhost:8001');

        // Is the AI service reachable?
        try {
            Http::timeout(3)->get("{$aiServiceUrl}/health");
        } catch (\Throwable $e) {
            $finish();
            Notification::make()
                ->title('AI service unavailable')
                ->body('Could not auto-fill from the PDF. Please enter the details manually.')
                ->warning()
                ->send();

            return;
        }

        try {
            $response = Http::timeout(90)
                ->attach('file', file_get_contents($realPath), $fileName)
                ->post("{$aiServiceUrl}/extract-header");

            if (! $response->successful()) {
                throw new \RuntimeException($response->body());
            }

            $data = $response->json();
        } catch (\Throwable $e) {
            $finish();
            Notification::make()
                ->title('Auto-fill failed')
                ->body('The AI service could not read this PDF. Please enter the details manually.')
                ->warning()
                ->send();

            return;
        }

        $filled = [];

        if (! empty($data['title'])) {
            $set('title', $data['title']);
            $filled[] = 'Title';
        }

        $authors = array_values(array_filter($data['authors'] ?? []));
        if (isset($authors[0])) {
            $set('author_name', $authors[0]);
            $filled[] = 'Authors';
        }
        if (isset($authors[1])) {
            $set('author_name_2', $authors[1]);
        }
        if (isset($authors[2])) {
            $set('author_name_3', $authors[2]);
        }

        if (! empty($data['supervisor'])) {
            $set('supervisor_name', $data['supervisor']);
            $filled[] = 'Supervisor';
        }

        // Academic year only if it matches one of the allowed options.
        $allowedYears = AcademicYear::names();
        if (! empty($data['academic_year']) && in_array($data['academic_year'], $allowedYears, true)) {
            $set('academic_year', $data['academic_year']);
            $filled[] = 'Academic Year';
        }

        // Extraction done → complete the checklist and reveal the filled form.
        $finish();

        if ($filled) {
            Notification::make()
                ->title('Auto-filled from PDF')
                ->body('Filled: '.implode(', ', $filled).'. Please review and correct if needed.')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('No metadata detected')
                ->body('The AI could not detect fields from this PDF. Please enter them manually.')
                ->info()
                ->send();
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(fn (Thesis $record) => $record->title),

                TextColumn::make('author_name')
                    ->label('Authors')
                    ->getStateUsing(fn (Thesis $record) => $record->getAuthorsString())
                    ->searchable(query: function ($query, string $search) {
                        return $query->where(function ($q) use ($search) {
                            $q->where('author_name', 'ilike', "%{$search}%")
                                ->orWhere('author_name_2', 'ilike', "%{$search}%")
                                ->orWhere('author_name_3', 'ilike', "%{$search}%");
                        });
                    }),

                TextColumn::make('department.name')
                    ->badge(),

                TextColumn::make('academic_year')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'archived' => 'gray',
                        'hidden' => 'danger',
                    }),

                TextColumn::make('extraction_status')
                    ->label('AI Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'processing' => 'info',
                        'failed' => 'danger',
                        'flagged' => 'danger',
                        default => 'warning',
                    }),

                TextColumn::make('similarities_max')
                    ->label('Similarity')
                    ->getStateUsing(function (Thesis $record) {
                        $top = $record->similarities()->first();
                        return $top ? round($top->similarity_score * 100, 1) . '%' : '—';
                    })
                    ->badge()
                    ->color(function (Thesis $record) {
                        $top = $record->similarities()->first();
                        if (!$top) return 'gray';
                        return match (true) {
                            $top->similarity_score >= config('thesis.similarity.block_threshold', 0.90) => 'danger',
                            $top->similarity_score >= config('thesis.similarity.warning_threshold', 0.70) => 'warning',
                            default => 'info',
                        };
                    }),

                TextColumn::make('downloads_count')
                    ->label('Downloads')
                    ->sortable(),

                TextColumn::make('uploader.name')
                    ->label('Uploaded By'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('department_id')
                    ->relationship('department', 'name')
                    ->label('Department')
                    ->preload(),

                SelectFilter::make('academic_year')
                    ->options(AcademicYear::options()),

                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'archived' => 'Archived',
                        'hidden' => 'Hidden',
                    ]),

                SelectFilter::make('extraction_status')
                    ->label('AI Status')
                    ->options([
                        'pending' => 'Pending',
                        'processing' => 'Processing',
                        'completed' => 'Completed',
                        'flagged' => 'Flagged (Duplicate)',
                        'failed' => 'Failed',
                    ]),
            ])
            ->actions([
                EditAction::make(),
                ViewAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    // Check the policy per record so a head can only bulk-delete
                    // theses in their own department, not the whole faculty.
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTheses::route('/'),
            'create' => Pages\CreateThesis::route('/create'),
            'view' => Pages\ViewThesis::route('/{record}'),
            'edit' => Pages\EditThesis::route('/{record}/edit'),
        ];
    }
}
