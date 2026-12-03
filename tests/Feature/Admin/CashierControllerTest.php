<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
    $this->form = [
        'name' => 'Sari Kasir',
        'email' => 'sari@example.com',
        'phone' => '081298765432',
        'password' => 'sandi-kasir-123',
        'password_confirmation' => 'sandi-kasir-123',
    ];
});

it('lists cashiers only', function () {
    $cashier = User::factory()->cashier()->create();
    User::factory()->create();

    $this->actingAs($this->owner)->get(route('admin.cashiers.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/cashiers/index')
            ->has('cashiers', 1)
            ->where('cashiers.0.id', $cashier->id)
            ->missing('cashiers.0.password')
        );
});

it('creates a cashier whatever role the form claims', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.cashiers.store'), [...$this->form, 'role' => 'OWNER'])
        ->assertSessionHasNoErrors();

    $cashier = User::query()->where('email', 'sari@example.com')->sole();

    expect($cashier->role)->toBe(UserRole::Cashier)
        ->and(Hash::check('sandi-kasir-123', $cashier->password))->toBeTrue();
    $this->assertAuthenticatedAs($this->owner);
});

it('does not let a cashier create another cashier', function () {
    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('admin.cashiers.store'), $this->form)
        ->assertForbidden();

    expect(User::query()->where('email', 'sari@example.com')->exists())->toBeFalse();
});

it('switches a cashier off and on again', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($this->owner)->patch(route('admin.cashiers.active', $cashier));
    expect($cashier->refresh()->is_active)->toBeFalse();

    $this->actingAs($this->owner)->patch(route('admin.cashiers.active', $cashier));
    expect($cashier->refresh()->is_active)->toBeTrue();
});

it('sets a new cashier password and forgets remembered sign ins', function () {
    $cashier = User::factory()->cashier()->create(['remember_token' => 'token-lama']);

    $this->actingAs($this->owner)
        ->patch(route('admin.cashiers.password', $cashier), [
            'password' => 'sandi-kasir-baru-1',
            'password_confirmation' => 'sandi-kasir-baru-1',
        ])->assertSessionHasNoErrors();

    $cashier->refresh();

    expect(Hash::check('sandi-kasir-baru-1', $cashier->password))->toBeTrue()
        ->and($cashier->remember_token)->not->toBe('token-lama');
});

it('keeps each password form errors apart', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($this->owner)
        ->patch(route('admin.cashiers.password', $cashier), ['password' => 'pendek'])
        ->assertSessionHasErrorsIn("password-{$cashier->id}", ['password']);
});

it('never changes an account that is not a cashier', function (string $action) {
    $targets = [$this->owner, User::factory()->create()];

    foreach ($targets as $target) {
        $before = $target->only(['password', 'is_active']);

        $this->actingAs($this->owner)
            ->patch(route("admin.cashiers.{$action}", $target), [
                'password' => 'sandi-disusupkan-1',
                'password_confirmation' => 'sandi-disusupkan-1',
            ])->assertNotFound();

        expect($target->refresh()->only(['password', 'is_active']))->toBe($before);
    }
})->with(['active', 'password']);
