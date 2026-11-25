<?php

use App\Models\Admin;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;

it('serves the sign in page at /adminlogin only', function () {
    $this->get('/adminlogin')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/login'));

    $this->get('/login')->assertNotFound();
    $this->get('/register')->assertNotFound();
});

it('signs an admin in and opens the dashboard', function () {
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

it('returns the admin to the page they asked for after signing in', function () {
    Admin::factory()->create([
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

it('sends a signed in admin away from the sign in page', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get(route('login'))
        ->assertRedirect(route('admin.dashboard'));
});

it('shows the dashboard summary to a signed in admin', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/dashboard')
            ->has('stats.available_units')
            ->has('stats.booked_units')
            ->has('stats.sold_units')
            ->has('bookedUnits')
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
