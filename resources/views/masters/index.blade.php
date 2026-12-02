@extends('layouts.app')
@section('title', $cfg['title'])

@section('content')
@php
    $canManage = auth()->user()->can($cfg['manage'] ?? 'masters.manage');
    $defaults = collect($cfg['fields'])->mapWithKeys(fn ($f) => [$f['name'] => $f['default'] ?? ($f['type'] === 'checkbox' ? false : '')])->all();
    $items_js = $items->getCollection()->mapWithKeys(fn ($m) => [$m->id => collect($cfg['fields'])->mapWithKeys(fn ($f) => [$f['name'] => $m->{$f['name']}])->all()]);
    $openOnError = $errors->any() && old('_mode');
@endphp

<div x-data="{ modal: {{ $openOnError ? 'true' : 'false' }}, mode: '{{ old('_mode', 'create') }}', editId: @js(old('_id') ?: null), form: @js(old() ? array_merge($defaults, old()) : $defaults), rows: @js($items_js),
        create() { this.mode = 'create'; this.editId = null; this.form = @js($defaults); this.modal = true; },
        edit(id) { this.mode = 'edit'; this.editId = id; this.form = { ...@js($defaults), ...this.rows[id] }; this.modal = true; },
        get action() { return this.mode === 'create' ? '{{ route($cfg['route'].'.store') }}' : '{{ url($cfg['url'] ?? $cfg['route']) }}/' + this.editId; } }">

    <x-page-header :title="$cfg['title']" :subtitle="$cfg['subtitle']">
        <x-slot:actions>
            @if (! empty($cfg['export']))<a href="{{ route($cfg['export']) }}" class="btn btn-secondary"><x-icon name="file-spreadsheet" class="size-4 text-emerald-600" /> Ekspor CSV</a>@endif
            @if ($canManage)<button type="button" class="btn btn-primary" @click="create()"><x-icon name="plus" class="size-4" /> Tambah {{ ucfirst($cfg['singular']) }}</button>@endif
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center dark:border-white/[0.06]">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                <input name="q" value="{{ $q }}" placeholder="Cari {{ strtolower($cfg['title']) }}…" class="input pl-10">
            </div>
            <button class="btn btn-secondary">Cari</button>
            @if ($q)<a href="{{ route($cfg['route'].'.index') }}" class="btn btn-ghost">Reset</a>@endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        @foreach ($cfg['columns'] as $col)<th class="{{ in_array($col['type'], ['count', 'balance']) ? 'num' : '' }}">{{ $col['label'] }}</th>@endforeach
                        @if ($canManage)<th class="w-28 text-right">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                @forelse ($items as $row)
                    <tr>
                        @foreach ($cfg['columns'] as $col)
                            @php $v = $row->{$col['key']}; $sub = isset($col['sub']) ? $row->{$col['sub']} : null; @endphp
                            <td class="{{ in_array($col['type'], ['count', 'balance']) ? 'num' : '' }}">
                                @switch($col['type'])
                                    @case('category')
                                        <div class="tone-{{ $row->color }} flex items-center gap-3">
                                            <span class="tile tile-solid size-10"><x-icon :name="$row->icon" class="size-5" /></span>
                                            <span class="font-semibold text-slate-900 dark:text-white">{{ $v }}</span>
                                        </div>
                                        @break
                                    @case('title')
                                        @if (! empty($col['link']))
                                            <a href="{{ route($col['link'], $row->id) }}" class="font-semibold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-400">{{ $v }}</a>
                                        @else
                                            <p class="font-semibold text-slate-900 dark:text-white">{{ $v }}</p>
                                        @endif
                                        @if ($sub)<p class="font-mono text-xs text-slate-500">{{ $sub }}</p>@endif
                                        @break
                                    @case('money')
                                        <span class="font-medium tabular-nums text-slate-700 dark:text-slate-200">{{ (float) $v > 0 ? rupiah($v) : '—' }}</span>
                                        @break
                                    @case('acctype')
                                        <x-badge :tone="$row->typeColor()">{{ $row->typeLabel() }}</x-badge>
                                        @break
                                    @case('balance')
                                        <span class="font-semibold tabular-nums {{ (float) $v < 0 ? 'text-rose-600' : 'text-slate-700 dark:text-slate-200' }}">{{ rupiah($v) }}</span>
                                        @break
                                    @case('rating')
                                        <span class="inline-flex items-center gap-1 text-amber-500"><x-icon name="star" class="size-4 fill-current" /><span class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $v }}/5</span></span>
                                        @break
                                    @case('code')
                                        <code class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $v }}</code>
                                        @break
                                    @case('count')
                                        <span class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ number_format($v, 0, ',', '.') }}</span>
                                        @break
                                    @case('status')
                                        <x-badge :tone="$v ? 'emerald' : 'slate'" dot>{{ $v ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                        @break
                                    @case('flag')
                                        @if ($v)<x-badge tone="indigo"><x-icon name="star" class="size-3" /> Utama</x-badge>@else<span class="text-slate-300">—</span>@endif
                                        @break
                                    @default
                                        <p class="max-w-xs truncate text-slate-600 dark:text-slate-300">{{ $v ?: '—' }}</p>
                                        @if ($sub)<p class="text-xs text-slate-500">{{ $sub }}</p>@endif
                                @endswitch
                            </td>
                        @endforeach
                        @if ($canManage)
                            <td class="text-right whitespace-nowrap">
                                <button type="button" class="btn-icon" @click="edit({{ $row->id }})" title="Ubah"><x-icon name="pencil" class="size-4" /></button>
                                <form method="POST" action="{{ route($cfg['route'].'.destroy', $row->id) }}" class="inline"
                                    data-confirm="Hapus {{ $cfg['singular'] }} &quot;{{ $row->name }}&quot;? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus {{ ucfirst($cfg['singular']) }}" data-confirm-button="Ya, hapus">
                                    @csrf @method('DELETE')
                                    <button class="btn-icon hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10" title="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ count($cfg['columns']) + 1 }}"><x-empty :icon="$cfg['icon']" :title="'Belum ada '.strtolower($cfg['singular'])" text="Mulai dengan menambahkan data pertama Anda.">
                        @if ($canManage)<button type="button" class="btn btn-primary" @click="create()"><x-icon name="plus" class="size-4" /> Tambah {{ ucfirst($cfg['singular']) }}</button>@endif
                    </x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $items->links() }}
    </div>

    {{-- Modal tambah / ubah --}}
    @if ($canManage)
    <x-modal show="modal" width="max-w-xl" :title="'Form '.ucfirst($cfg['singular'])">
        <form method="POST" :action="action" class="space-y-4">
            @csrf
            <input type="hidden" name="_mode" :value="mode">
            <input type="hidden" name="_id" :value="editId">
            <template x-if="mode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
            <p class="-mt-1 text-sm text-slate-500" x-text="mode === 'create' ? 'Isi data {{ $cfg['singular'] }} baru.' : 'Perbarui data {{ $cfg['singular'] }}.'"></p>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($cfg['fields'] as $f)
                    <div class="{{ ($f['span'] ?? 1) == 2 ? 'sm:col-span-2' : '' }}">
                        @if ($f['type'] === 'checkbox')
                            <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                <input type="checkbox" name="{{ $f['name'] }}" value="1" class="check" x-model="form.{{ $f['name'] }}"> {{ $f['label'] }}
                            </label>
                        @else
                            <label class="label">{{ $f['label'] }} @if (str_contains(is_array($f['rules'] ?? '') ? implode('|', $f['rules']) : ($f['rules'] ?? ''), 'required'))<span class="text-rose-500">*</span>@endif</label>
                            @if ($f['type'] === 'textarea')
                                <textarea name="{{ $f['name'] }}" x-model="form.{{ $f['name'] }}" class="input {{ $errors->has($f['name']) ? 'has-error' : '' }}"></textarea>
                            @elseif ($f['type'] === 'color')
                                <input type="hidden" name="{{ $f['name'] }}" :value="form.{{ $f['name'] }}">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($f['options'] as $c)
                                        <button type="button" @click="form.{{ $f['name'] }} = '{{ $c }}'" class="tone-{{ $c }} size-8 rounded-full ring-offset-2 ring-offset-white transition dark:ring-offset-[#101626]"
                                            style="background: var(--tone-solid)" :class="form.{{ $f['name'] }} === '{{ $c }}' ? 'ring-2 ring-slate-900 dark:ring-white scale-110' : 'opacity-80 hover:opacity-100'" title="{{ $c }}"></button>
                                    @endforeach
                                </div>
                            @elseif ($f['type'] === 'icon')
                                <input type="hidden" name="{{ $f['name'] }}" :value="form.{{ $f['name'] }}">
                                <div class="grid grid-cols-8 gap-1.5">
                                    @foreach ($f['options'] as $ic)
                                        <button type="button" @click="form.{{ $f['name'] }} = '{{ $ic }}'" class="flex size-9 items-center justify-center rounded-lg ring-1 transition"
                                            :class="form.{{ $f['name'] }} === '{{ $ic }}' ? 'bg-indigo-600 text-white ring-indigo-600' : 'text-slate-500 ring-slate-200 hover:bg-slate-50 dark:ring-white/10 dark:hover:bg-white/5'" title="{{ $ic }}"><x-icon :name="$ic" class="size-[18px]" /></button>
                                    @endforeach
                                </div>
                            @elseif ($f['type'] === 'select')
                                <select name="{{ $f['name'] }}" x-model="form.{{ $f['name'] }}" class="input"><option value="">— Pilih —</option>
                                    @foreach ($f['options'] as $ov => $ol)<option value="{{ $ov }}">{{ $ol }}</option>@endforeach</select>
                            @else
                                <input type="{{ ['email' => 'email', 'number' => 'number'][$f['type']] ?? 'text' }}" @if ($f['type'] === 'number') step="any" min="0" @endif name="{{ $f['name'] }}" x-model="form.{{ $f['name'] }}" placeholder="{{ $f['placeholder'] ?? '' }}" class="input {{ $errors->has($f['name']) ? 'has-error' : '' }}">
                            @endif
                        @endif
                        @error($f['name'])<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-secondary" @click="modal = false">Batal</button>
                <button class="btn btn-primary"><x-icon name="check" class="size-4" /> Simpan</button>
            </div>
        </form>
    </x-modal>
    @endif
</div>
@endsection
