<?php

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
});

it('keeps guests and customers out of every order route', function () {
    $order = Order::factory()->paidBooked()->create();

    $this->get('/admin/orders')->assertRedirect(route('login'));
    $this->get("/admin/orders/{$order->id}")->assertRedirect(route('login'));
    $this->patch("/admin/orders/{$order->id}/tracking", ['shipping_tracking_number' => 'JX123'])
        ->assertRedirect(route('login'));
    $this->post("/admin/orders/{$order->id}/complete")->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get('/admin/orders')
        ->assertRedirect(route('login'));

    expect($order->refresh()->status)->toBe(OrderStatus::PaidBooked);
});

it('lists orders for an admin', function () {
    $order = Order::factory()->paidBooked()->create();

    $this->actingAs($this->admin, 'admin')
        ->get('/admin/orders')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/orders/index')
            ->has('orders.data', 1)
            ->where('orders.data.0.order_number', $order->order_number)
            ->has('statuses')
        );
});

it('filters orders by search term and status', function () {
    $pickup = Order::factory()->paidBooked()->create([
        'order_number' => 'ORD-PICKUP01',
    ]);
    $shipping = Order::factory()->shipping()->create([
        'order_number' => 'ORD-SHIP0001',
        'status' => OrderStatus::Unpaid,
    ]);

    $this->actingAs($this->admin, 'admin')
        ->get('/admin/orders?search=ORD-PICKUP01')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $pickup->id)
        );

    $this->actingAs($this->admin, 'admin')
        ->get('/admin/orders?search='.$shipping->user->name)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $shipping->id)
        );

    $this->actingAs($this->admin, 'admin')
        ->get('/admin/orders?status=unpaid')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $shipping->id)
        );
});

it('shows an order with its imei and cost price visible', function () {
    $product = Product::factory()->booked()->create(['imei' => '356789102345688', 'cost_price' => 4_000_000]);
    $order = Order::factory()->paidBooked()->create(['product_id' => $product->id]);

    $this->actingAs($this->admin, 'admin')
        ->get("/admin/orders/{$order->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/orders/show')
            ->where('order.product.imei', '356789102345688')
            ->where('order.product.cost_price', '4000000.00')
        );
});

it('saves the courier tracking number for a shipping order', function () {
    $order = Order::factory()->shipping()->paidBooked()->create();

    $this->actingAs($this->admin, 'admin')
        ->patch("/admin/orders/{$order->id}/tracking", ['shipping_tracking_number' => 'JX0001234ID'])
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($order->refresh()->shipping_tracking_number)->toBe('JX0001234ID')
        ->and($order->status)->toBe(OrderStatus::PaidBooked);
});

it('refuses a tracking number for a store pickup order', function () {
    $order = Order::factory()->paidBooked()->create();

    $this->actingAs($this->admin, 'admin')
        ->patch("/admin/orders/{$order->id}/tracking", ['shipping_tracking_number' => 'JX0001234ID'])
        ->assertSessionHasErrors('shipping_tracking_number');
});

it('refuses a tracking number once the order is no longer awaiting fulfillment', function () {
    $order = Order::factory()->shipping()->completed()->create();

    $this->actingAs($this->admin, 'admin')
        ->patch("/admin/orders/{$order->id}/tracking", ['shipping_tracking_number' => 'JX0001234ID'])
        ->assertSessionHasErrors('order');
});

it('completes an order and starts warranty', function () {
    $product = Product::factory()->booked()->create(['warranty_days' => 30]);
    $order = Order::factory()->paidBooked()->create([
        'product_id' => $product->id,
        'pickup_verification_code' => 'BOOK-4321',
    ]);

    $this->actingAs($this->admin, 'admin')
        ->post("/admin/orders/{$order->id}/complete", ['verification_code' => 'book-4321'])
        ->assertRedirect(route('admin.orders.show', $order))
        ->assertSessionHas('status');

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->wa_confirmed)->toBeTrue()
        ->and($order->booking_verified_at)->not->toBeNull()
        ->and($order->warranty_valid_until->toDateString())->toBe(now()->addDays(30)->toDateString())
        ->and($order->verified_by_admin)->toBe($this->admin->id)
        ->and($product->refresh()->status)->toBe(UnitStatus::Sold);
});

