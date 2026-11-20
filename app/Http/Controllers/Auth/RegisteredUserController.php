<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the customer registration screen.
     */
    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    /**
     * Register a customer and sign them straight in.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        Event::dispatch(new Registered($user));

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
