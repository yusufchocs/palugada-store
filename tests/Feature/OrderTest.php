<?php

use App\Enums\OrderCanceller;
use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

it('dates the order code by the store’s calendar', function () {
    // 00:30 on 1 December in Makassar is still 30 November in UTC.
    $this->travelTo(CarbonImmutable::parse('2026-12-01 00:30', 'Asia/Makassar'));

    expect(Order::newCode())->toStartWith('PLG-261201-');
});

/**
 * An unpaid order holding one booked unit.
 *
 * @return array{Order, Product}
 */
function orderHoldingUnit(): array
{
    $item = OrderItem::factory()->create(['price' => 3_000_000]);

    return [$item->order, Product::findOrFail($item->product_id)];
}

it('shows a buyer their own order', function () {
    [$order] = orderHoldingUnit();

    $this->actingAs($order->user)->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('orders/show')
            ->where('order.code', $order->code)
            ->where('order.status', 'PENDING_PAYMENT')
            ->where('order.items.0.price', 3_000_000)
        );
});

it('hides another buyer’s order', function () {
    [$order, $product] = orderHoldingUnit();
    $this->actingAs(User::factory()->create());

    $this->get(route('orders.show', $order))->assertNotFound();
    $this->patch(route('orders.cancel', $order))->assertNotFound();

    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($product->refresh()->status)->toBe(UnitStatus::Booking);
});

it('lists only the buyer’s orders on their account', function () {
    [$mine] = orderHoldingUnit();
    orderHoldingUnit();

    $this->actingAs($mine->user)->get(route('account'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('orders', 1)
            ->where('orders.0.code', $mine->code)
        );
});

it('puts the unit back on sale when the buyer cancels', function () {
    [$order, $product] = orderHoldingUnit();

    $this->actingAs($order->user)->patch(route('orders.cancel', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->cancelled_by)->toBe(OrderCanceller::Buyer)
        ->and($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('does not release a unit again for an order already cancelled', function () {
    [$order, $product] = orderHoldingUnit();
    $order->cancel(OrderCanceller::Buyer);
    // Someone else has booked the unit since.
    $product->refresh()->update(['status' => UnitStatus::Booking]);

    $this->actingAs($order->user)->patch(route('orders.cancel', $order))
        ->assertSessionHas('status', 'Pesanan ini sudah tidak bisa dibatalkan.');

    expect($product->refresh()->status)->toBe(UnitStatus::Booking);
});

it('lets the store cancel an unpaid order', function (string $state) {
    [$order, $product] = orderHoldingUnit();

    $this->actingAs(User::factory()->{$state}()->create())
        ->patch(route('cashier.orders.cancel', $order));

    expect($order->refresh()->cancelled_by)->toBe(OrderCanceller::Staff)
        ->and($product->refresh()->status)->toBe(UnitStatus::Available);
})->with(['cashier', 'owner']);

it('does not let a buyer use the cashier’s actions', function () {
    [$order] = orderHoldingUnit();
    $this->actingAs($order->user);

    $this->patch(route('cashier.orders.cancel', $order))->assertForbidden();
    $this->get(route('cashier.dashboard'))->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment);
});

it('shows the cashier who is waiting to pay', function () {
    [$order] = orderHoldingUnit();
    $cancelled = Order::factory()->create();
    $cancelled->cancel(OrderCanceller::Buyer);

    $this->actingAs(User::factory()->cashier()->create())->get(route('cashier.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('pending', 1)
            ->where('pending.0.code', $order->code)
            ->where('pending.0.buyer.phone', $order->user->phone)
            ->missing('pending.0.buyer.password')
            ->has('history', 1)
        );
});

it('cancels an overdue order as soon as anyone visits the store', function () {
    [$order, $product] = orderHoldingUnit();

    $this->travelTo($order->payment_due_at);
    $this->get(route('products.index'));

    expect($order->refresh()->cancelled_by)->toBe(OrderCanceller::System)
        ->and($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('keeps an order until its deadline', function () {
    [$order, $product] = orderHoldingUnit();

    $this->travelTo($order->payment_due_at->subMinute());
    $this->get(route('products.index'));

    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($product->refresh()->status)->toBe(UnitStatus::Booking);
});

it('does not let the owner sell or remove a unit that an order holds', function (Closure $attempt) {
    [$order, $product] = orderHoldingUnit();
    $this->actingAs(User::factory()->owner()->create());

    $attempt->call($this, $product)
        ->assertSessionHas('status', fn (string $message) => str_contains($message, $order->code));

    expect($product->refresh()->status)->toBe(UnitStatus::Booking);
})->with([
    'mark sold' => [fn (Product $product) => $this->patch(route('admin.products.status', $product->id), ['status' => 'SOLD'])],
    'release' => [fn (Product $product) => $this->patch(route('admin.products.status', $product->id), ['status' => 'AVAILABLE'])],
    'archive' => [fn (Product $product) => $this->patch(route('admin.products.archive', $product->id))],
    'delete' => [fn (Product $product) => $this->delete(route('admin.products.destroy', $product->id), ['confirmation' => 'hapus'])],
]);

it('does not let the edit form change the status of a unit an order holds', function () {
    [$order, $product] = orderHoldingUnit();

    $this->actingAs(User::factory()->owner()->create())
        ->post(route('admin.products.update', $product->id), ['status' => 'AVAILABLE'])
        ->assertInvalid(['status' => $order->code]);

    expect($product->refresh()->status)->toBe(UnitStatus::Booking);
});

it('keeps what was ordered after the unit is changed and then deleted', function () {
    [$order, $product] = orderHoldingUnit();
    $order->cancel(OrderCanceller::Staff);

    $product->update(['price' => 9_000_000]);
    $this->actingAs(User::factory()->owner()->create())
        ->delete(route('admin.products.destroy', $product->id), ['confirmation' => 'hapus']);

    expect(Product::count())->toBe(0)
        ->and($order->items()->sole()->price)->toBe(3_000_000)
        ->and($order->items()->sole()->product_id)->toBeNull();
});
