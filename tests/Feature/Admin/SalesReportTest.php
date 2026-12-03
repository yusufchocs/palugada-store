<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

/**
 * A sale of one unit, paid at a moment written in the store's own time.
 *
 * @param  array<string, mixed>  $attributes
 */
function sale(string $paidAtLocal, int $price = 3_000_000, array $attributes = []): Order
{
    $order = Order::factory()->create([
        'status' => OrderStatus::Paid,
        'total' => $price,
        'payment_method' => PaymentMethod::Qris,
        'paid_at' => CarbonImmutable::parse($paidAtLocal, 'Asia/Makassar')->utc(),
        ...$attributes,
    ]);
    OrderItem::factory()->for($order)->create(['price' => $price, 'product_id' => null]);

    return $order;
}

/** Open the report for a period as the owner. */
function openReport(string $from, string $to)
{
    return test()->actingAs(User::factory()->owner()->create())
        ->get(route('admin.reports.index', ['from' => $from, 'to' => $to]));
}

it('counts only orders whose payment was accepted', function () {
    sale('2026-12-05 10:00', 3_000_000);
    sale('2026-12-06 10:00', 4_000_000, ['status' => OrderStatus::Completed]);
    Order::factory()->create();
    Order::factory()->inReview()->create();
    Order::factory()->create(['status' => OrderStatus::Cancelled]);

    openReport('2026-12-01', '2026-12-31')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/reports/index')
            ->where('report.totals', ['orders' => 2, 'units' => 2, 'revenue' => 7_000_000])
            ->has('report.sales', 2)
        );
});

it('places a sale on the day shown by the store’s clock', function () {
    // 00:30 on 1 December in Makassar is still 30 November in UTC.
    $first = sale('2026-12-01 00:30', 1_000_000);
    $last = sale('2026-12-31 23:59', 2_000_000);
    sale('2026-11-30 23:59', 4_000_000);
    sale('2027-01-01 00:00', 8_000_000);

    openReport('2026-12-01', '2026-12-31')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('report.totals.revenue', 3_000_000)
            ->where('report.sales.0.code', $last->code)
            ->where('report.sales.1.code', $first->code)
            ->where('report.by_day', [
                ['date' => '2026-12-31', 'orders' => 1, 'units' => 1, 'revenue' => 2_000_000],
                ['date' => '2026-12-01', 'orders' => 1, 'units' => 1, 'revenue' => 1_000_000],
            ])
        );
});

it('splits the takings by payment method, including one that was not used', function () {
    sale('2026-12-02 09:00', 3_000_000);
    sale('2026-12-02 15:00', 5_000_000);

    openReport('2026-12-01', '2026-12-31')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('report.by_method', [
                ['method' => 'QRIS', 'orders' => 2, 'units' => 2, 'revenue' => 8_000_000],
                ['method' => 'Transfer bank', 'orders' => 0, 'units' => 0, 'revenue' => 0],
            ])
        );
});

it('covers the current month of the store when no period is given', function () {
    // Still November in UTC, already December in the store.
    $this->travelTo(CarbonImmutable::parse('2026-12-01 02:00', 'Asia/Makassar'));

    $this->actingAs(User::factory()->owner()->create())->get(route('admin.reports.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters', ['from' => '2026-12-01', 'to' => '2026-12-01'])
            ->where('periods.2', ['label' => 'Bulan lalu', 'from' => '2026-11-01', 'to' => '2026-11-30'])
        );
});

it('refuses an unusable period', function (string $from, string $to, string $field) {
    openReport($from, $to)
        ->assertRedirect(route('admin.reports.index'))
        ->assertSessionHasErrors($field);
})->with([
    'not a date' => ['kemarin', '2026-12-31', 'from'],
    'a day that does not exist' => ['2026-02-30', '2026-12-31', 'from'],
    'ends before it starts' => ['2026-12-10', '2026-12-01', 'to'],
    'longer than a year' => ['2025-01-01', '2026-12-31', 'to'],
]);

it('allows a full leap year', function () {
    openReport('2028-01-01', '2028-12-31')->assertOk();
});

it('shows the buyer’s name only, not their contact details', function () {
    sale('2026-12-05 10:00');

    openReport('2026-12-01', '2026-12-31')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('report.sales.0.buyer', fn (string $name) => $name !== '')
            ->missing('report.sales.0.email')
            ->missing('report.sales.0.phone')
        );
});