it('shows the admin a plain warranty date, not a timestamp', function () {
    $order = Order::factory()->paidBooked()->create(['pickup_verification_code' => 'BOOK-4321']);

    $this->actingAs($this->admin, 'admin')
        ->post("/admin/orders/{$order->id}/complete", ['verification_code' => 'BOOK-4321']);

    $expected = now()->addDays($order->product->warranty_days)->toDateString();

    $this->actingAs($this->admin, 'admin')
        ->get("/admin/orders/{$order->id}")
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('order.warranty_valid_until', $expected)
        );
});

it('rejects a wrong booking code and completes nothing', function () {
    $product = Product::factory()->booked()->create();
    $order = Order::factory()->paidBooked()->create([
        'product_id' => $product->id,
        'pickup_verification_code' => 'BOOK-4321',
    ]);

    $this->actingAs($this->admin, 'admin')
        ->post("/admin/orders/{$order->id}/complete", ['verification_code' => 'BOOK-0000'])
        ->assertSessionHasErrors('verification_code');

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::PaidBooked)
        ->and($order->wa_confirmed)->toBeFalse()
        ->and($product->refresh()->status)->toBe(UnitStatus::Booked);
});

it('requires a booking code before completing a store pickup order', function () {
    $order = Order::factory()->paidBooked()->create(['pickup_verification_code' => 'BOOK-4321']);

    $this->actingAs($this->admin, 'admin')
        ->post("/admin/orders/{$order->id}/complete")
        ->assertSessionHasErrors('verification_code');

    expect($order->refresh()->status)->toBe(OrderStatus::PaidBooked);
});

it('refuses to complete a shipping order with no tracking number on file', function () {
    $order = Order::factory()->shipping()->paidBooked()->create();

    expect($order->shipping_tracking_number)->toBeNull();

    $this->actingAs($this->admin, 'admin')
        ->post("/admin/orders/{$order->id}/complete")
        ->assertSessionHasErrors('order');

    expect($order->refresh()->status)->toBe(OrderStatus::PaidBooked);
});

it('completes a shipping order once a tracking number is on file', function () {
    $product = Product::factory()->booked()->create(['warranty_days' => 30]);
    $order = Order::factory()->shipping()->paidBooked()->create([
        'product_id' => $product->id,
        'shipping_tracking_number' => 'JX0001234ID',
    ]);

    $this->actingAs($this->admin, 'admin')
        ->post("/admin/orders/{$order->id}/complete")
        ->assertRedirect(route('admin.orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($product->refresh()->status)->toBe(UnitStatus::Sold);
});

it('refuses to complete an order that is not awaiting fulfillment', function () {
    $unpaid = Order::factory()->create();
    $completed = Order::factory()->completed()->create();

    $this->actingAs($this->admin, 'admin')
        ->post("/admin/orders/{$unpaid->id}/complete")
        ->assertSessionHasErrors('order');

    $this->actingAs($this->admin, 'admin')
        ->post("/admin/orders/{$completed->id}/complete")
        ->assertSessionHasErrors('order');
});

it('summarizes revenue, gross profit and the fulfillment queue on the dashboard', function () {
    $soldProduct = Product::factory()->sold()->create(['cost_price' => 3_000_000, 'selling_price' => 4_500_000]);
    Order::factory()->completed()->create([
        'product_id' => $soldProduct->id,
        'total_amount' => 4_500_000,
    ]);

    $queuedProduct = Product::factory()->booked()->create();
    $queued = Order::factory()->paidBooked()->create(['product_id' => $queuedProduct->id]);

    $this->actingAs($this->admin, 'admin')
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/dashboard')
            ->where('stats.total_revenue', fn (string $value) => (float) $value === 4_500_000.0)
            ->where('stats.gross_profit', fn (string $value) => (float) $value === 1_500_000.0)
            ->where('stats.booked_units', 1)
            ->has('fulfillmentQueue', 1)
            ->where('fulfillmentQueue.0.id', $queued->id)
        );
});
