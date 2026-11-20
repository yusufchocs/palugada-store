<?php

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

const MIDTRANS_SNAP_ENDPOINT = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

beforeEach(function () {
    config([
        'services.midtrans.server_key' => 'SB-Mid-server-test',
        'services.midtrans.client_key' => 'SB-Mid-client-test',
        'services.midtrans.is_production' => false,
    ]);

    Http::preventStrayRequests();

    $this->user = User::factory()->create();
});

/**
 * A pending order holding its unit, the way checkout leaves it.
 */
function pendingOrder(array $attributes = []): Order
{
    return Order::factory()->create([
        'product_id' => Product::factory()->booking(),
        'amount' => 4_350_000,
        ...$attributes,
    ]);
}

/**
 * A notification body signed the way Midtrans signs it.
 */
function midtransNotification(Order $order, array $overrides = []): array
{
    $payload = [
        'order_id' => $order->order_code,
        'status_code' => '200',
        'gross_amount' => '4350000.00',
        'transaction_status' => 'settlement',
        'payment_type' => 'qris',
        'transaction_id' => 'trx-123',
        ...$overrides,
    ];

    $payload['signature_key'] ??= hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'SB-Mid-server-test');

    return $payload;
}

function midtransStatusEndpoint(Order $order): string
{
    return "https://api.sandbox.midtrans.com/v2/{$order->order_code}/status";
}

