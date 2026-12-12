<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Expiring message inside a direct 1-on-1 chat thread.
 */
class DirectMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'direct_chat_id',
        'sender_id',
        'body',
        'is_encrypted',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function chat(): BelongsTo
    {
        return $this->belongsTo(DirectChat::class, 'direct_chat_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
