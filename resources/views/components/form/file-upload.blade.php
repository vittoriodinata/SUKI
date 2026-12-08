@props(['name', 'label', 'help' => null, 'accept' => null, 'required' => false, 'full' => true, 'visuallyHidden' => false, 'triggerLabel' => null, 'dropZone' => false])
<div {{ $attributes->class(['form-field', 'file-upload-field', 'full' => $full, 'drop-zone' => $dropZone]) }} @if($dropZone) data-file-dropzone @endif>
    <label for="{{ $name }}">{{ $label }} @if ($required)<span class="required-marker" aria-hidden="true">*</span>@endif</label>
    @if ($dropZone)<p class="drop-zone-copy">Drop a file here or choose a file</p>@endif
    <input id="{{ $name }}" name="{{ $name }}" type="file" @if($accept) accept="{{ $accept }}" @endif @required($required) @class(['sr-only' => $visuallyHidden || $dropZone]) aria-describedby="{{ $name }}-help {{ $errors->has($name) ? $name.'-error' : '' }}">
    @if ($triggerLabel)<label class="file-trigger small-button" for="{{ $name }}">{{ $triggerLabel }}</label>@endif
    @if ($help)<small class="form-help" id="{{ $name }}-help">{{ $help }}</small>@endif
    {{ $slot }}
    @error($name)<span class="field-error" id="{{ $name }}-error" role="alert">{{ $message }}</span>@enderror
</div>
