<?php

use App\Enums\UnitStatus;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\BrandSeeder;
use Database\Seeders\FeaturedProductSeeder;

it('assigns auto-increment integer keys to the catalog models', function () {
    $product = Product::factory()->create();

    expect($product->id)->toBeInt()
        ->and($product->brand_id)->toBeInt();
});

it('casts product attributes to their domain types', function () {
    $product = Product::factory()->create([
        'images' => ['products/demo/1.webp', 'products/demo/2.webp'],
    ]);

    $product->refresh();

    expect($product->status)->toBe(UnitStatus::Available)
        ->and($product->images)->toBe(['products/demo/1.webp', 'products/demo/2.webp'])
        ->and($product->qc_passed)->toBeTrue()
        ->and($product->warranty_days)->toBe(30);
});

it('resolves product and brand route bindings by slug', function () {
    $product = Product::factory()->create();

    expect($product->getRouteKeyName())->toBe('slug')
        ->and($product->getRouteKey())->toBe($product->slug)
        ->and(Brand::factory()->create()->getRouteKeyName())->toBe('slug');
});

it('scopes the catalog to available and featured units', function () {
    $featured = Product::factory()->featured()->create();
    Product::factory()->create();
    Product::factory()->featured()->booking()->create();

    expect(Product::available()->count())->toBe(2)
        ->and(Product::available()->featured()->pluck('id')->all())->toBe([$featured->id]);
});

it('seeds an admin, the brand list and featured units idempotently', function () {
    config(['palugada.admin.password' => 'kata-sandi-awal-uji']);

    $this->seed([AdminSeeder::class, BrandSeeder::class, FeaturedProductSeeder::class]);
    $this->seed([AdminSeeder::class, BrandSeeder::class, FeaturedProductSeeder::class]);

    expect(User::count())->toBe(1)
        ->and(Brand::count())->toBe(8)
        ->and(Product::count())->toBe(6)
        ->and(Product::featured()->count())->toBe(4);

    $admin = User::sole();

    expect($admin->username)->toBe(config('palugada.admin.username'))
        ->and(Hash::check(config('palugada.admin.password'), $admin->password))->toBeTrue()
        ->and($admin->password)->not->toBe(config('palugada.admin.password'));
});

it('keeps a changed admin password when seeding again', function () {
    $this->seed(AdminSeeder::class);
    User::sole()->update(['password' => 'password-baru-yang-panjang']);

    $this->seed(AdminSeeder::class);

    expect(Hash::check('password-baru-yang-panjang', User::sole()->password))->toBeTrue();
});

it('authenticates a seeded admin through the admin guard', function () {
    config(['palugada.admin.password' => 'kata-sandi-awal-uji']);

    $this->seed(AdminSeeder::class);

    $credentials = [
        'username' => config('palugada.admin.username'),
        'password' => config('palugada.admin.password'),
    ];

    expect(Auth::attempt($credentials))->toBeTrue()
        ->and(Auth::attempt([...$credentials, 'password' => 'wrong-password']))->toBeFalse();
});

it('locks the seeded owner behind a random password when none is configured', function (?string $configured) {
    config(['palugada.admin.password' => $configured]);

    $this->seed(AdminSeeder::class);

    expect(Hash::check('', User::sole()->password))->toBeFalse()
        ->and(Hash::check('PalugadaAdmin#2026', User::sole()->password))->toBeFalse();
})->with(['not set' => [null], 'left empty' => ['']]);
