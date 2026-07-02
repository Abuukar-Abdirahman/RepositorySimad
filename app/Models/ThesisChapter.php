<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThesisChapter extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'thesis_id',
        'chapter_number',
        'title',
        'page_start',
        'page_end',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'chapter_number' => 'integer',
            'page_start' => 'integer',
            'page_end' => 'integer',
            'order' => 'integer',
        ];
    }

    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }
}
