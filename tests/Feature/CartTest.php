<?php

use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('puts a unit in the cart once, without booking it', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($buyer)->post(route('cart.store', $product->id));
    $this->actingAs($buyer)->post(route('cart.store', $product->id));

    expect($buyer->cart()->pluck('products.id')->all())->toBe([$product->id])
        ->and($product->refresh()->isBuyable())->toBeTrue();
});

it('refuses a unit that cannot be bought', function (array $state) {
    $buyer = User::factory()->create();
    $product = Product::factory()->create($state);

    $this->actingAs($buyer)->post(route('cart.store', $product->id))->assertSessionHas('status');

    expect($buyer->cart()->count())->toBe(0);
})->with([
    'booked' => [['status' => 'BOOKING']],
    'sold' => [['status' => 'SOLD']],
    'hidden' => [['is_hidden' => true]],
    'without a price' => [['price' => null]],
]);

it('asks a guest to sign in before anything is put in a cart', function () {
    $product = Product::factory()->create();

    $this->post(route('cart.store', $product->id))->assertRedirect(route('login'));

    $this->assertDatabaseCount('cart_items', 0);
});

it('keeps staff accounts out of shopping', function (string $state) {
    $product = Product::factory()->create();
    $this->actingAs(User::factory()->{$state}()->create());

    $this->post(route('cart.store', $product->id))->assertForbidden();
    $this->get(route('cart.index'))->assertForbidden();
    $this->post(route('checkout.store'), ['total' => $product->price])->assertForbidden();
})->with(['cashier', 'owner']);

it('shows the cart with a total of the units still on sale', function () {
    $buyer = User::factory()->create();
    $onSale = Product::factory()->create(['price' => 3_000_000]);
    $taken = Product::factory()->booking()->create(['price' => 5_000_000]);
    $buyer->cart()->attach([$onSale->id, $taken->id]);

    $this->actingAs($buyer)->get(route('cart.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('cart/index')
            ->has('items', 2)
            ->where('total', 3_000_000)
            ->where('ready', false)
            ->where('cartCount', 2)
            ->missing('items.0.imei')
        );
});

it('removes a unit from the buyer’s own cart only', function () {
    $product = Product::factory()->create();
    [$buyer, $other] = User::factory()->count(2)->create();
    $buyer->cart()->attach($product);
    $other->cart()->attach($product);

    $this->actingAs($buyer)->delete(route('cart.destroy', $product->id));

    expect($buyer->cart()->count())->toBe(0)
        ->and($other->cart()->count())->toBe(1);
});

it('tells the unit page whether the unit is already in the cart', function () {
    $buyer = User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($buyer)->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('inCart', false));

    $buyer->cart()->attach($product);

    $this->actingAs($buyer)->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('inCart', true));
});
