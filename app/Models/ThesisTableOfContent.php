<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThesisTableOfContent extends Model
{
    public $timestamps = false;

    protected $table = 'thesis_table_of_contents';

    protected $fillable = [
        'thesis_id',
        'title',
        'depth',
        'page_number',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'depth' => 'integer',
            'page_number' => 'integer',
            'order' => 'integer',
        ];
    }

    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }
}
