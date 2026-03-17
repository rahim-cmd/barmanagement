<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class BarAdminResetPasswordController extends Controller
{
    public function create(Request $request, string $token)
    {
        return view('auth.bar-admin-reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $barAdminExists = User::where('email', $validated['email'])
            ->where('role', 'bar_admin')
            ->exists();

        if (!$barAdminExists) {
            return back()->withErrors([
                'email' => 'No bar admin account found with this email address.',
            ]);
        }

        $status = Password::broker()->reset(
            $validated,
            function (User $user, string $password) {
                if ($user->role !== 'bar_admin') {
                    return;
                }

                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                    'updated_by' => $user->id,
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => [__($status)]]);
        }

        return redirect()->route('login')->with('success', 'Password reset successfully. You can login now.');
    }
}