it('offers no online payment and calls nobody while Midtrans keys are missing', function () {
    config(['services.midtrans.server_key' => null, 'services.midtrans.client_key' => null]);

    $order = pendingOrder(['user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('payment.enabled', false)
            ->where('payment.snap_token', null)
            ->where('payment.client_key', null)
        );

    Http::assertNothingSent();
});

it('opens a Snap session for a pending order and hands the token to the page', function () {
    Http::fake([MIDTRANS_SNAP_ENDPOINT => Http::response(['token' => 'snap-token-abc'], 201)]);

    $order = pendingOrder(['user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('payment.enabled', true)
            ->where('payment.snap_token', 'snap-token-abc')
            ->where('payment.client_key', 'SB-Mid-client-test')
            ->missing('order.midtrans_snap_token')
        );

    expect($order->refresh()->midtrans_snap_token)->toBe('snap-token-abc');

    Http::assertSent(fn (Request $request) => $request->url() === MIDTRANS_SNAP_ENDPOINT
        && $request['transaction_details'] === ['order_id' => $order->order_code, 'gross_amount' => 4_350_000]
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:')));
});

it('reuses the Snap session it already opened', function () {
    $order = pendingOrder(['user_id' => $this->user->id, 'midtrans_snap_token' => 'snap-token-abc']);

    Http::fake([midtransStatusEndpoint($order) => Http::response(['status_code' => '404'], 404)]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('payment.snap_token', 'snap-token-abc'));

    Http::assertNotSent(fn (Request $request) => $request->url() === MIDTRANS_SNAP_ENDPOINT);
});

it('keeps the order pending when Midtrans refuses to open a session', function () {
    Http::fake([MIDTRANS_SNAP_ENDPOINT => Http::response(['error_messages' => ['Access denied']], 401)]);

    $order = pendingOrder(['user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('payment.enabled', true)
            ->where('payment.snap_token', null)
            ->where('order.status', OrderStatus::Pending->value)
        );
});

it('picks up a settled payment when the buyer returns to the order page', function () {
    $order = pendingOrder(['user_id' => $this->user->id, 'midtrans_snap_token' => 'snap-token-abc']);

    Http::fake([midtransStatusEndpoint($order) => Http::response(midtransNotification($order, ['payment_type' => 'bank_transfer']))]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('order.status', OrderStatus::Paid->value)
            ->where('order.whatsapp_url', fn (?string $url) => str_contains((string) $url, 'https://wa.me/'))
        );

    expect($order->refresh()->payment_method)->toBe('bank_transfer');
});

it('expires a lapsed hold when the buyer opens the order page', function () {
    config(['services.midtrans.server_key' => null, 'services.midtrans.client_key' => null]);

    $order = pendingOrder(['user_id' => $this->user->id, 'created_at' => now()->subMinutes(20)]);

    $this->actingAs($this->user)
        ->get(route('orders.show', $order))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('order.status', OrderStatus::Expired->value));

    expect($order->product->refresh()->status)->toBe(UnitStatus::Available);
});

it('marks an order paid from a signed settlement notification', function () {
    $order = pendingOrder();

    $this->postJson(route('payments.midtrans.notification'), midtransNotification($order))
        ->assertOk();

    $order->refresh();

    expect($order->payment_status)->toBe(OrderStatus::Paid)
        ->and($order->payment_method)->toBe('qris')
        ->and($order->midtrans_transaction_id)->toBe('trx-123')
        ->and($order->product->status)->toBe(UnitStatus::Booking);
});

it('rejects a notification with a forged signature', function () {
    $order = pendingOrder();

    $this->postJson(route('payments.midtrans.notification'), midtransNotification($order, ['signature_key' => 'palsu']))
        ->assertForbidden();

    expect($order->refresh()->payment_status)->toBe(OrderStatus::Pending);
});

it('rejects every notification while Midtrans keys are missing', function () {
    $order = pendingOrder();
    $notification = midtransNotification($order);

    config(['services.midtrans.server_key' => null, 'services.midtrans.client_key' => null]);

    $this->postJson(route('payments.midtrans.notification'), [
        ...$notification,
        'signature_key' => hash('sha512', $order->order_code.'200'.'4350000.00'),
    ])->assertForbidden();

    expect($order->refresh()->payment_status)->toBe(OrderStatus::Pending);
});

it('does not mark an order paid when the amount paid differs from the order', function () {
    $order = pendingOrder();

    $this->postJson(route('payments.midtrans.notification'), midtransNotification($order, ['gross_amount' => '1000.00']))
        ->assertOk();

    expect($order->refresh()->payment_status)->toBe(OrderStatus::Pending);
});

it('waits while a card payment is under fraud review', function () {
    $order = pendingOrder();

    $this->postJson(route('payments.midtrans.notification'), midtransNotification($order, [
        'transaction_status' => 'capture',
        'fraud_status' => 'challenge',
    ]))->assertOk();

    expect($order->refresh()->payment_status)->toBe(OrderStatus::Pending);
});

it('closes the order and frees the unit when a payment fails', function (string $midtransStatus, OrderStatus $expected) {
    $order = pendingOrder();

    $this->postJson(route('payments.midtrans.notification'), midtransNotification($order, [
        'transaction_status' => $midtransStatus,
        'status_code' => '202',
    ]))->assertOk();

    expect($order->refresh()->payment_status)->toBe($expected)
        ->and($order->product->status)->toBe(UnitStatus::Available);
})->with([
    'expire' => ['expire', OrderStatus::Expired],
    'cancel' => ['cancel', OrderStatus::Cancelled],
    'deny' => ['deny', OrderStatus::Failed],
]);

it('ignores a late failure report for an order that is already paid', function () {
    $order = Order::factory()->paid()->create([
        'product_id' => Product::factory()->booking(),
        'amount' => 4_350_000,
    ]);

    $this->postJson(route('payments.midtrans.notification'), midtransNotification($order, [
        'transaction_status' => 'expire',
        'status_code' => '202',
    ]))->assertOk();

    expect($order->refresh()->payment_status)->toBe(OrderStatus::Paid)
        ->and($order->product->status)->toBe(UnitStatus::Booking);
});

it('takes the unit back when payment lands after the hold lapsed and nobody else booked it', function () {
    $order = Order::factory()->expired()->create(['amount' => 4_350_000]);

    $this->postJson(route('payments.midtrans.notification'), midtransNotification($order))->assertOk();

    expect($order->refresh()->payment_status)->toBe(OrderStatus::Paid)
        ->and($order->product->status)->toBe(UnitStatus::Booking);
});

it('leaves a late payment unpaid but on record when the unit went to another buyer', function () {
    $product = Product::factory()->booking()->create();
    $lapsed = Order::factory()->expired()->create(['product_id' => $product->id, 'amount' => 4_350_000]);
    $current = Order::factory()->create(['product_id' => $product->id]);

    $this->postJson(route('payments.midtrans.notification'), midtransNotification($lapsed))->assertOk();

    expect($lapsed->refresh()->payment_status)->toBe(OrderStatus::Expired)
        ->and($lapsed->midtrans_transaction_id)->toBe('trx-123')
        ->and($current->refresh()->payment_status)->toBe(OrderStatus::Pending);
});

it('acknowledges a notification for an order it does not know', function () {
    $this->postJson(route('payments.midtrans.notification'), [
        'order_id' => 'ORD-TIDAKADA',
        'status_code' => '200',
        'gross_amount' => '4350000.00',
        'transaction_status' => 'settlement',
        'signature_key' => hash('sha512', 'ORD-TIDAKADA'.'200'.'4350000.00'.'SB-Mid-server-test'),
    ])->assertOk();

    expect(Order::count())->toBe(0);
});
