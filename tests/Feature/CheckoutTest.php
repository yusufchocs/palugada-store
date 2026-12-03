<?php

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/** A buyer whose cart holds these units. */
function buyerWith(Product ...$products): User
{
    $buyer = User::factory()->create();
    $buyer->cart()->attach(collect($products)->pluck('id'));

    return $buyer;
}

it('books every unit, records the order and empties the cart', function () {
    $this->freezeSecond();
    $first = Product::factory()->create(['price' => 3_000_000, 'imei' => '356789102345699']);
    $second = Product::factory()->create(['price' => 4_500_000]);
    $buyer = buyerWith($first, $second);

    $response = $this->actingAs($buyer)->post(route('checkout.store'), ['total' => 7_500_000]);

    $order = Order::sole();
    $response->assertRedirect(route('orders.show', $order));

    expect($order->user_id)->toBe($buyer->id)
        ->and($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->total)->toBe(7_500_000)
        ->and($order->payment_due_at->equalTo(now()->addHours(24)))->toBeTrue()
        ->and($order->items)->toHaveCount(2)
        ->and($order->items->firstWhere('product_id', $first->id)->masked_imei)->toBe('***********5699')
        ->and($first->refresh()->status)->toBe(UnitStatus::Booking)
        ->and($second->refresh()->status)->toBe(UnitStatus::Booking)
        ->and($buyer->cart()->count())->toBe(0);
});

it('gives a unit to only one of two buyers', function () {
    $product = Product::factory()->create(['price' => 3_000_000]);
    $first = buyerWith($product);
    $second = buyerWith($product);

    $this->actingAs($first)->post(route('checkout.store'), ['total' => 3_000_000]);
    $this->actingAs($second)->post(route('checkout.store'), ['total' => 3_000_000])
        ->assertSessionHasErrors('cart');

    expect(Order::sole()->user_id)->toBe($first->id);
});

it('books nothing when one unit is no longer for sale', function () {
    $onSale = Product::factory()->create(['price' => 3_000_000]);
    $taken = Product::factory()->sold()->create(['price' => 5_000_000]);
    $buyer = buyerWith($onSale, $taken);

    $this->actingAs($buyer)->post(route('checkout.store'), ['total' => 8_000_000])
        ->assertSessionHasErrors('cart');

    expect(Order::count())->toBe(0)
        ->and($onSale->refresh()->status)->toBe(UnitStatus::Available)
        ->and($buyer->cart()->count())->toBe(2);
});

it('keeps the reason when a refused checkout falls back to the cart', function () {
    $product = Product::factory()->create(['price' => 3_000_000]);
    $buyer = buyerWith($product);
    $product->update(['status' => UnitStatus::Booking]);

    $this->actingAs($buyer)
        ->from(route('checkout.create'))
        ->followingRedirects()
        ->post(route('checkout.store'), ['total' => 3_000_000])
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('cart/index')
            ->where('errors.cart', fn (string $message) => str_contains($message, 'tidak bisa dibeli'))
        );
});

it('refuses a total that no longer matches the prices', function () {
    $product = Product::factory()->create(['price' => 3_500_000]);

    // The buyer agreed to the old price; a made-up one is refused the same way.
    $this->actingAs(buyerWith($product))->post(route('checkout.store'), ['total' => 3_000_000])
        ->assertInvalid(['cart' => 'Harga berubah']);

    expect(Order::count())->toBe(0)
        ->and($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('refuses an empty cart', function () {
    $this->actingAs(User::factory()->create())->post(route('checkout.store'), ['total' => 0])
        ->assertInvalid(['cart' => 'Keranjang Anda kosong.']);

    expect(Order::count())->toBe(0);
});

it('stops a buyer who already has the most unpaid orders allowed', function () {
    $product = Product::factory()->create(['price' => 3_000_000]);
    $buyer = buyerWith($product);
    Order::factory()->count(3)->for($buyer)->create();

    $this->actingAs($buyer)->post(route('checkout.store'), ['total' => 3_000_000])
        ->assertInvalid(['cart' => '3 pesanan yang belum dibayar']);

    expect($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('shows the checkout page only for a cart that can be ordered', function () {
    $product = Product::factory()->create(['price' => 3_000_000]);
    $buyer = buyerWith($product);

    $this->actingAs($buyer)->get(route('checkout.create'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('checkout')
            ->where('total', 3_000_000)
        );

    $product->update(['status' => UnitStatus::Sold]);

    $this->actingAs($buyer)->get(route('checkout.create'))->assertRedirect(route('cart.index'));
});
