@extends('layouts.app')
@section('title', $e->exists ? 'Ubah Karyawan' : 'Tambah Karyawan')

@section('content')
<x-page-header :title="$e->exists ? 'Ubah Karyawan' : 'Tambah Karyawan'" :subtitle="$e->exists ? $e->code : 'Lengkapi data karyawan baru.'" :back="$e->exists ? route('employees.show', $e) : route('employees.index')" />

<form method="POST" action="{{ $e->exists ? route('employees.update', $e) : route('employees.store') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-[1fr_20rem]" x-data="{ account: {{ old('create_account') ? 'true' : 'false' }} }">
    @csrf
    @if ($e->exists)@method('PUT')@endif
    <div class="space-y-6">
        <div class="card card-pad"><h2 class="card-title mb-4">Data Pribadi</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="name" label="Nama Lengkap" :value="$e->name" required span="2" maxlength="120" />
                <x-input name="code" label="Kode Karyawan" :value="$e->code" hint="Kosongkan = otomatis" maxlength="20" />
                <x-input name="nik" label="NIK" :value="$e->nik" maxlength="30" />
                <x-select name="gender" label="Jenis Kelamin" required><option value="L" @selected(old('gender', $e->gender) === 'L')>Laki-laki</option><option value="P" @selected(old('gender', $e->gender) === 'P')>Perempuan</option></x-select>
                <x-input name="birth_date" type="date" label="Tanggal Lahir" :value="$e->birth_date?->toDateString()" />
                <x-input name="email" type="email" label="Email" :value="$e->email" />
                <x-input name="phone" label="Telepon" :value="$e->phone" />
                <x-textarea name="address" label="Alamat" :value="$e->address" span="2" rows="2" />
            </div></div>
        <div class="card card-pad"><h2 class="card-title mb-4">Kepegawaian</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select name="department_id" label="Departemen"><option value="">—</option>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $e->department_id) == $d->id)>{{ $d->name }}</option>@endforeach</x-select>
                <x-select name="position_id" label="Jabatan"><option value="">—</option>@foreach ($positions as $p)<option value="{{ $p->id }}" @selected(old('position_id', $e->position_id) == $p->id)>{{ $p->name }}</option>@endforeach</x-select>
                <x-select name="status" label="Status" required>@foreach (\App\Models\Employee::STATUSES as $k => $s)<option value="{{ $k }}" @selected(old('status', $e->status) === $k)>{{ $s[0] }}</option>@endforeach</x-select>
                <x-input name="join_date" type="date" label="Tanggal Bergabung" :value="$e->join_date?->toDateString()" required />
                <x-input name="end_date" type="date" label="Tanggal Berakhir (kontrak / keluar)" :value="$e->end_date?->toDateString()" />
                <x-input name="leave_quota" type="number" min="0" max="60" label="Jatah Cuti Tahunan (hari)" :value="$e->leave_quota" required />
            </div></div>
        <div class="card card-pad"><h2 class="card-title mb-4">Gaji & Rekening</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="basic_salary" type="number" step="any" min="0" label="Gaji Pokok (Rp)" :value="$e->basic_salary" required />
                <x-select name="marital_status" label="Status Pajak (PTKP)" required>@foreach (\App\Models\Employee::MARITAL as $k => $l)<option value="{{ $k }}" @selected(old('marital_status', $e->marital_status) === $k)>{{ $l }}</option>@endforeach</x-select>
                <x-input name="allowance_transport" type="number" step="any" min="0" label="Tunjangan Transport (Rp)" :value="$e->allowance_transport ?? 0" />
                <x-input name="allowance_meal" type="number" step="any" min="0" label="Tunjangan Makan (Rp)" :value="$e->allowance_meal ?? 0" />
                <x-input name="allowance_other" type="number" step="any" min="0" label="Tunjangan Lain (Rp)" :value="$e->allowance_other ?? 0" />
                <div></div>
                <x-input name="bank_name" label="Bank" :value="$e->bank_name" maxlength="60" />
                <x-input name="bank_account" label="No. Rekening" :value="$e->bank_account" maxlength="40" />
            </div></div>
        @unless ($e->exists)
        <div class="card card-pad"><label class="flex cursor-pointer items-center gap-3"><input type="checkbox" name="create_account" value="1" class="check" x-model="account"><span class="card-title">Buatkan akun login untuk karyawan ini</span></label>
            <div class="mt-4 grid gap-4 sm:grid-cols-3" x-show="account" x-cloak>
                <x-input name="account_email" type="email" label="Email Login" :value="old('account_email')" />
                <x-select name="account_role" label="Role">@foreach ($roles as $k => $r)<option value="{{ $k }}" @selected(old('account_role', 'employee') === $k)>{{ $r['label'] }}</option>@endforeach</x-select>
                <x-input name="account_password" type="password" label="Password Awal" hint="Min. 8 karakter, huruf + angka" autocomplete="new-password" />
            </div></div>
        @endunless
    </div>
    <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
        <div class="card card-pad" x-data="{ preview: @js($e->photoUrl()) }"><h2 class="card-title mb-3">Foto</h2>
            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200 dark:bg-white/5 dark:ring-white/10"><template x-if="preview"><img :src="preview" class="size-full object-cover" alt=""></template><template x-if="!preview"><x-icon name="user-round" class="size-12 text-slate-300" /></template></div>
            <input type="file" name="photo" accept="image/*" class="mt-3 block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 dark:file:bg-white/10 dark:file:text-indigo-300" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview">
            @error('photo')<p class="error-text">{{ $message }}</p>@enderror
            <button class="btn btn-primary mt-5 w-full py-3"><x-icon name="check" class="size-4" /> Simpan</button>
            <a href="{{ $e->exists ? route('employees.show', $e) : route('employees.index') }}" class="btn btn-secondary mt-2 w-full">Batal</a></div>
    </aside>
</form>
@endsection
