{{-- Dipakai di dalam x-data yang memiliki "form" --}}
<div class="grid gap-4 sm:grid-cols-2">
    <div><label class="label">Nama Kontak <span class="text-rose-500">*</span></label><input name="name" x-model="form.name" class="input {{ $errors->has('name') ? 'has-error' : '' }}" required maxlength="150">@error('name')<p class="error-text">{{ $message }}</p>@enderror</div>
    <div><label class="label">Perusahaan</label><input name="company" x-model="form.company" class="input" maxlength="150"></div>
    <div><label class="label">Email</label><input type="email" name="email" x-model="form.email" class="input {{ $errors->has('email') ? 'has-error' : '' }}">@error('email')<p class="error-text">{{ $message }}</p>@enderror</div>
    <div><label class="label">Telepon</label><input name="phone" x-model="form.phone" class="input"></div>
    <div><label class="label">Sumber</label><select name="source" x-model="form.source" class="input">@foreach (\App\Models\Lead::SOURCES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div><label class="label">Tahap</label><select name="stage" x-model="form.stage" class="input">@foreach (\App\Models\Lead::STAGES as $k => $m)<option value="{{ $k }}">{{ $m[0] }}</option>@endforeach</select></div>
    <div><label class="label">Nilai Peluang (Rp) <span class="text-rose-500">*</span></label><input type="number" step="any" min="0" name="value" x-model="form.value" class="input" required>@error('value')<p class="error-text">{{ $message }}</p>@enderror</div>
    <div><label class="label">Probabilitas (%)</label><input type="number" min="0" max="100" name="probability" x-model="form.probability" class="input" placeholder="Otomatis sesuai tahap"></div>
    <div><label class="label">Target Closing</label><input type="date" name="expected_close" x-model="form.expected_close" class="input"></div>
    <div><label class="label">PIC Sales</label><select name="owner_id" x-model="form.owner_id" class="input">@foreach ($owners as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
    <div class="sm:col-span-2" x-show="form.stage === 'lost'" x-cloak><label class="label">Alasan Kalah</label><input name="lost_reason" x-model="form.lost_reason" class="input" maxlength="200"></div>
    <div class="sm:col-span-2"><label class="label">Catatan</label><textarea name="notes" x-model="form.notes" class="input" rows="3" maxlength="2000"></textarea></div>
</div>
