<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;

class Thesis extends Model
{
    use Searchable;
    protected $fillable = [
        'title',
        'slug',
        'author_name',
        'author_name_2',
        'author_name_3',
        'supervisor_name',
        'abstract',
        'academic_year',
        'department_id',
        'file_path',
        'file_size',
        'page_count',
        'language',
        'status',
        'is_downloadable',
        'downloads_count',
        'views_count',
        'metadata_extracted',
        'extraction_status',
        'extraction_error',
        'ai_abstract',
        'uploaded_by',
        'ai_processed_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata_extracted' => 'boolean',
            'is_downloadable' => 'boolean',
            'downloads_count' => 'integer',
            'views_count' => 'integer',
            'file_size' => 'integer',
            'ai_processed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Thesis $thesis) {
            if (empty($thesis->slug)) {
                $thesis->slug = Str::slug($thesis->title);
            }
        });
    }

    // ── Search Index ──

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author_name' => $this->author_name,
            'author_name_2' => $this->author_name_2,
            'author_name_3' => $this->author_name_3,
            'supervisor_name' => $this->supervisor_name,
            'abstract' => $this->abstract,
            'ai_abstract' => $this->ai_abstract,
            'academic_year' => $this->academic_year,
            'language' => $this->language,
            'department' => $this->department?->name,
            'faculty' => $this->department?->faculty?->name,
            'keywords' => $this->keywords->pluck('keyword')->implode(', '),
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return $this->status === 'active';
    }

    // ── Relationships ──

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(ThesisKeyword::class);
    }

    public function vector(): HasOne
    {
        return $this->hasOne(ThesisVector::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function references(): HasMany
    {
        return $this->hasMany(ThesisReference::class)->orderBy('order');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(ThesisChapter::class)->orderBy('order');
    }

    public function tableOfContents(): HasMany
    {
        return $this->hasMany(ThesisTableOfContent::class)->orderBy('order');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function downloadLogs(): HasMany
    {
        return $this->hasMany(DownloadLog::class);
    }

    public function similarities(): HasMany
    {
        return $this->hasMany(ThesisSimilarity::class)->orderByDesc('similarity_score');
    }

    // ── Methods ──

    public function incrementDownloads(): void
    {
        $this->increment('downloads_count');
    }

    public function incrementViews(): void
    {
        $this->increment('views_count');
    }

    /** All non-empty authors (1–3) as an array. */
    public function getAuthors(): array
    {
        return array_values(array_filter([
            $this->author_name,
            $this->author_name_2,
            $this->author_name_3,
        ], fn ($a) => filled($a)));
    }

    /** All authors joined into one string, e.g. "Ali, Omar & Hassan". */
    public function getAuthorsString(): string
    {
        $authors = $this->getAuthors();
        if (count($authors) <= 1) {
            return $authors[0] ?? '';
        }
        $last = array_pop($authors);
        return implode(', ', $authors).' & '.$last;
    }

    public function getFileSizeFormatted(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        return number_format($bytes / 1024, 1) . ' KB';
    }

    public function isProcessed(): bool
    {
        return $this->metadata_extracted === true;
    }

    public function needsProcessing(): bool
    {
        return $this->metadata_extracted === false;
    }

    public function getKeywordsList(): array
    {
        return $this->keywords->pluck('keyword')->toArray();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }

    public function isHidden(): bool
    {
        return $this->status === 'hidden';
    }

    public function isVisible(): bool
    {
        return $this->status !== 'hidden';
    }

    // ── Scopes ──

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeVisible($query)
    {
        return $query->where('status', '!=', 'hidden');
    }

    public function scopeArchived($query)
    {
        return $query->where('status', 'archived');
    }

    public function scopeProcessed($query)
    {
        return $query->where('metadata_extracted', true);
    }

    public function scopeByDepartment($query, int $deptId)
    {
        return $query->where('department_id', $deptId);
    }

    public function scopeByYear($query, string $year)
    {
        return $query->where('academic_year', $year);
    }

    public function scopeDownloadable($query)
    {
        return $query->where('is_downloadable', true);
    }

    public function scopeSearch($query, string $term)
    {
        return $query->whereFullText(['title', 'author_name'], $term);
    }
}
