@extends('layouts.app')
@section('title', 'Pengguna & Role')

@section('content')
@php
    $blank = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'viewer', 'password' => '', 'is_active' => true, 'employee_id' => ''];
    $rows = $users->getCollection()->mapWithKeys(fn ($u) => [$u->id => ['name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'role' => $u->role, 'password' => '', 'is_active' => (bool) $u->is_active, 'employee_id' => $u->employee_id ?? '', 'self' => $u->id === auth()->id()]]);
@endphp

<div x-data="{ modal: {{ $errors->any() && old('_mode') ? 'true' : 'false' }}, mode: '{{ old('_mode', 'create') }}', editId: @js(old('_id') ?: null), tab: 'users', self: false,
    form: @js(old() ? array_merge($blank, old(), ['is_active' => (bool) old('is_active')]) : $blank), rows: @js($rows),
    create() { this.mode = 'create'; this.editId = null; this.self = false; this.form = @js($blank); this.modal = true },
    edit(id) { this.mode = 'edit'; this.editId = id; this.self = this.rows[id].self; this.form = { ...this.rows[id] }; this.modal = true },
    get action() { return this.mode === 'create' ? '{{ route('users.store') }}' : '{{ url('users') }}/' + this.editId } }">

    <x-page-header title="Pengguna & Role" subtitle="Kelola akun pengguna dan hak akses setiap role.">
        <x-slot:actions><button type="button" class="btn btn-primary" @click="create()"><x-icon name="user-plus" class="size-4" /> Tambah Pengguna</button></x-slot:actions>
    </x-page-header>

    <div class="mb-4 inline-flex rounded-xl bg-slate-200/60 p-1 dark:bg-white/[0.06]">
        <button type="button" @click="tab = 'users'" class="rounded-lg px-4 py-1.5 text-sm font-semibold transition" :class="tab === 'users' ? 'bg-white text-slate-900 shadow dark:bg-white/10 dark:text-white' : 'text-slate-500'">Daftar Pengguna</button>
        <button type="button" @click="tab = 'matrix'" class="rounded-lg px-4 py-1.5 text-sm font-semibold transition" :class="tab === 'matrix' ? 'bg-white text-slate-900 shadow dark:bg-white/10 dark:text-white' : 'text-slate-500'">Matriks Hak Akses</button>
    </div>

    {{-- Daftar pengguna --}}
    <div class="card" x-show="tab === 'users'">
        <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-[1fr_12rem_auto] dark:border-white/[0.06]">
            <div class="relative"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                <input name="q" value="{{ $q }}" placeholder="Cari nama atau email…" class="input pl-10"></div>
            <select name="role" class="input" onchange="this.form.submit()"><option value="">Semua role</option>
                @foreach ($roles as $k => $r)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $r['label'] }}</option>@endforeach</select>
            <button class="btn btn-secondary">Cari</button>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pengguna</th><th>Role</th><th>Telepon</th><th>Login Terakhir</th><th>Status</th><th class="w-28 text-right">Aksi</th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td><div class="flex items-center gap-3">
                            @if ($u->avatarUrl())<img src="{{ $u->avatarUrl() }}" class="size-10 rounded-full object-cover" alt="">
                            @else<span class="tone-{{ $u->roleColor() }} tile tile-solid size-10 !rounded-full text-xs font-bold">{{ $u->initials() }}</span>@endif
                            <div><p class="font-semibold text-slate-900 dark:text-white">{{ $u->name }} @if ($u->id === auth()->id())<span class="text-xs font-normal text-indigo-500">(Anda)</span>@endif</p>
                                <p class="text-xs text-slate-500">{{ $u->email }}</p></div></div></td>
                        <td><x-badge :tone="$u->roleColor()">{{ $u->roleLabel() }}</x-badge></td>
                        <td class="text-slate-600 dark:text-slate-400">{{ $u->phone ?: '—' }}</td>
                        <td class="text-slate-500">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Belum pernah' }}</td>
                        <td><x-badge :tone="$u->is_active ? 'emerald' : 'slate'" dot>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                        <td class="text-right whitespace-nowrap">
                            <button type="button" class="btn-icon" @click="edit({{ $u->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.destroy', $u) }}" class="inline" data-confirm="Hapus pengguna &quot;{{ $u->name }}&quot;?" data-confirm-title="Hapus Pengguna" data-confirm-button="Ya, hapus">@csrf @method('DELETE')
                                    <button class="btn-icon hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10" title="Hapus"><x-icon name="trash-2" class="size-4" /></button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>

    {{-- Matriks --}}
    <div x-show="tab === 'matrix'" x-cloak class="space-y-6">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($roles as $k => $r)
                <div class="tone-{{ $r['color'] }} card card-pad">
                    <span class="tile tile-solid size-11"><x-icon :name="['admin' => 'crown', 'manager' => 'briefcase-business', 'finance' => 'wallet', 'purchasing' => 'shopping-bag', 'warehouse' => 'warehouse', 'sales' => 'target', 'hr' => 'users', 'employee' => 'user-round', 'viewer' => 'eye'][$k]" class="size-5" /></span>
                    <h3 class="mt-3 font-semibold text-slate-900 dark:text-white">{{ $r['label'] }}</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $r['desc'] }}</p>
                </div>
            @endforeach
        </div>
        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Hak Akses</th>@foreach ($roles as $r)<th class="text-center">{{ $r['label'] }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach ($permissions as $perm => $label)
                        <tr><td class="font-medium text-slate-800 dark:text-slate-200">{{ $label }}</td>
                            @foreach ($roles as $k => $r)
                                @php $ok = in_array('*', $matrix[$k]) || in_array($perm, $matrix[$k]); @endphp
                                <td class="text-center">@if ($ok)<span class="inline-flex size-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15"><x-icon name="check" class="size-3.5" /></span>@else<span class="text-slate-300 dark:text-slate-600">—</span>@endif</td>
                            @endforeach</tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500 dark:border-white/[0.06]">Hak akses setiap role dapat disesuaikan di file <code class="rounded bg-slate-100 px-1.5 py-0.5 dark:bg-white/10">config/permissions.php</code>.</p>
        </div>
    </div>

    <x-modal show="modal" title="Form Pengguna" width="max-w-xl">
        <form method="POST" :action="action" class="space-y-4">
            @csrf
            <input type="hidden" name="_mode" :value="mode"><input type="hidden" name="_id" :value="editId">
            <template x-if="mode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label">Nama Lengkap <span class="text-rose-500">*</span></label><input name="name" x-model="form.name" class="input {{ $errors->has('name') ? 'has-error' : '' }}" required>@error('name')<p class="error-text">{{ $message }}</p>@enderror</div>
                <div><label class="label">Email <span class="text-rose-500">*</span></label><input type="email" name="email" x-model="form.email" class="input {{ $errors->has('email') ? 'has-error' : '' }}" required>@error('email')<p class="error-text">{{ $message }}</p>@enderror</div>
                <div><label class="label">No. Telepon</label><input name="phone" x-model="form.phone" class="input"></div>
                <div><label class="label">Role <span class="text-rose-500">*</span></label>
                    <select name="role" x-model="form.role" class="input" :disabled="self">@foreach ($roles as $k => $r)<option value="{{ $k }}">{{ $r['label'] }}</option>@endforeach</select>
                    <input type="hidden" name="role" :value="form.role" x-bind:disabled="!self">
                </div>
                <div><label class="label"><span x-text="mode === 'create' ? 'Password' : 'Password Baru'"></span> <span class="text-rose-500" x-show="mode === 'create'">*</span></label>
                    <input type="password" name="password" x-model="form.password" class="input {{ $errors->has('password') ? 'has-error' : '' }}" :required="mode === 'create'" placeholder="Min. 8 karakter, huruf + angka" autocomplete="new-password">
                    <p class="hint" x-show="mode === 'edit'">Kosongkan bila tidak ingin mengganti.</p>@error('password')<p class="error-text">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="label">Tautkan ke Karyawan (untuk portal absen / cuti / slip gaji)</label>
                    <select name="employee_id" x-model="form.employee_id" class="input"><option value="">— Tidak ditautkan —</option>@foreach ($employees as $e)<option value="{{ $e->id }}">{{ $e->code }} — {{ $e->name }}</option>@endforeach</select>@error('employee_id')<p class="error-text">{{ $message }}</p>@enderror</div>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 sm:col-span-2 dark:text-slate-300" x-show="mode === 'edit'"><input type="checkbox" name="reset_2fa" value="1" class="check"> Reset autentikasi dua faktor pengguna ini</label>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 sm:col-span-2 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" class="check" x-model="form.is_active" :disabled="self"> Akun aktif (dapat login)</label>
            </div>
            <div class="flex justify-end gap-2 pt-2"><button type="button" class="btn btn-secondary" @click="modal = false">Batal</button><button class="btn btn-primary"><x-icon name="check" class="size-4" /> Simpan</button></div>
        </form>
    </x-modal>
</div>
@endsection
