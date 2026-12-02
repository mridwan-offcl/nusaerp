@php $in = $doc->type === 'sales_invoice'; @endphp
<form method="POST" action="{{ route('payments.store', $doc) }}" class="space-y-4" x-data="{ amount: {{ $doc->outstanding() }} }">
    @csrf
    <div class="rounded-xl bg-slate-50 p-3 text-sm dark:bg-white/[0.04]">
        <div class="flex justify-between"><span class="text-slate-500">Faktur</span><span class="font-mono font-semibold">{{ $doc->number }}</span></div>
        <div class="mt-1 flex justify-between"><span class="text-slate-500">Sisa tagihan</span><span class="font-bold tabular-nums">{{ rupiah($doc->outstanding()) }}</span></div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-input name="date" type="date" label="Tanggal" :value="today()->toDateString()" :max="today()->toDateString()" required />
        <div><label class="label">Jumlah (Rp) <span class="text-rose-500">*</span></label>
            <input type="number" name="amount" step="any" min="0.01" max="{{ $doc->outstanding() }}" x-model="amount" class="input" required>
            <button type="button" class="hint text-indigo-600 hover:underline" @click="amount = {{ $doc->outstanding() }}">Bayar penuh</button></div>
        <x-select name="account_id" :label="$in ? 'Diterima ke akun' : 'Dibayar dari akun'" required>
            @foreach ($cashAccounts as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach</x-select>
        <x-select name="method" label="Metode" required>@foreach (\App\Models\Payment::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</x-select>
        <x-input name="reference" label="No. Referensi / Bukti" maxlength="80" span="2" />
        <x-input name="notes" label="Catatan" maxlength="255" span="2" />
    </div>
    <div class="flex justify-end gap-2 pt-1"><button type="button" class="btn btn-secondary" @click="{{ $close }}">Batal</button><button class="btn btn-success"><x-icon name="check" class="size-4" /> Simpan Pembayaran</button></div>
</form>
