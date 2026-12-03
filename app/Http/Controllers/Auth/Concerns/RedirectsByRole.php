<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

trait RedirectsByRole
{
    /**
     * The page asked for before signing in or up, unless the role may not open
     * it; otherwise the role's own page.
     */
    private function destination(Request $request, User $user): string
    {
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $user->role->mayOpen((string) parse_url($intended, PHP_URL_PATH))) {
            return $intended;
        }

        return route($user->role->homeRoute());
    }
}
