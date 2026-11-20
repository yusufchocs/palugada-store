<?php

use App\Enums\UnitStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $this->admin = Admin::factory()->create();
});

it('keeps guests and customers away from deleting orders', function () {
    $order = Order::factory()->create();

    $this->delete(route('admin.orders.destroy', $order), ['confirmation' => 'hapus'])
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->delete(route('admin.orders.destroy', $order), ['confirmation' => 'hapus'])
        ->assertRedirect(route('login'));

    $this->assertModelExists($order);
});

it('refuses to delete without the typed confirmation word', function (?string $typed) {
    $order = Order::factory()->create();

    $this->actingAs($this->admin, 'admin')
        ->delete(route('admin.orders.destroy', $order), ['confirmation' => $typed])
        ->assertInvalid(['confirmation' => 'Ketik "hapus" untuk menghapus pesanan ini.']);

    $this->assertModelExists($order);
})->with([
    'nothing typed' => null,
    'another word' => 'hapuss',
    'yes instead' => 'ya',
]);

it('deletes a pending order and puts its unit back on sale', function () {
    $product = Product::factory()->booking()->create();
    $order = Order::factory()->create(['product_id' => $product->id]);

    $this->actingAs($this->admin, 'admin')
        ->delete(route('admin.orders.destroy', $order), ['confirmation' => ' HAPUS '])
        ->assertRedirect(route('admin.orders.index'))
        ->assertSessionHas('status', "Pesanan {$order->order_code} dihapus. Unitnya kembali tersedia di katalog.");

    $this->assertModelMissing($order);
    expect($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('frees the unit of a paid order that was never handed over', function () {
    $product = Product::factory()->booking()->create();
    $order = Order::factory()->paid()->create(['product_id' => $product->id]);

    $this->actingAs($this->admin, 'admin')
        ->delete(route('admin.orders.destroy', $order), ['confirmation' => 'hapus']);

    $this->assertModelMissing($order);
    expect($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('leaves a handed over unit sold when its order is deleted', function () {
    $product = Product::factory()->sold()->create();
    $order = Order::factory()->completed()->create(['product_id' => $product->id]);

    $this->actingAs($this->admin, 'admin')
        ->delete(route('admin.orders.destroy', $order), ['confirmation' => 'hapus'])
        ->assertSessionHas('status', "Pesanan {$order->order_code} dihapus.");

    $this->assertModelMissing($order);
    expect($product->refresh()->status)->toBe(UnitStatus::Sold);
});

it('does not free a unit that a newer order now holds', function () {
    $product = Product::factory()->booking()->create();
    $expired = Order::factory()->expired()->create(['product_id' => $product->id]);
    $current = Order::factory()->create(['product_id' => $product->id]);

    $this->actingAs($this->admin, 'admin')
        ->delete(route('admin.orders.destroy', $expired), ['confirmation' => 'hapus']);

    $this->assertModelMissing($expired);
    $this->assertModelExists($current);
    expect($product->refresh()->status)->toBe(UnitStatus::Booking);
});
