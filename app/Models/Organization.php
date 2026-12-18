<?php

namespace App\Models;

use App\Enums\DateFormat;
use App\Enums\OrganizationStatus;
use App\Enums\TimeFormat;
use Database\Factories\OrganizationFactory;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Organizations are never deleted: deactivating one means changing its status.
 *
 * @property OrganizationStatus $status
 * @property DateFormat $date_format
 * @property TimeFormat $time_format
 */
#[Fillable([
    'name',
    'legal_name',
    'document',
    'slug',
    'status',
    'timezone',
    'locale',
    'date_format',
    'time_format',
])]
class Organization extends Model implements HasName
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /**
     * Would collide with app panel routes (/app/{slug}).
     */
    public const array RESERVED_SLUGS = [
        'login', 'logout', 'register', 'profile', 'password-reset',
        'email-verification', 'invitation', 'new', 'tenant', 'livewire', 'admin', 'api',
    ];

    /**
     * Mirrors the migration defaults so new instances have them in memory.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'timezone' => 'America/Sao_Paulo',
        'locale' => 'pt_BR',
        'date_format' => 'd/m/Y',
        'time_format' => 'H:i',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrganizationStatus::class,
            'date_format' => DateFormat::class,
            'time_format' => TimeFormat::class,
        ];
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('is_active')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function activeUsers(): BelongsToMany
    {
        return $this->users()->wherePivot('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', OrganizationStatus::Active);
    }

    public function isActive(): bool
    {
        return $this->status === OrganizationStatus::Active;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }
}
