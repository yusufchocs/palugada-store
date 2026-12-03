<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCashierRequest;
use App\Http\Requests\Admin\UpdateCashierPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * KELOLA AKUN KASIR (khusus pemilik)
 *
 * URL (semua diawali /admin/cashiers):
 *  GET   /                → index          : daftar kasir
 *  POST  /                → store          : buat akun kasir
 *  PATCH /{id}/active     → toggleActive   : aktifkan / nonaktifkan
 *  PATCH /{id}/password   → updatePassword : ganti password kasir
 *
 * Akun kasir TIDAK pernah dihapus, hanya dinonaktifkan. Dengan begitu catatan
 * "pembayaran ini diterima oleh siapa" tetap bisa ditelusuri.
 */
class CashierController extends Controller
{
    /**
     * Daftar semua akun kasir, urut nama.
     */
    public function index(): Response
    {
        return Inertia::render('admin/cashiers/index', [
            'cashiers' => User::query()
                ->where('role', UserRole::Cashier)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone', 'is_active']),
        ]);
    }

    /**
     * Buat akun kasir baru.
     * Peran diisi langsung di kode (bukan dari formulir), supaya formulir
     * tidak bisa dipakai untuk membuat akun pemilik.
     */
    public function store(StoreCashierRequest $request): RedirectResponse
    {
        $cashier = new User($request->safe()->only(['name', 'email', 'phone', 'password']));
        $cashier->role = UserRole::Cashier;
        $cashier->save();

        return back()->with('status', "Akun kasir {$cashier->name} dibuat.");
    }

    /**
     * Aktifkan atau nonaktifkan akun kasir.
     * Kasir yang dinonaktifkan langsung keluar (lihat middleware SignOutInactiveAccounts).
     */
    public function toggleActive(User $cashier): RedirectResponse
    {
        $this->ensureCashier($cashier);

        // Token "ingat saya" diganti, jadi login "ingat saya" yang lama tidak berlaku lagi.
        $cashier->forceFill([
            'is_active' => ! $cashier->is_active,
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('status', $cashier->is_active
            ? "Akun kasir {$cashier->name} diaktifkan."
            : "Akun kasir {$cashier->name} dinonaktifkan.");
    }

    /**
     * Ganti password kasir (misalnya kasir lupa password).
     */
    public function updatePassword(UpdateCashierPasswordRequest $request, User $cashier): RedirectResponse
    {
        $this->ensureCashier($cashier);

        $cashier->forceFill([
            'password' => (string) $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('status', "Password kasir {$cashier->name} diganti.");
    }

    /**
     * Aksi di halaman ini hanya berlaku untuk akun kasir, bukan pembeli atau pemilik.
     */
    private function ensureCashier(User $user): void
    {
        abort_unless($user->hasRole(UserRole::Cashier), 404);
    }
}
