<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 900; // 15 menit

    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['username']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik.",
                ]);
        }

        $user = User::query()->where('username', $credentials['username'])->first();
        $authenticated = false;

        if ($user) {
            if (strlen($user->password) === 32 && ctype_xdigit($user->password)) {
                // Kompatibilitas mundur legacy MD5 dengan auto-upgrade ke hash modern
                if (hash_equals($user->password, md5($credentials['password']))) {
                    $authenticated = true;
                    $user->forceFill(['password' => Hash::make($credentials['password'])])->save();
                }
            } elseif (Hash::check($credentials['password'], $user->password)) {
                $authenticated = true;
                if (Hash::needsRehash($user->password)) {
                    $user->forceFill(['password' => Hash::make($credentials['password'])])->save();
                }
            }
        }

        if (! $authenticated || ! $user) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $remaining = RateLimiter::remaining($throttleKey, self::MAX_ATTEMPTS);

            $message = $remaining > 0
                ? "Username atau password salah. Sisa percobaan: {$remaining} kali."
                : 'Terlalu banyak percobaan login gagal. Akun/IP diblokir sementara selama 15 menit.';

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => $message]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditLog::record('login', 'auth', $user->id, "Login berhasil ({$user->roleLabel()})", $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            AuditLog::record('logout', 'auth', $user->id, 'Logout dari sistem', $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari sistem.');
    }
}
