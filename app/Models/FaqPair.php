<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaqPair extends Model
{
    protected $fillable = [
        'site_id',
        'question',
        'answer_md',
        'language',
        'tags',
    ];

    protected $casts = [
        'tags' => 'array',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
