<x-cetak :title="'Rapor '.($siswa ? $siswa->nama : $kelas->nama)" massal>
    <x-slot:atas>
        @if ($siswa && Gate::allows('isi-catatan', [$siswa, $tahun, $semester]))
            <form class="layar kartu" style="max-width: 210mm; margin: 1rem auto" method="post" action="{{ route('rapor.catatan', [$siswa, $tahun, $semester]) }}">
                @csrf
                @method('put')
                @if (session('sukses'))
                    <div class="pesan" role="status">{{ session('sukses') }}</div>
                @endif
                <label for="catatan">Catatan wali kelas</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="1000" required>{{ old('catatan', $catatan[$siswa->id] ?? null) }}</textarea>
                @error('catatan') <small class="galat">{{ $message }}</small> @enderror
                <p><button>Simpan catatan</button></p>
            </form>
        @endif
    </x-slot:atas>
    @foreach ($daftar as $siswa)
        @php($nilai = $siswa->nilai->keyBy('mapel_id'))
        <x-lembar>
            <h2>LAPORAN HASIL BELAJAR</h2>
            <table class="identitas">
                <tr><td>Nama</td><td>: {{ $siswa->nama }}</td><td>Kelas</td><td>: {{ $kelas->nama }}</td></tr>
                <tr><td>NIS / NISN</td><td>: {{ $siswa->nis }} / {{ $siswa->nisn ?? '-' }}</td><td>Semester</td><td>: {{ $semester }} ({{ $semester === 1 ? 'Ganjil' : 'Genap' }})</td></tr>
                <tr><td></td><td></td><td>Tahun ajaran</td><td>: {{ $tahun->nama }}</td></tr>
            </table>
            <table class="data">
                <thead><tr><th>No</th><th>Mata pelajaran</th><th>KKM</th><th>Nilai akhir</th><th>Capaian kompetensi</th></tr></thead>
                <tbody>
                @foreach ($mapel->whereIn('id', $mapelKelas->merge($nilai->keys())) as $m)
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $m->nama }}</td><td class="angka">{{ $m->kkm }}</td><td class="angka">{{ $nilai->get($m->id)?->akhir ?? '-' }}</td><td>{{ $nilai->get($m->id)?->capaian }}</td></tr>
                @endforeach
                </tbody>
            </table>
            <table class="data" style="width: 50%">
                <thead><tr><th colspan="2">Ketidakhadiran</th></tr></thead>
                <tbody>
                @foreach (['S' => 'Sakit', 'I' => 'Izin', 'A' => 'Tanpa keterangan'] as $kode => $label)
                    <tr><td>{{ $label }}</td><td class="angka">{{ $siswa->absensi->where('status', $kode)->count() }} hari</td></tr>
                @endforeach
                </tbody>
            </table>
            <table class="data"><thead><tr><th>Catatan wali kelas</th></tr></thead><tbody><tr><td>{{ $catatan[$siswa->id] ?? '-' }}</td></tr></tbody></table>
            <div class="ttd">
                <div>Orang tua/wali<div class="ruang"></div>{{ $siswa->nama_wali }}</div>
                <div>Kepala sekolah<div class="ruang"></div>{{ config('sekolah.kepala') }}<br>NIP {{ config('sekolah.kepala_nip') }}</div>
                <div>Wali kelas<div class="ruang"></div>{{ $kelas->wali?->nama }}<br>NIP {{ $kelas->wali?->nip ?? '-' }}</div>
            </div>
        </x-lembar>
    @endforeach
</x-cetak>
