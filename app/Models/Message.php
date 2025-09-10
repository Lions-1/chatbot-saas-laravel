<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'role',
        'content_md',
        'citations_json',
        'confidence',
        'provider_used',
    ];

    protected $casts = [
        'citations_json' => 'array',
        'confidence' => 'decimal:3',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
