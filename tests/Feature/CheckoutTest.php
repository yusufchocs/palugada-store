<?php

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\UnitStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->user = User::factory()->create();
});

function shippingPayload(array $overrides = []): array
{
    return array_merge([
        'order_type' => OrderType::Shipping->value,
        'shipping_address' => [
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'address' => 'Jl. Merdeka No. 10',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'postal_code' => '40111',
            'notes' => null,
        ],
    ], $overrides);
}

it('sends a guest to login before the cart', function () {
    $product = Product::factory()->create();

    $this->post(route('cart.store', $product))->assertRedirect(route('login'));
    $this->get(route('checkout.show'))->assertRedirect(route('login'));
    $this->post(route('orders.store'), ['order_type' => OrderType::StorePickup->value])
        ->assertRedirect(route('login'));

    expect(Order::count())->toBe(0);
});

it('adds a unit to the cart and shows the checkout page', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->user)
        ->post(route('cart.store', $product))
        ->assertRedirect(route('checkout.show'));

    $this->actingAs($this->user)
        ->get(route('checkout.show'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('checkout')
            ->where('product.id', $product->id)
            ->has('orderTypes', 2)
        );
});

it('refuses to cart a unit that is already booked', function () {
    $product = Product::factory()->booked()->create();

    $this->actingAs($this->user)
        ->from(route('products.index'))
        ->post(route('cart.store', $product))
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('status');

    $this->actingAs($this->user)
        ->get(route('checkout.show'))
        ->assertRedirect(route('products.index'));
});

it('drops a unit from the cart once someone else books it', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->user)->post(route('cart.store', $product));

    $product->update(['status' => UnitStatus::Booked]);

    $this->actingAs($this->user)
        ->get(route('checkout.show'))
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('status');
});

it('places a store pickup order and holds the unit', function () {
    $product = Product::factory()->create(['selling_price' => 4_350_000]);

    $this->actingAs($this->user)->post(route('cart.store', $product));

    $this->actingAs($this->user)
        ->post(route('orders.store'), ['order_type' => OrderType::StorePickup->value])
        ->assertRedirect();

    $order = Order::sole();

    expect($order->user_id)->toBe($this->user->id)
        ->and($order->product_id)->toBe($product->id)
        ->and($order->order_type)->toBe(OrderType::StorePickup)
        ->and($order->status)->toBe(OrderStatus::Unpaid)
        ->and($order->total_amount)->toBe('4350000.00')
        ->and($order->shipping_address)->toBeNull()
        ->and($order->order_number)->toStartWith('ORD-')
        ->and($order->expires_at->isAfter(now()))->toBeTrue()
        ->and($product->refresh()->status)->toBe(UnitStatus::PendingPayment);
});

it('places a shipping order with the recipient address', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->user)->post(route('cart.store', $product));
    $this->actingAs($this->user)->post(route('orders.store'), shippingPayload());

    $order = Order::sole();

    expect($order->order_type)->toBe(OrderType::Shipping)
        ->and($order->shipping_address)->toMatchArray([
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
        ])
        ->and($order->delivery_address)->toContain('Bandung');
});

it('requires an address for a shipping order', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->user)->post(route('cart.store', $product));

    $this->actingAs($this->user)
        ->post(route('orders.store'), ['order_type' => OrderType::Shipping->value])
        ->assertSessionHasErrors([
            'shipping_address.recipient_name',
            'shipping_address.address',
            'shipping_address.city',
        ]);

    expect(Order::count())->toBe(0)
        ->and($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('ignores an address sent with a store pickup order', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->user)->post(route('cart.store', $product));
    $this->actingAs($this->user)->post(route('orders.store'), shippingPayload([
        'order_type' => OrderType::StorePickup->value,
    ]));

    expect(Order::sole()->shipping_address)->toBeNull();
});

it('empties the cart after an order is placed', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->user)->post(route('cart.store', $product));
    $this->actingAs($this->user)->post(route('orders.store'), ['order_type' => OrderType::StorePickup->value]);

    $this->actingAs($this->user)
        ->get(route('checkout.show'))
        ->assertRedirect(route('products.index'));
});

it('refuses a second order for a unit that is already held', function () {
    $product = Product::factory()->create();
    $otherBuyer = User::factory()->create();

    $this->actingAs($this->user)->post(route('cart.store', $product));
    $this->actingAs($this->user)->post(route('orders.store'), ['order_type' => OrderType::StorePickup->value]);

    // The second buyer queued the same unit before it was held.
    $this->actingAs($otherBuyer)->withSession(['cart.product_id' => $product->id])
        ->post(route('orders.store'), ['order_type' => OrderType::StorePickup->value])
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('status');

    expect(Order::count())->toBe(1);
});

it('lets the database reject a double hold even without the lock', function () {
    $product = Product::factory()->pendingPayment()->create();
    Order::factory()->create([
        'product_id' => $product->id,
        'status' => OrderStatus::Unpaid,
    ]);

    // The partial unique index is the backstop behind the row lock.
    expect(fn () => Order::factory()->create([
        'product_id' => $product->id,
        'status' => OrderStatus::Unpaid,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('empties the cart on request', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->user)->post(route('cart.store', $product));

    $this->actingAs($this->user)
        ->delete(route('cart.destroy'))
        ->assertRedirect(route('products.index'));

    $this->actingAs($this->user)
        ->get(route('checkout.show'))
        ->assertRedirect(route('products.index'));
});

it('shows an order to its owner only', function () {
    $order = Order::factory()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('orders/show')
            ->where('order.order_number', $order->order_number)
            ->where('order.whatsapp_url', null)
            ->has('order.product.masked_imei')
        );

    $this->actingAs(User::factory()->create())
        ->get(route('orders.show', $order))
        ->assertNotFound();
});

it('builds the whatsapp confirmation link once the order is paid', function () {
    $order = Order::factory()->paidBooked()->create([
        'user_id' => $this->user->id,
        'pickup_verification_code' => 'BOOK-4321',
    ]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('order.whatsapp_url', fn (string $url) => str_contains($url, 'https://wa.me/')
                && str_contains(rawurldecode($url), $order->order_number)
                && str_contains(rawurldecode($url), 'BOOK-4321')
                && str_contains(rawurldecode($url), 'Ambil di Toko')
            )
        );
});

it('puts the shipping recipient in the whatsapp message', function () {
    $order = Order::factory()->shipping()->paidBooked()->create(['user_id' => $this->user->id]);

    $message = rawurldecode($order->whatsappConfirmationUrl());

    expect($message)->toContain('Kirim Ekspedisi')
        ->and($message)->toContain($order->shipping_address['recipient_name'])
        ->and($message)->toContain($order->product->imei);
});

it('serializes the warranty date as a plain date, not a timestamp', function () {
    // A plain 'date' cast still calls Eloquent's serializeDate(), which
    // always emits a full ISO datetime; warranty_valid_until needs an
    // explicit "date:Y-m-d" cast to come out as just "2026-12-05".
    $order = Order::factory()->completed()->create([
        'user_id' => $this->user->id,
        'warranty_valid_until' => '2026-12-05',
    ]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('order.warranty_valid_until', '2026-12-05')
        );
});
