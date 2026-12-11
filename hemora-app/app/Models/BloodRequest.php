<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'requester_id',
    'coordinator_id',
    'blood_group',
    'units',
    'urgency',
    'city',
    'needed_by',
    'status',
])]
class BloodRequest extends Model
{
    protected function casts(): array
    {
        return ['needed_by' => 'date'];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(RequestMessage::class);
    }
}
