<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'father_name',
    'date_of_birth',
    'email',
    'password',
    'role',
    'requested_role',
    'account_status',
    'blood_group',
    'height_cm',
    'weight_kg',
    'city',
    'phone',
    'emergency_contact',
    'occupation',
    'nid_no',
    'driving_license_no',
    'passport_no',
    'last_donation_date',
    'donor_opt_in',
    'unavailable_until',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
            'height_cm' => 'float',
            'weight_kg' => 'float',
            'last_donation_date' => 'date',
            'donor_opt_in' => 'boolean',
            'unavailable_until' => 'date',
        ];
    }

    public function getBmiAttribute(): ?float
    {
        if (! $this->height_cm || ! $this->weight_kg || $this->height_cm <= 0) {
            return null;
        }

        $meters = $this->height_cm / 100;

        return round($this->weight_kg / ($meters * $meters), 1);
    }

    public function getBmiCategoryAttribute(): ?string
    {
        $bmi = $this->bmi;
        if ($bmi === null) {
            return null;
        }

        if ($bmi < 18.5) {
            return 'Underweight';
        }
        if ($bmi < 25.0) {
            return 'Normal';
        }
        if ($bmi < 30.0) {
            return 'Overweight';
        }

        return 'Obese';
    }

    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth?->age;
    }

    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class, 'requester_id');
    }

    public function assignedRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class, 'coordinator_id');
    }
}
