<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KbChunk extends Model
{
    protected $fillable = [
        'doc_id',
        'ordinal',
        'text_md',
        'tokens',
        'lang',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(KbDocument::class, 'doc_id');
    }

    public function embedding(): HasOne
    {
        return $this->hasOne(Embedding::class, 'chunk_id');
    }
}
