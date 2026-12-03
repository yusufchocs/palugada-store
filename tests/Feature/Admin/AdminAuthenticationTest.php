<?php

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;

it('serves the sign in page at /login and forwards the old address', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/login'));

    $this->get('/adminlogin')->assertRedirect('/login');
});

it('signs an admin in and opens the dashboard', function () {
    $admin = User::factory()->owner()->create([
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

it('returns the admin to the page they asked for after signing in', function () {
    User::factory()->owner()->create([
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    $this->get(route('admin.products.index'))->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ])->assertRedirect(route('admin.products.index'));
});

it('rejects a wrong admin password', function () {
    User::factory()->owner()->create([
        'email' => 'owner@palugada.test',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not accept the admin username in place of the email', function () {
    User::factory()->owner()->create([
        'username' => 'palugada.admin',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'palugada.admin',
        'password' => 'secret-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rate limits an admin email after five failed attempts', function () {
    User::factory()->owner()->create([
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

    $this->assertGuest();
});

it('redirects guests from the dashboard to the login page', function () {
    $this->get('/admin/dashboard')->assertRedirect(route('login'));
});

it('sends a signed in admin away from the sign in page', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('login'))
        ->assertRedirect(route('admin.dashboard'));
});

it('shows the dashboard summary to a signed in admin', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/dashboard')
            ->has('stats.available_units')
            ->has('stats.booked_units')
            ->has('stats.sold_units')
            ->has('bookedUnits')
            ->where('auth.user.role', 'OWNER')
            ->missing('auth.user.password')
        );
});

it('logs an admin out', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->post('/logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('stores session ids with a user_id column', function () {
    expect(Schema::hasColumn('sessions', 'user_id'))->toBeTrue();
});

it('does not expose an admin registration route', function () {
    $this->get('/admin/register')->assertNotFound();
});
