<?php

namespace App\Support;

use App\Models\Admin;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\Password;

class PasswordBrokerResolver
{
    /**
     * Pick the password broker that owns an email address. Administrators and
     * customers share one reset flow, and their emails never overlap.
     */
    public static function forEmail(string $email): PasswordBroker
    {
        $isAdmin = Admin::query()->where('email', $email)->exists();

        return Password::broker($isAdmin ? 'admins' : 'users');
    }
}
