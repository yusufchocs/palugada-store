<?php

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\UnitStatus;
use App\Models\Admin;
use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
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
        'cost_price' => 3_000_000,
        'selling_price' => 3_750_000,
    ]);

    $product->refresh();

    expect($product->status)->toBe(UnitStatus::Available)
        ->and($product->images)->toBe(['products/demo/1.webp', 'products/demo/2.webp'])
        ->and($product->qc_passed)->toBeTrue()
        ->and($product->warranty_days)->toBe(30)
        ->and($product->gross_profit)->toBe('750000.00');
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
    Product::factory()->featured()->booked()->create();

    expect(Product::available()->count())->toBe(2)
        ->and(Product::available()->featured()->pluck('id')->all())->toBe([$featured->id]);
});

it('relates an order to its unit, customer and verifying admin', function () {
    $order = Order::factory()->completed()->create();

    expect($order->product)->toBeInstanceOf(Product::class)
        ->and($order->user->exists)->toBeTrue()
        ->and($order->verifiedByAdmin)->toBeInstanceOf(Admin::class)
        ->and($order->product->orders->pluck('id')->all())->toBe([$order->id])
        ->and($order->verifiedByAdmin->verifiedOrders->pluck('id')->all())->toBe([$order->id]);
});

it('casts order enums, address and warranty dates', function () {
    $order = Order::factory()->shipping()->completed()->create();

    $order->refresh();

    expect($order->order_type)->toBe(OrderType::Shipping)
        ->and($order->order_type->requiresShippingAddress())->toBeTrue()
        ->and($order->status)->toBe(OrderStatus::Completed)
        ->and($order->shipping_address)->toHaveKey('recipient_name')
        ->and($order->warranty_valid_until->toDateString())->toBe(now()->addDays(30)->toDateString())
        ->and($order->isUnderWarranty())->toBeTrue();
});

it('scopes orders by their hold on a unit', function () {
    $unpaid = Order::factory()->create();
    $booked = Order::factory()->paidBooked()->create();
    Order::factory()->expired()->create();

    expect(Order::holdingUnit()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$unpaid->id, $booked->id])->sort()->values()->all())
        ->and(Order::awaitingFulfillment()->pluck('id')->all())->toBe([$booked->id])
        ->and(Order::holdExpired()->count())->toBe(0);
});

it('flags unpaid orders whose midtrans hold has elapsed', function () {
    Order::factory()->create(['created_at' => now()->subMinutes(20)]);

    expect(Order::holdExpired()->count())->toBe(1);
});

it('seeds an admin, the brand list and featured units idempotently', function () {
    $this->seed([AdminSeeder::class, BrandSeeder::class, FeaturedProductSeeder::class]);
    $this->seed([AdminSeeder::class, BrandSeeder::class, FeaturedProductSeeder::class]);

    expect(Admin::count())->toBe(1)
        ->and(Brand::count())->toBe(8)
        ->and(Product::count())->toBe(6)
        ->and(Product::featured()->count())->toBe(4);

    $admin = Admin::sole();

    expect($admin->username)->toBe(config('palugada.admin.username'))
        ->and(Hash::check(config('palugada.admin.password'), $admin->password))->toBeTrue()
        ->and($admin->password)->not->toBe(config('palugada.admin.password'));
});

it('authenticates a seeded admin through the admin guard', function () {
    $this->seed(AdminSeeder::class);

    $credentials = [
        'username' => config('palugada.admin.username'),
        'password' => config('palugada.admin.password'),
    ];

    expect(Auth::guard('admin')->attempt($credentials))->toBeTrue()
        ->and(Auth::guard('admin')->attempt([...$credentials, 'password' => 'wrong-password']))->toBeFalse();
});
