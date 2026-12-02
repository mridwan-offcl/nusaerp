<?php

namespace App\Http\Controllers;

use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $pending = null;
        if (! $user->two_factor_enabled) {
            $secret = $request->session()->get('2fa.pending') ?: Totp::generateSecret();
            $request->session()->put('2fa.pending', $secret);
            $pending = ['secret' => $secret, 'uri' => Totp::uri($secret, $user->email, config('app.name'))];
        }

        return view('profile', ['user' => $user, 'twoFactor' => $pending]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            delete_upload($user->avatar);
            $data['avatar'] = upload_image($request->file('avatar'), 'avatars');
        } else {
            unset($data['avatar']);
        }
        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min((int) setting('password_min_length', 8))->letters()->numbers()],
        ]);

        $request->user()->update(['password' => $request->password]);
        activity('update', 'Mengganti password sendiri');

        return back()->with('success', 'Password berhasil diganti.');
    }

    public function enableTwoFactor(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);
        $secret = $request->session()->get('2fa.pending');
        if (! $secret || ! Totp::verify($secret, $request->code)) {
            return back()->withErrors(['code' => 'Kode verifikasi salah. Pastikan jam perangkat Anda akurat.']);
        }
        $request->user()->update(['two_factor_secret' => $secret, 'two_factor_enabled' => true]);
        $request->session()->forget('2fa.pending');
        activity('update', 'Mengaktifkan autentikasi dua faktor');

        return back()->with('success', 'Autentikasi dua faktor berhasil diaktifkan.');
    }

    public function disableTwoFactor(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $request->user()->update(['two_factor_secret' => null, 'two_factor_enabled' => false]);
        activity('update', 'Menonaktifkan autentikasi dua faktor');

        return back()->with('success', 'Autentikasi dua faktor dinonaktifkan.');
    }
}
