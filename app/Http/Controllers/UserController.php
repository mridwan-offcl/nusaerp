<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $users = User::with('employee')
            ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($request->role, fn ($w, $r) => $w->where('role', $r))
            ->orderBy('name')->paginate($this->perPage())->withQueryString();

        return view('users.index', [
            'users' => $users, 'q' => $q, 'roles' => config('permissions.roles'), 'matrix' => config('permissions.matrix'), 'permissions' => config('permissions.permissions'),
            'employees' => Employee::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    private function passwordRule(bool $required): array
    {
        return [$required ? 'required' : 'nullable', 'string', Password::min((int) setting('password_min_length', 8))->letters()->numbers()];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'unique:users,email'], 'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(config('permissions.roles')))], 'employee_id' => ['nullable', 'exists:employees,id', 'unique:users,employee_id'],
            'password' => $this->passwordRule(true),
        ], [], ['employee_id' => 'karyawan']);
        $data['is_active'] = $request->boolean('is_active', true);
        User::create($data);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)], 'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(config('permissions.roles')))], 'employee_id' => ['nullable', 'exists:employees,id', Rule::unique('users', 'employee_id')->ignore($user->id)],
            'password' => $this->passwordRule(false),
        ], [], ['employee_id' => 'karyawan']);
        $data['is_active'] = $request->boolean('is_active');

        if ($user->id === auth()->id()) {
            $data['role'] = $user->role;
            $data['is_active'] = true;
        } elseif ($user->isAdmin() && ($data['role'] !== 'admin' || ! $data['is_active']) && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            return back()->with('error', 'Minimal harus ada satu Administrator aktif.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($request->boolean('reset_2fa')) {
            $data['two_factor_enabled'] = false;
            $data['two_factor_secret'] = null;
        }
        $user->update($data);

        return back()->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        }
        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Minimal harus ada satu Administrator.');
        }
        delete_upload($user->avatar);
        try {
            $user->delete();
        } catch (\Throwable) {
            return back()->with('error', 'Pengguna sudah memiliki riwayat transaksi. Nonaktifkan saja akunnya.');
        }

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
