<?php

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('tells which booked units belong to a web order', function () {
    $byHand = Product::factory()->booking()->create(['updated_at' => now()->subDay()]);
    $item = OrderItem::factory()->create();

    $this->actingAs(User::factory()->owner()->create())->get(route('admin.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('bookedUnits', 2)
            ->where('bookedUnits.0.id', $byHand->id)
            ->where('bookedUnits.0.order_code', null)
            ->where('bookedUnits.1.order_code', $item->order->code)
        );
});
