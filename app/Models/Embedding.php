<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Embedding extends Model
{
    protected $fillable = [
        'chunk_id',
        'vector_json',
        'dim',
        'provider',
    ];

    protected $casts = [
        'vector_json' => 'array',
    ];

    public function chunk(): BelongsTo
    {
        return $this->belongsTo(KbChunk::class, 'chunk_id');
    }
}
