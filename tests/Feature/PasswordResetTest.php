<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia;

it('shows the forgot password screen to guests', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/forgot-password'));
});

it('emails a reset link to a registered customer', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);

    Notification::fake();

    $this->post(route('password.email'), ['email' => 'budi@example.com'])
        ->assertRedirect()
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);
});

it('emails a reset link to an admin', function () {
    $admin = Admin::factory()->create(['email' => 'owner@palugada.test']);

    Notification::fake();

    $this->post(route('password.email'), ['email' => 'owner@palugada.test'])
        ->assertSessionHas('status');

    Notification::assertSentTo($admin, ResetPassword::class);
});

it('answers an unknown email the same way without sending anything', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'tidak-ada@example.com'])
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    Notification::assertNothingSent();
});

it('requires a valid email to request a reset link', function () {
    $this->post(route('password.email'), ['email' => 'bukan-email'])
        ->assertSessionHasErrors('email');
});

it('shows the reset screen with the token and email from the link', function () {
    $this->get(route('password.reset', ['token' => 'abc123', 'email' => 'budi@example.com']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('auth/reset-password')
            ->where('token', 'abc123')
            ->where('email', 'budi@example.com')
        );
});

it('lets a customer set a new password with a valid token', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);
    $token = Password::broker('users')->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'budi@example.com',
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertRedirect(route('login'))->assertSessionHas('status');

    expect(Hash::check('password-baru-123', $user->refresh()->password))->toBeTrue();

    $this->post(route('login.store'), [
        'email' => 'budi@example.com',
        'password' => 'password-baru-123',
    ])->assertRedirect(route('home'));
});

it('lets an admin set a new password with a valid token', function () {
    $admin = Admin::factory()->create(['email' => 'owner@palugada.test']);
    $token = Password::broker('admins')->createToken($admin);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'owner@palugada.test',
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertRedirect(route('login'));

    expect(Hash::check('password-baru-123', $admin->refresh()->password))->toBeTrue();
});

it('rejects a wrong reset token and keeps the old password', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);
    Password::broker('users')->createToken($user);

    $this->post(route('password.update'), [
        'token' => 'token-palsu',
        'email' => 'budi@example.com',
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

it('does not let a customer token reset an admin password', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);
    $admin = Admin::factory()->create(['email' => 'owner@palugada.test']);
    $token = Password::broker('users')->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'owner@palugada.test',
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue();
});

it('rejects a reset whose passwords do not match', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);
    $token = Password::broker('users')->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'budi@example.com',
        'password' => 'password-baru-123',
        'password_confirmation' => 'salah-ketik',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});
