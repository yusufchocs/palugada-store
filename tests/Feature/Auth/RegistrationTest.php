<?php

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->form = [
        'name' => 'Budi Pembeli',
        'email' => 'budi@example.com',
        'phone' => '081234567890',
        'password' => 'sandi-pembeli-123',
        'password_confirmation' => 'sandi-pembeli-123',
    ];
});

it('shows the sign up page to guests', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/register'));
});

it('registers a buyer, signs them in and opens their account', function () {
    $this->post(route('register.store'), $this->form)
        ->assertRedirect(route('account'));

    $user = User::sole();

    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe(UserRole::Buyer)
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('sandi-pembeli-123', $user->password))->toBeTrue();
});

it('ignores a role sent along with the sign up form', function (string $role) {
    $this->post(route('register.store'), [...$this->form, 'role' => $role, 'username' => 'palugada.admin']);

    expect(User::sole()->role)->toBe(UserRole::Buyer)
        ->and(User::sole()->username)->toBeNull();
})->with(['OWNER', 'CASHIER']);

it('stores the email in lower case and refuses it a second time', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $this->post(route('register.store'), [...$this->form, 'email' => '  BUDI@Example.com '])
        ->assertInvalid(['email' => 'Email ini sudah terdaftar.']);

    expect(User::count())->toBe(1);
});

it('requires every field', function () {
    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['name', 'email', 'phone', 'password']);

    $this->assertGuest();
});

it('rejects an unusable sign up value', function (array $change, string $field) {
    $this->post(route('register.store'), [...$this->form, ...$change])
        ->assertSessionHasErrors($field);

    expect(User::count())->toBe(0);
})->with([
    'phone with letters' => [['phone' => '0812-abc-999'], 'phone'],
    'phone too short' => [['phone' => '0812'], 'phone'],
    'short password' => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'password'],
    'passwords differ' => [['password_confirmation' => 'lain-sendiri-123'], 'password'],
]);

it('limits how often the sign up form can be sent', function () {
    foreach (range(1, 6) as $attempt) {
        $this->post(route('register.store'), []);
    }

    $this->post(route('register.store'), $this->form)->assertTooManyRequests();

    expect(User::count())->toBe(0);
});

it('brings a new buyer back to the unit they wanted to buy', function () {
    $product = Product::factory()->create();

    $this->from(route('products.show', $product))
        ->post(route('cart.store', $product->id))
        ->assertRedirect(route('login'));

    $this->post(route('register.store'), $this->form)
        ->assertRedirect(route('products.show', $product));
});

it('does not send a new buyer to a page they may not open', function () {
    $this->get('/admin/dashboard');

    $this->post(route('register.store'), $this->form)->assertRedirect(route('account'));
});
