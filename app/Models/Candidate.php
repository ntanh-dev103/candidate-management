<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Candidate extends Model
{
    use HasFactory;

    protected $fillable = [

        'full_name',
        'email',
        'phone',
        'status',

        'activation_sent_at',
        'activated_at',

        'date_of_birth',
        'gender',
        'avatar_url',
        'address',
        'current_country',

        'headline',
        'experience_years',
        'education_level',
        'current_job_title',
        'cv_url',

        'desired_country',
        'desired_job_type',
        'desired_salary_min',
        'desired_salary_currency',

        'is_profile_complete',
        'last_active_at',
        'rating',

        'profile_reminded_at',


        'languages',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'experience_years' => 'integer',
        'desired_salary_min' => 'decimal:2',
        'is_profile_complete' => 'boolean',
        'activation_sent_at' => 'datetime',
        'activated_at' => 'datetime',
        'last_active_at' => 'datetime',
        'profile_reminded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Candidate $candidate) {
            if ($candidate->avatar_url) {
                Storage::disk('public')->delete($candidate->avatar_url);
            }

            if ($candidate->cv_url) {
                Storage::disk('public')->delete($candidate->cv_url);
            }
        });
    }

    public function scopeEligibleForCvReminder($query)
    {
        return $query
            ->whereNull('cv_url')
            ->whereNotNull('activated_at');
    }

    public function scopeInactiveForReminder($query, int $days = 30)
    {
        $cutoff = now()->subDays($days);

        return $query->where(function ($subQuery) use ($cutoff) {
            $subQuery->whereNull('last_active_at')
                ->orWhere('last_active_at', '<=', $cutoff);
        });
    }

    public function scopeEligibleForProfileReminder($query)
    {
        return $query
            ->whereNotNull('activated_at')
            ->where('activated_at', '<=', now()->subMinutes(2))
            ->whereNull('profile_reminded_at')
            ->where(function ($subQuery) {
                $subQuery->whereNull('cv_url')
                    ->orWhereNull('avatar_url');
            });
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class);
    }

    public function educations(): HasMany
    {
        return $this->hasMany(Education::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class);
    }

    public function getAvatarInitialsAttribute(): string
    {
        $name = trim((string) $this->full_name);

        if ($name === '') {
            return 'C';
        }

        $parts = preg_split('/\s+/', $name) ?: [];

        $initials = collect($parts)
            ->filter()
            ->take(2)
            ->map(function (string $part): string {
                return mb_strtoupper(mb_substr($part, 0, 1));
            })
            ->implode('');

        return $initials !== '' ? $initials : 'C';
    }

    public function getAvatarFallbackColorAttribute(): string
    {
        $seed = $this->full_name ?: (string) $this->id;
        $hash = md5($seed);

        return '#' . substr($hash, 0, 6);
    }
}
