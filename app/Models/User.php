<?php

namespace App\Models;

use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

/**
 * `is_platform_admin` and `status` are deliberately not fillable: change them
 * only with forceFill (see App\Actions\Users\ChangeUserStatus).
 *
 * @property UserStatus $status
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasDefaultTenant, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Mirrors the migration defaults: strict mode throws on missing attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_platform_admin' => false,
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'status' => UserStatus::class,
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Organization, $this>
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot('is_active')
            ->withTimestamps();
    }

    /**
     * Active memberships, regardless of the organization's status.
     *
     * @return BelongsToMany<Organization, $this>
     */
    public function memberships(): BelongsToMany
    {
        return $this->organizations()->wherePivot('is_active', true);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->is_platform_admin,
            // Suspended organizations pass here so the user sees the explanation page.
            'app' => $this->memberships()->exists(),
            default => false,
        };
    }

    /**
     * Only active organizations are offered in the tenant switcher.
     *
     * @return Collection<int, Organization>
     */
    public function getTenants(Panel $panel): Collection
    {
        return $this->memberships()->active()->orderBy('name')->get();
    }

    /**
     * The organization status is checked later by EnsureOrganizationIsActive.
     */
    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant instanceof Organization
            && $this->memberships()->whereKey($tenant->getKey())->exists();
    }

    /**
     * Falls back to a non-active organization so the user lands on the
     * explanation page instead of a 404.
     */
    public function getDefaultTenant(Panel $panel): ?Model
    {
        return $this->getTenants($panel)->first()
            ?? $this->memberships()->orderBy('name')->first();
    }
}
