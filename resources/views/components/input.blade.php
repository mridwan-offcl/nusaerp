@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'span' => null])
<div @class(['sm:col-span-2' => $span == 2, 'sm:col-span-3' => $span == 3])>
    @if ($label)
        <label for="f_{{ $name }}" class="label">{{ $label }} @if ($required)<span class="text-rose-500">*</span>@endif</label>
    @endif
    <input id="f_{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" @required($required)
        {{ $attributes->class(['input', 'has-error' => $errors->has($name)]) }}>
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($name)<p class="error-text">{{ $message }}</p>@enderror
</div>
