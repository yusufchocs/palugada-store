<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * The signed in buyer's own page.
     */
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
