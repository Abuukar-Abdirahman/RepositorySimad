<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThesisReference extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'thesis_id',
        'raw_text',
        'authors',
        'title',
        'year',
        'source',
        'volume',
        'pages',
        'doi',
        'url',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'order' => 'integer',
        ];
    }

    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }
}
