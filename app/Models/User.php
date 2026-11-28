<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'nickname',
        'phone',
        'date_of_birth',
        'email',
        'password',
        'is_approved',
        'is_admin',
        'terms',
        'rules',
        'avatar_path',
        'cover_path',
        'profile_description',
        'location',
        'location_visible',
        'hobbies',
        'extra_info',
        'quote',
        'profile_design',
        'calendar_reminders_enabled',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The accessors that should be appended to model arrays.
     *
     * @var list<string>
     */
    protected $appends = [
        'name',
        'full_name',
    ];

    /**
     * Get the user's special days.
     */
    public function specialDays()
    {
        return $this->hasMany(SpecialDay::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function routeNotificationForWebPush(): Collection
    {
        return $this->pushSubscriptions;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_of_birth' => 'date',
            'password' => 'hashed',
            'is_approved' => 'boolean',
            'is_admin' => 'boolean',
            'terms' => 'boolean',
            'rules' => 'boolean',
            'location_visible' => 'boolean',
            'calendar_reminders_enabled' => 'boolean',
            'profile_design' => 'array',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getNameAttribute(): string
    {
        return $this->getFullNameAttribute();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin && $this->is_approved && $this->hasVerifiedEmail();
    }
}
