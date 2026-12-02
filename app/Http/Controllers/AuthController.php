<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LoginLog;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $key = 'login:'.strtolower($request->input('email')).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            LoginLog::record(null, $credentials['email'], false, 'Dibatasi (terlalu banyak percobaan)');
            throw ValidationException::withMessages(['email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."]);
        }

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            LoginLog::record($user, $credentials['email'], false, 'Email atau password salah');
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }
        if (! $user->is_active) {
            LoginLog::record($user, $user->email, false, 'Akun dinonaktifkan');
            throw ValidationException::withMessages(['email' => 'Akun Anda dinonaktifkan. Hubungi administrator.']);
        }

        RateLimiter::clear($key);

        if ($user->two_factor_enabled && $user->two_factor_secret) {
            $request->session()->put('login.2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => time()]);

            return redirect()->route('login.2fa');
        }

        return $this->finish($request, $user, $request->boolean('remember'));
    }

    public function showTwoFactor(Request $request)
    {
        abort_unless($request->session()->has('login.2fa'), 404);

        return view('auth.two-factor');
    }

    public function twoFactor(Request $request)
    {
        $pending = $request->session()->get('login.2fa');
        if (! $pending || time() - $pending['at'] > 600) {
            $request->session()->forget('login.2fa');

            return redirect()->route('login')->withErrors(['email' => 'Sesi verifikasi berakhir. Silakan login ulang.']);
        }
        $request->validate(['code' => ['required', 'string']]);

        $key = '2fa:'.$pending['id'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Terlalu banyak percobaan. Coba lagi beberapa saat lagi.']);
        }
        $user = User::findOrFail($pending['id']);
        if (! Totp::verify((string) $user->two_factor_secret, $request->input('code'))) {
            RateLimiter::hit($key, 120);
            LoginLog::record($user, $user->email, false, 'Kode 2FA salah');
            throw ValidationException::withMessages(['code' => 'Kode verifikasi salah.']);
        }
        RateLimiter::clear($key);
        $request->session()->forget('login.2fa');

        return $this->finish($request, $user, (bool) $pending['remember']);
    }

    private function finish(Request $request, User $user, bool $remember)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        LoginLog::record($user, $user->email, true);
        ActivityLog::record('login', 'Login ke aplikasi');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        ActivityLog::record('logout', 'Logout dari aplikasi');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
