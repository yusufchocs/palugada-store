<?php

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Models\Order;
use App\Models\Product;

it('expires an unpaid order and returns its unit to the catalog', function () {
    $product = Product::factory()->pendingPayment()->create();
    $order = Order::factory()->create([
        'product_id' => $product->id,
        'status' => OrderStatus::Unpaid,
        'created_at' => now()->subMinutes(20),
    ]);

    $this->artisan('orders:release-expired-holds')
        ->expectsOutputToContain('Released 1 expired hold(s).')
        ->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('leaves a hold that has not expired yet', function () {
    $product = Product::factory()->pendingPayment()->create();
    $order = Order::factory()->create([
        'product_id' => $product->id,
        'status' => OrderStatus::Unpaid,
    ]);

    $this->artisan('orders:release-expired-holds')->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Unpaid)
        ->and($product->refresh()->status)->toBe(UnitStatus::PendingPayment);
});

it('never touches a paid booking', function () {
    $product = Product::factory()->booked()->create();
    $order = Order::factory()->paidBooked()->create([
        'product_id' => $product->id,
    ]);

    $this->artisan('orders:release-expired-holds')->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::PaidBooked)
        ->and($product->refresh()->status)->toBe(UnitStatus::Booked);
});

it('does not resurrect a unit the admin already sold or archived', function () {
    $product = Product::factory()->sold()->create();
    $order = Order::factory()->create([
        'product_id' => $product->id,
        'status' => OrderStatus::Unpaid,
        'created_at' => now()->subMinutes(20),
    ]);

    $this->artisan('orders:release-expired-holds')->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($product->refresh()->status)->toBe(UnitStatus::Sold);
});

it('releases the unit so the next buyer can order it', function () {
    $product = Product::factory()->pendingPayment()->create();
    Order::factory()->create([
        'product_id' => $product->id,
        'status' => OrderStatus::Unpaid,
        'created_at' => now()->subMinutes(20),
    ]);

    $this->artisan('orders:release-expired-holds')->assertSuccessful();

    // The partial unique index only covers live orders, so the expired one no
    // longer blocks a fresh booking for the same unit.
    $next = Order::factory()->create([
        'product_id' => $product->id,
        'status' => OrderStatus::Unpaid,
    ]);

    expect($next->exists)->toBeTrue()
        ->and(Order::query()->where('product_id', $product->id)->count())->toBe(2);
});
