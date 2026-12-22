@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'wide' => false])
<label @class(['field', 'wide' => $wide])>
    <span>{{ $label }}@if($required) <em aria-hidden="true">*</em>@endif</span>
    @if($type === 'textarea')
        <textarea name="{{ $name }}" rows="4" @required($required) @error($name) aria-invalid="true" @enderror {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" @if($type !== 'password') value="{{ old($name, $value) }}" @endif @required($required) @error($name) aria-invalid="true" @enderror {{ $attributes }}>
    @endif
    @error($name)<small class="error">{{ $message }}</small>@enderror
</label>
