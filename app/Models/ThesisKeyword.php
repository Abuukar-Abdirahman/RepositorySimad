<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThesisKeyword extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'thesis_id',
        'keyword',
        'relevance_score',
    ];

    protected function casts(): array
    {
        return [
            'relevance_score' => 'float',
        ];
    }

    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }
}
