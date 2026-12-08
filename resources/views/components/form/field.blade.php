@props(['name', 'label', 'help' => null, 'required' => false, 'full' => false])
<div {{ $attributes->class(['form-field', 'full' => $full, 'has-error' => $errors->has($name)]) }}>
    <label for="{{ $name }}">
        {{ $label }}
        @if ($required)<span class="required-marker" aria-hidden="true">*</span>@endif
    </label>
    {{ $slot }}
    @if ($help)<small class="form-help" id="{{ $name }}-help">{{ $help }}</small>@endif
    @error($name)<span class="field-error" id="{{ $name }}-error" role="alert">{{ $message }}</span>@enderror
</div>
