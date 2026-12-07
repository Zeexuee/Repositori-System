<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MaintenanceManager;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            /** @var User $user */
            $user = Auth::user();

            // When maintenance mode is active, only users with 'master' role are allowed
            if (MaintenanceManager::isEnabled() && ! $user->hasRole(Roles::MASTER)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Sistem sedang dalam mode pemeliharaan (maintenance). Saat ini akses hanya dibuka untuk akun Direksi (Master).',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            $request->session()->flash('first_login_beta_v2', true);

            if ($user->hasRole(Roles::BIRO) && ! $user->hasAnyRole(Roles::internal())) {
                return redirect()->route('decrees.index');
            }

            return redirect()->intended(route('incoming-mails.index'));
        }

        return back()->withErrors([
            'email' => 'Kredensial yang Anda masukkan tidak cocok dengan data kami.',
        ])->onlyInput('email');
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
