<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Pre-configured store administrator. There is no public registration; accounts
 * are provisioned by Database\Seeders\AdminSeeder and sign in with their email
 * on the same login page customers use.
 *
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $name
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['username', 'email', 'name', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Units this admin entered into the catalog.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'created_by_admin');
    }

    /**
     * Orders whose handover this admin verified.
     *
     * @return HasMany<Order, $this>
     */
    public function verifiedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'verified_by_admin');
    }
}
