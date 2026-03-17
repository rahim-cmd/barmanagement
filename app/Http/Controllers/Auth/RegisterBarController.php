<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Bar;
use App\Models\Notification;
use App\Services\BarService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisterBarController extends Controller
{
    public function __construct(protected BarService $barService)
    {
    }

    public function create(): View
    {
        return view('auth.register-bar');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'bar_name' => ['required', 'string', 'max:255', 'unique:bars,name'],
            'bar_email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:bars,email'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
        ]);

        // Create bar
        $bar = $this->barService->createBar([
            'name' => $request->bar_name,
            'email' => $request->bar_email,
            'phone' => $request->phone,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'country' => $request->country,
        ]);

        $bar->update([
            'status' => 'inactive',
            'is_locked' => true,
            'lock_reason' => 'Awaiting superadmin approval',
        ]);

        // Create bar admin user
        $user = User::create([
            'name' => $request->owner_name,
            'email' => $request->owner_email,
            'password' => Hash::make($request->password),
            'bar_id' => $bar->id,
            'role' => 'bar_admin',
            'is_active' => false,
        ]);

        $bar->update([
            'owner_id' => $user->id,
        ]);

        $superAdmins = User::where('role', 'super_admin')->get();
        foreach ($superAdmins as $superAdmin) {
            Notification::create([
                'bar_id' => $bar->id,
                'user_id' => $superAdmin->id,
                'type' => 'bar_registration_pending_approval',
                'title' => 'New Bar Registration Pending Approval',
                'message' => "{$bar->name} has registered and is waiting for superadmin approval.",
                'action_url' => route('admin.bars.show', $bar),
                'related_id' => $bar->id,
            ]);
        }

        event(new Registered($user));

        return redirect()->route('login')
            ->with('success', 'Bar registered successfully. Your account is pending superadmin approval. You can login after approval.');
    }
}
