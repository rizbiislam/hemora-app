<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Direct 1-on-1 chat thread between an owner/admin/coordinator and a community member.
 */
class DirectChat extends Model
{
    protected $fillable = [
        'owner_id',
        'participant_id',
        'subject',
        'last_message_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Application-layer Row-Level Security scope: only threads the user owns or participates in.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user): void {
            $q->where('owner_id', $user->id)
                ->orWhere('participant_id', $user->id);
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DirectMessage::class)->orderBy('id');
    }

    /**
     * Purge expired direct chats and messages past the configured retention window.
     */
    public static function purgeExpired(): int
    {
        $deletedMessages = DirectMessage::query()
            ->where('expires_at', '<=', now())
            ->delete();

        self::query()
            ->where('expires_at', '<=', now())
            ->delete();

        return $deletedMessages;
    }
}
