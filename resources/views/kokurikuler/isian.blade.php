<div class="grid">
    @if (! $kegiatan)
        <x-select name="semester" label="Semester" :options="[1 => 'Semester 1', 2 => 'Semester 2']" :value="$semester" />
    @endif
    <x-input name="judul" label="Judul kegiatan" :value="$kegiatan?->judul" placeholder="Bank sampah kelas" required maxlength="150" />
</div>
<p><label for="deskripsi">Deskripsi</label>
    <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000" required>{{ old('deskripsi', $kegiatan?->deskripsi) }}</textarea></p>
<fieldset><legend>Dimensi yang dinilai</legend><div class="pilihan">
    @foreach (\App\Models\Kokurikuler::DIMENSI as $kode => $label)
        <label class="cek"><input type="checkbox" name="dimensi[]" value="{{ $kode }}" @checked(in_array($kode, old('dimensi', $kegiatan?->dimensi ?? []), true))> {{ $label }}</label>
    @endforeach
</div></fieldset>
