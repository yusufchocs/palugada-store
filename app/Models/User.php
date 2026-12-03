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
 * MODEL USER: SEMUA AKUN (tabel `users`)
 *
 * Satu tabel untuk tiga peran, dibedakan oleh kolom `role`:
 *  - BUYER   : pembeli, mendaftar sendiri
 *  - CASHIER : kasir, dibuat oleh pemilik
 *  - OWNER   : pemilik toko, dibuat oleh seeder
 *
 * KEAMANAN: kolom `role` dan `is_active` sengaja TIDAK ada di daftar Fillable.
 * Jadi tidak ada formulir yang bisa mengubah peran, misalnya dengan
 * mengirim role=OWNER. Kedua kolom itu hanya bisa diisi langsung di kode.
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
// Tidak pernah ikut dikirim saat model diubah menjadi JSON.
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Nilai bawaan akun baru: pembeli yang aktif.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'BUYER',
        'is_active' => true,
    ];

    /**
     * Konversi otomatis:
     *  - password : otomatis di-hash (bcrypt) setiap kali diisi, jadi password
     *               asli tidak pernah tersimpan di database.
     *  - role     : teks "OWNER" ↔ enum UserRole::Owner.
     *  - is_active: 0/1 ↔ false/true.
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

    /**
     * Apakah akun ini punya salah satu peran yang disebut?
     * Contoh: $user->hasRole(UserRole::Cashier, UserRole::Owner)
     */
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Apakah akun ini staf toko (kasir atau pemilik)?
     */
    public function isStaff(): bool
    {
        return $this->hasRole(UserRole::Cashier, UserRole::Owner);
    }

    /**
     * Isi keranjang pembeli. Banyak-ke-banyak lewat tabel penghubung `cart_items`.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function cart(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'cart_items')->withTimestamps();
    }

    /**
     * Pesanan milik pembeli ini.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Unit yang dimasukkan akun ini ke katalog.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'created_by_admin');
    }
}
