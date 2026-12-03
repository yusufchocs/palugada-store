<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::factory()->owner()->create(['email' => 'owner@palugada.test']);
    $this->oldHash = $this->admin->password;
});

it('sets a new admin password typed twice', function () {
    $this->artisan('admin:password', ['email' => 'owner@palugada.test'])
        ->expectsQuestion('Password baru (minimal 12 karakter, tidak terlihat saat diketik)', 'kata-sandi-panjang-baru')
        ->expectsQuestion('Ulangi password baru', 'kata-sandi-panjang-baru')
        ->assertSuccessful();

    expect(Hash::check('kata-sandi-panjang-baru', $this->admin->refresh()->password))->toBeTrue();
});

it('keeps the old password when the new one is unusable', function (string $password, string $again) {
    $this->artisan('admin:password', ['email' => 'owner@palugada.test'])
        ->expectsQuestion('Password baru (minimal 12 karakter, tidak terlihat saat diketik)', $password)
        ->expectsQuestion('Ulangi password baru', $again)
        ->assertFailed();

    expect($this->admin->refresh()->password)->toBe($this->oldHash);
})->with([
    'too short' => ['pendek', 'pendek'],
    'typed differently' => ['kata-sandi-panjang-baru', 'kata-sandi-panjang-lain'],
]);

it('refuses the default password', function () {
    config(['palugada.admin.password' => 'password-bawaan-proyek']);

    $this->artisan('admin:password', ['email' => 'owner@palugada.test'])
        ->expectsQuestion('Password baru (minimal 12 karakter, tidak terlihat saat diketik)', 'password-bawaan-proyek')
        ->expectsQuestion('Ulangi password baru', 'password-bawaan-proyek')
        ->assertFailed();

    expect($this->admin->refresh()->password)->toBe($this->oldHash);
});

it('fails for an email without an admin account', function () {
    $this->artisan('admin:password', ['email' => 'tidak-ada@palugada.test'])->assertFailed();
});

it('does not set the password of an account that is not the owner', function () {
    $cashier = User::factory()->cashier()->create(['email' => 'kasir@palugada.test']);

    $this->artisan('admin:password', ['email' => 'kasir@palugada.test'])->assertFailed();

    expect($cashier->refresh()->password)->toBe($this->oldHash);
});
