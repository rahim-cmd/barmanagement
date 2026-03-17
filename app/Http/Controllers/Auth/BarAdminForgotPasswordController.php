<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class BarAdminForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.bar-admin-forgot-password');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $barAdminExists = User::where('email', $validated['email'])
            ->where('role', 'bar_admin')
            ->exists();

        if (!$barAdminExists) {
            return back()->withErrors([
                'email' => 'No bar admin account found with this email address.',
            ]);
        }

        $status = Password::broker()->sendResetLink([
            'email' => $validated['email'],
        ]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
