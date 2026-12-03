<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HALAMAN "AKUN SAYA" (khusus pembeli)
 *
 * URL: GET /akun
 *
 * Halaman tujuan pembeli setelah login. Berisi nomor WhatsApp dan daftar
 * semua pesanannya, terbaru di atas.
 */
class AccountController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('account/index', [
            'phone' => $user->phone,
            'orders' => $user->orders()->with('items')->latest()->latest('id')->get()
                ->map(fn (Order $order): array => $order->summary()),
        ]);
    }
}
