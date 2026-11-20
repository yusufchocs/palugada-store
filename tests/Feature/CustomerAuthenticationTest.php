<?php

use App\Models\Admin;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

it('shows the login and register screens to guests', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/login'));

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/register'));
});

it('registers a customer and signs them in', function () {
    Event::fake([Registered::class]);

    $this->post(route('register.store'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'kata-sandi-rahasia',
        'password_confirmation' => 'kata-sandi-rahasia',
    ])->assertRedirect(route('home'));

    $user = User::sole();

    expect($user->name)->toBe('Budi Santoso')
        ->and($user->email)->toBe('budi@example.com')
        ->and(Hash::check('kata-sandi-rahasia', $user->password))->toBeTrue()
        ->and($user->password)->not->toBe('kata-sandi-rahasia');

    Event::assertDispatched(Registered::class);
    $this->assertAuthenticatedAs($user, 'web');
});

it('rejects a registration whose passwords do not match', function () {
    $this->post(route('register.store'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'kata-sandi-rahasia',
        'password_confirmation' => 'salah-ketik',
    ])->assertSessionHasErrors('password');

    expect(User::count())->toBe(0);
    $this->assertGuest('web');
});

it('rejects a duplicate email', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'kata-sandi-rahasia',
        'password_confirmation' => 'kata-sandi-rahasia',
    ])->assertSessionHasErrors('email');

    expect(User::count())->toBe(1);
});

it('authenticates a registered customer', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);

    $this->post(route('login.store'), [
        'email' => 'budi@example.com',
        'password' => 'password',
    ])->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user, 'web');
});

it('does not open an admin session when a customer logs in', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $this->post(route('login.store'), [
        'email' => 'budi@example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticated('web');
    $this->assertGuest('admin');
});

it('rejects a wrong password', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $this->post(route('login.store'), [
        'email' => 'budi@example.com',
        'password' => 'salah-password',
    ])->assertInvalid(['email' => 'Email atau password salah.']);

    $this->assertGuest('web');
});

it('rate limits the customer login after five failed attempts', function () {
    Event::fake([Lockout::class]);

    User::factory()->create(['email' => 'budi@example.com']);

    $credentials = ['email' => 'budi@example.com', 'password' => 'salah-password'];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
    }

    Event::assertNotDispatched(Lockout::class);

    $this->post(route('login.store'), $credentials)
        ->assertInvalid(['email' => 'Terlalu banyak percobaan masuk']);

    Event::assertDispatched(Lockout::class);

    $this->post(route('login.store'), [
        'email' => 'budi@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('web');
});

it('keeps a signed in customer away from the auth screens', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(route('home'));

    $this->actingAs(User::factory()->create())
        ->get(route('register'))
        ->assertRedirect(route('home'));
});

it('logs a customer out', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest('web');
});

it('does not let an admin session act as a customer', function () {
    // Authenticating the admin guard also makes it the request's default guard,
    // so customer routes must name the "web" guard or an admin would pass them.
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->actingAs($admin, 'admin')
        ->get(route('checkout.show'))
        ->assertRedirect(route('login'));

    $this->assertAuthenticated('admin');
});

it('sends a guest to login and back to the unit they wanted', function () {
    $product = Product::factory()->create();

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user', null));

    $this->actingAs(User::factory()->create())
        ->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('auth.user.name'));
});
