@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'span' => null])
<div @class(['sm:col-span-2' => $span == 2, 'sm:col-span-3' => $span == 3])>
    @if ($label)
        <label for="f_{{ $name }}" class="label">{{ $label }}</label>
    @endif
    <textarea id="f_{{ $name }}" name="{{ $name }}" {{ $attributes->class(['input', 'has-error' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($name)<p class="error-text">{{ $message }}</p>@enderror
</div>
