<?php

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

it('emails a reset link to an admin', function () {
    $admin = User::factory()->owner()->create(['email' => 'owner@palugada.test']);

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

it('lets an admin set a new password with a valid token', function () {
    $admin = User::factory()->owner()->create(['email' => 'owner@palugada.test']);
    $token = Password::broker()->createToken($admin);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'owner@palugada.test',
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertRedirect(route('login'))->assertSessionHas('status');

    expect(Hash::check('password-baru-123', $admin->refresh()->password))->toBeTrue();

    $this->post(route('login.store'), [
        'email' => 'owner@palugada.test',
        'password' => 'password-baru-123',
    ])->assertRedirect(route('admin.dashboard'));
});

it('rejects a wrong reset token and keeps the old password', function () {
    $admin = User::factory()->owner()->create(['email' => 'owner@palugada.test']);
    Password::broker()->createToken($admin);

    $this->post(route('password.update'), [
        'token' => 'token-palsu',
        'email' => 'owner@palugada.test',
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue();
});

it('rejects a reset whose passwords do not match', function () {
    $admin = User::factory()->owner()->create(['email' => 'owner@palugada.test']);
    $token = Password::broker()->createToken($admin);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'owner@palugada.test',
        'password' => 'password-baru-123',
        'password_confirmation' => 'salah-ketik',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue();
});
