<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'phone',
    'partner_type',
    'company_name',
    'registration_number',
    'professional_status',
    'professional_document_path',
    'account_status',
    'bio',
    'avatar_path',
    'city',
    'address',
    'show_phone',
    'show_email',
    'consent_gcu_at',
    'notification_preferences',
    'email_verification_token',
    'purge_at',
])]
#[Hidden(['password', 'remember_token', 'email_verification_token', 'professional_document_path'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'show_phone' => 'boolean',
            'show_email' => 'boolean',
            'consent_gcu_at' => 'datetime',
            'notification_preferences' => 'array',
            'purge_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class, 'sender_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function savedSearches(): HasMany
    {
        return $this->hasMany(SavedSearch::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function interests(): HasMany
    {
        return $this->hasMany(Interest::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'requester_id');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class, 'recommender_id');
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }

    public function hasAnyRole(array $slugs): bool
    {
        return $this->roles()->whereIn('slug', $slugs)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['moderator', 'functional_admin', 'technical_admin', 'super_admin']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isActive(): bool
    {
        return $this->account_status === 'active' && $this->email_verified_at !== null;
    }

    public function canPublish(): bool
    {
        if (! $this->isActive() || $this->trashed()) {
            return false;
        }

        return $this->partner_type !== 'professional' || $this->professional_status === 'approved';
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('account_status', 'active')->whereNotNull('email_verified_at');
    }
}
