<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'store' => config('palugada.store'),
            'auth' => [
                // Only what the pages show.
                'user' => $request->user()?->only(['id', 'name', 'email', 'role']),
            ],
            // Only buyers have a cart.
            'cartCount' => fn (): int => $request->user()?->role === UserRole::Buyer
                ? $request->user()->cart()->count()
                : 0,
            'flash' => [
                'status' => $request->session()->get('status'),
            ],
        ];
    }
}
