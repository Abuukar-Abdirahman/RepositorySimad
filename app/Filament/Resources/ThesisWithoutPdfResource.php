<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ThesisWithoutPdfResource\Pages;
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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Register a thesis WITHOUT a PDF — title + basic metadata only.
 * Uses the same Thesis model, but the list is scoped to records that
 * have no PDF file, and the form has no file upload.
 */
class ThesisWithoutPdfResource extends Resource
{
    protected static ?string $model = Thesis::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-minus';

    protected static string | \UnitEnum | null $navigationGroup = 'Thesis Management';

    protected static ?string $navigationLabel = 'Thesis (No PDF)';

    protected static ?string $modelLabel = 'Thesis (No PDF)';

    protected static ?string $slug = 'theses-no-pdf';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $user = auth()->user();
        // Only theses with no PDF attached.
        $query = parent::getEloquentQuery()->whereNull('file_path');

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        // faculty (dean) AND head both read across their whole faculty.
        // (A head's write access stays limited to their own department — see ThesisPolicy.)
        if (($user->hasRole('faculty') || $user->hasRole('head')) && $user->faculty_id) {
            $deptIds = Department::where('faculty_id', $user->faculty_id)->pluck('id');
            return $query->whereIn('department_id', $deptIds);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thesis Information (no PDF)')
                    ->description('Register a thesis record without uploading a PDF. When editing, you can attach a PDF here — it will be stored and the AI will run extraction & similarity checking in the background.')
                    ->schema([
                        // Optional PDF attachment — only on edit. Attaching a PDF
                        // here stores the file and triggers the full AI pipeline
                        // (extraction + similarity check). Leaving it empty just
                        // updates the metadata as usual.
                        FileUpload::make('file_path')
                            ->label('Attach PDF (optional)')
                            ->acceptedFileTypes(['application/pdf'])
                            ->directory('theses')
                            ->visibleOn('edit')
                            ->helperText('Optional. Attach a PDF to store it and let the AI extract references, chapters, keywords and run the similarity check. Leave empty to just update the details below.')
                            ->columnSpanFull(),

                        TextInput::make('title')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull()
                            ->rules([
                                function ($get) {
                                    return function (string $attribute, $value, \Closure $fail) use ($get) {
                                        $query = \App\Models\Thesis::whereRaw('LOWER(title) = ?', [strtolower(trim($value))]);
                                        // Ignore the current record when editing.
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
                                if (! $user || $user->hasRole('super_admin')) {
                                    return $query;
                                }
                                // Faculty deans AND department heads choose from
                                // any department in their own faculty (the per-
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
                            ->default(false)
                            ->helperText('No PDF attached, so downloads are off by default.'),
                    ])
                    ->columns(2),
            ]);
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
                        default => 'gray',
                    }),

                TextColumn::make('uploader.name')
                    ->label('Added By'),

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
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    // Per-record policy check so a head only bulk-deletes their own dept.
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
            'index' => Pages\ListThesisWithoutPdfs::route('/'),
            'create' => Pages\CreateThesisWithoutPdf::route('/create'),
            'edit' => Pages\EditThesisWithoutPdf::route('/{record}/edit'),
        ];
    }
}
