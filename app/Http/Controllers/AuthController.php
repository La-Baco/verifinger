<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            $user = Auth::user();

            AuditLog::record(
                action: 'Login',
                description: "Pengguna {$user->name} ({$user->role}) berhasil login ke sistem.",
                targetType: 'User',
                targetId: $user->id,
                user: $user
            );

            return $this->redirectBasedOnRole($user);
        }

        throw ValidationException::withMessages([
            'email' => __('Kredensial yang diberikan tidak cocok dengan data kami.'),
        ]);
    }

    /**
     * Redirect authenticated user based on their role.
     */
    protected function redirectBasedOnRole($user)
    {
        if ($user && $user->isOperator()) {
            return redirect()->route('fingerprint.attendance');
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditLog::record(
                action: 'Logout',
                description: "Pengguna {$user->name} ({$user->role}) keluar dari sistem.",
                targetType: 'User',
                targetId: $user->id,
                user: $user
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
