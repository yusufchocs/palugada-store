<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\RedirectsByRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    use RedirectsByRole;

    /**
     * Show the buyer sign-up page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    /**
     * Create a buyer account and sign it in.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'phone', 'password']));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->to($this->destination($request, $user));
    }
}
