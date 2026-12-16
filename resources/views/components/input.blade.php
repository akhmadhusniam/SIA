@props(['name', 'label', 'value' => null, 'type' => 'text'])
<div>
    <label for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-galat" @enderror {{ $attributes }}>
    @error($name) <small class="galat" id="{{ $name }}-galat">{{ $message }}</small> @enderror
</div>
