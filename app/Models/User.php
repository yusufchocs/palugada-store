<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Anyone with an account: a buyer, a cashier or the store owner. The role and
 * the active flag are deliberately not fillable, so no form can grant them.
 *
 * @property int $id
 * @property string|null $username
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $password
 * @property UserRole $role
 * @property bool $is_active
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['username', 'name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Default attribute values mirroring the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'BUYER',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Whether this account works for the store.
     */
    public function isStaff(): bool
    {
        return $this->hasRole(UserRole::Cashier, UserRole::Owner);
    }

    /**
     * Units a buyer has put aside to order.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function cart(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'cart_items')->withTimestamps();
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Units this account entered into the catalog.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'created_by_admin');
    }
}
