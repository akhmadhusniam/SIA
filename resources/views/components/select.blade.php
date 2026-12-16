@props(['name', 'label', 'options', 'value' => null, 'kosong' => null])
<div>
    <label for="{{ $name }}">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-galat" @enderror {{ $attributes }}>
        @if ($kosong !== null)
            <option value="">{{ $kosong }}</option>
        @endif
        @foreach ($options as $kunci => $teks)
            <option value="{{ $kunci }}" @selected((string) old($name, $value) === (string) $kunci)>{{ $teks }}</option>
        @endforeach
    </select>
    @error($name) <small class="galat" id="{{ $name }}-galat">{{ $message }}</small> @enderror
</div>
