<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThesisSimilarity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'thesis_id',
        'similar_thesis_id',
        'similarity_score',
        'level',
        'admin_approved',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'similarity_score' => 'float',
            'admin_approved' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }

    public function similarThesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class, 'similar_thesis_id');
    }
}
