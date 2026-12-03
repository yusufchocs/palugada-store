<?php

use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/** A user of the named role, as built by the factory. */
function userAs(string $role): User
{
    $factory = User::factory();

    return match ($role) {
        'owner' => $factory->owner()->create(),
        'cashier' => $factory->cashier()->create(),
        default => $factory->create(),
    };
}

it('opens each page to the right roles only', function (string $role, string $path, int $status) {
    $this->actingAs(userAs($role))->get($path)->assertStatus($status);
})->with([
    ['buyer', '/akun', 200],
    ['buyer', '/kasir', 403],
    ['buyer', '/admin/dashboard', 403],
    ['buyer', '/admin/products', 403],
    ['buyer', '/admin/cashiers', 403],
    ['buyer', '/admin/reports', 403],
    ['cashier', '/akun', 403],
    ['cashier', '/kasir', 200],
    ['cashier', '/admin/dashboard', 403],
    ['cashier', '/admin/products', 403],
    ['cashier', '/admin/cashiers', 403],
    ['cashier', '/admin/reports', 403],
    ['owner', '/akun', 403],
    ['owner', '/kasir', 200],
    ['owner', '/admin/dashboard', 200],
    ['owner', '/admin/products', 200],
    ['owner', '/admin/cashiers', 200],
    ['owner', '/admin/reports', 200],
]);

it('guards every admin route for the owner', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route): bool => str_starts_with((string) $route->getName(), 'admin.'));

    expect($routes)->not->toBeEmpty();

    $routes->each(fn (RoutingRoute $route) => expect($route->gatherMiddleware())
        ->toContain('auth', 'role:OWNER'));
});

it('sends guests to the sign in page', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with(['/akun', '/kasir', '/admin/dashboard']);

it('lands each role on its own page after signing in', function (string $role, string $home) {
    $user = userAs($role);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($home));

    $this->assertAuthenticatedAs($user);
})->with([
    ['buyer', 'account'],
    ['cashier', 'cashier.dashboard'],
    ['owner', 'admin.dashboard'],
]);

it('does not return an account to a page its role may not open', function (string $role, string $asked, string $home) {
    $user = userAs($role);

    $this->get($asked)->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($home));
})->with([
    ['buyer', '/admin/dashboard', 'account'],
    ['cashier', '/admin/products', 'cashier.dashboard'],
    ['owner', '/akun', 'admin.dashboard'],
]);

it('sends a signed in account away from the sign in and sign up pages', function (string $role, string $home) {
    $this->actingAs(userAs($role));

    $this->get(route('login'))->assertRedirect(route($home));
    $this->get(route('register'))->assertRedirect(route($home));
})->with([
    ['buyer', 'account'],
    ['cashier', 'cashier.dashboard'],
    ['owner', 'admin.dashboard'],
]);

it('refuses a switched off account with the same answer as a wrong password', function () {
    $user = User::factory()->cashier()->inactive()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertInvalid(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('signs out an account that is switched off while signed in', function () {
    $this->actingAs(User::factory()->cashier()->inactive()->create())
        ->get('/kasir')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();
});

it('shares only what the pages show about the signed in account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('home'))
        ->assertInertia(fn ($page) => $page->where('auth.user', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'BUYER',
        ]));
});
