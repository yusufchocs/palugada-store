<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;

it('sends the old admin login address to the shared login page', function () {
    $this->get('/admin/login')->assertRedirect('/login');
});

it('signs an admin in through the shared login page and opens the dashboard', function () {
    $admin = Admin::factory()->create([
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin, 'admin');
});

it('does not open a customer session when an admin logs in', function () {
    Admin::factory()->create([
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    $this->assertAuthenticated('admin');
    $this->assertGuest('web');
});

it('ignores a storefront page saved before the admin signed in', function () {
    Admin::factory()->create([
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    $this->get(route('checkout.show'))->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ])->assertRedirect(route('admin.dashboard'));
});

it('rejects a wrong admin password', function () {
    Admin::factory()->create([
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('admin');
});

it('does not accept the admin username in place of the email', function () {
    Admin::factory()->create([
        'username' => 'palugada.admin',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'palugada.admin',
        'password' => 'secret-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('admin');
});

it('rate limits an admin email after five failed attempts', function () {
    Admin::factory()->create([
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    Event::fake([Lockout::class]);

    $credentials = [
        'email' => 'owner@palugada.test',
        'password' => 'wrong-password',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
    }

    Event::assertNotDispatched(Lockout::class);

    $this->post(route('login.store'), $credentials)
        ->assertInvalid(['email' => 'Terlalu banyak percobaan masuk']);

    Event::assertDispatched(Lockout::class);

    // Even the correct password stays locked out while the throttle holds.
    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('admin');
});

it('redirects guests from the dashboard to the login page', function () {
    $this->get('/admin/dashboard')->assertRedirect(route('login'));
});

it('keeps a signed in customer out of the admin dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/dashboard')
        ->assertRedirect(route('login'));
});

it('keeps the login page open for customers while an admin is signed in', function () {
    $admin = Admin::factory()->create();
    $customer = User::factory()->create(['email' => 'budi@example.com']);

    $this->actingAs($admin, 'admin')
        ->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/login'));

    $this->actingAs($admin, 'admin')
        ->post(route('login.store'), ['email' => 'budi@example.com', 'password' => 'password'])
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($customer, 'web');
});

it('shows the dashboard summary to a signed in admin', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/dashboard')
            ->has('stats.available_units')
            ->has('stats.booked_units')
            ->has('stats.awaiting_fulfillment')
            ->where('auth.admin.email', fn (string $email) => $email !== '')
            ->missing('auth.admin.password')
        );
});

it('logs an admin out', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->post('/admin/logout')
        ->assertRedirect(route('login'));

    $this->assertGuest('admin');
});

it('stores session ids with a user_id column', function () {
    expect(Schema::hasColumn('sessions', 'user_id'))->toBeTrue();
});

it('does not expose an admin registration route', function () {
    $this->get('/admin/register')->assertNotFound();
});

it('refuses a customer registration that reuses an admin email', function () {
    Admin::factory()->create(['email' => 'owner@palugada.test']);

    $this->post(route('register.store'), [
        'name' => 'Bukan Admin',
        'email' => 'owner@palugada.test',
        'password' => 'kata-sandi-rahasia',
        'password_confirmation' => 'kata-sandi-rahasia',
    ])->assertSessionHasErrors('email');

    expect(User::count())->toBe(0);
});
