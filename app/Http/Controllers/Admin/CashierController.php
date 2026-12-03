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
 * The owner's control over cashier accounts. Accounts are switched off rather
 * than deleted, so what a cashier confirmed stays traceable.
 */
class CashierController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/cashiers/index', [
            'cashiers' => User::query()
                ->where('role', UserRole::Cashier)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone', 'is_active']),
        ]);
    }

    public function store(StoreCashierRequest $request): RedirectResponse
    {
        $cashier = new User($request->safe()->only(['name', 'email', 'phone', 'password']));
        $cashier->role = UserRole::Cashier;
        $cashier->save();

        return back()->with('status', "Akun kasir {$cashier->name} dibuat.");
    }

    public function toggleActive(User $cashier): RedirectResponse
    {
        $this->ensureCashier($cashier);

        // A new remember token ends "remember me" sign-ins made before.
        $cashier->forceFill([
            'is_active' => ! $cashier->is_active,
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('status', $cashier->is_active
            ? "Akun kasir {$cashier->name} diaktifkan."
            : "Akun kasir {$cashier->name} dinonaktifkan.");
    }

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
     * These actions never reach a buyer or the owner.
     */
    private function ensureCashier(User $user): void
    {
        abort_unless($user->hasRole(UserRole::Cashier), 404);
    }
}
