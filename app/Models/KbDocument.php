<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KbDocument extends Model
{
    protected $fillable = [
        'site_id',
        'source_type',
        'url_or_path',
        'status',
        'lang',
        'hash',
        'fetched_at',
    ];

    protected $casts = [
        'fetched_at' => 'datetime',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(KbChunk::class, 'doc_id');
    }
}
