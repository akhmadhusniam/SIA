@php($naik = $semester === 2 && $kelas->tingkat < 6)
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
                <textarea id="catatan" name="catatan" rows="3" maxlength="1000" required>{{ old('catatan', $catatan->get($siswa->id)?->catatan) }}</textarea>
                @error('catatan') <small class="galat">{{ $message }}</small> @enderror
                <label for="ekstrakurikuler">Ekstrakurikuler <small class="redup">(satu kegiatan per baris, misalnya: Pramuka: Baik)</small></label>
                <textarea id="ekstrakurikuler" name="ekstrakurikuler" rows="2" maxlength="500">{{ old('ekstrakurikuler', $catatan->get($siswa->id)?->ekstrakurikuler) }}</textarea>
                @error('ekstrakurikuler') <small class="galat">{{ $message }}</small> @enderror
                @if ($semester === 2 && $kelas->tingkat < 6)
                    <x-select name="naik" label="Keputusan akhir tahun" :options="[1 => 'Naik ke kelas '.($kelas->tingkat + 1), 0 => 'Tinggal di kelas '.$kelas->tingkat]" :value="$catatan->get($siswa->id)?->naik === null ? null : (int) $catatan->get($siswa->id)->naik" kosong="Belum ditetapkan" />
                @endif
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
                <tr><td>Agama</td><td>: {{ $siswa->agama ?? '-' }}</td><td>Tahun ajaran</td><td>: {{ $tahun->nama }}</td></tr>
                <tr><td>Nama ayah</td><td>: {{ $siswa->nama_ayah ?? '-' }}</td><td>Nama ibu</td><td>: {{ $siswa->nama_ibu ?? '-' }}</td></tr>
                <tr><td>Pekerjaan ayah</td><td>: {{ $siswa->pekerjaan_ayah ?? '-' }}</td><td>Pekerjaan ibu</td><td>: {{ $siswa->pekerjaan_ibu ?? '-' }}</td></tr>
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
            @php($c = $catatan->get($siswa->id))
            <table class="data"><thead><tr><th>Ekstrakurikuler</th></tr></thead><tbody><tr><td class="baris-baru">{{ $c?->ekstrakurikuler ?? '-' }}</td></tr></tbody></table>
            <table class="data"><thead><tr><th>Catatan wali kelas</th></tr></thead><tbody><tr><td>{{ $c?->catatan ?? '-' }}</td></tr></tbody></table>
            @if ($semester === 2 && $kelas->tingkat < 6 && $c?->naik !== null)
                <p class="keputusan">Berdasarkan pencapaian seluruh kompetensi, peserta didik ditetapkan:
                    <strong>{{ $c->naik ? 'naik ke kelas '.($kelas->tingkat + 1) : 'tinggal di kelas '.$kelas->tingkat }}</strong>.</p>
            @endif
            <div class="ttd">
                <div>Orang tua/wali<div class="ruang"></div>{{ $siswa->nama_wali }}</div>
                <div>Kepala sekolah<div class="ruang"></div>{{ config('sekolah.kepala') }}<br>NIP {{ config('sekolah.kepala_nip') }}</div>
                <div>Wali kelas<div class="ruang"></div>{{ $kelas->wali?->nama }}<br>NIP {{ $kelas->wali?->nip ?? '-' }}</div>
            </div>
        </x-lembar>
        @if ($kokurikuler->isNotEmpty())
            <x-lembar>
                <h2>LAPORAN KOKURIKULER</h2>
                <table class="identitas">
                    <tr><td>Nama</td><td>: {{ $siswa->nama }}</td><td>Kelas</td><td>: {{ $kelas->nama }}</td></tr>
                    <tr><td>NIS / NISN</td><td>: {{ $siswa->nis }} / {{ $siswa->nisn ?? '-' }}</td><td>Semester</td><td>: {{ $semester }}, tahun ajaran {{ $tahun->nama }}</td></tr>
                </table>
                @foreach ($kokurikuler as $k)
                    @php($n = $k->nilai->firstWhere('siswa_id', $siswa->id))
                    <table class="data">
                        <thead><tr><th colspan="2">{{ $loop->iteration }}. {{ $k->judul }}</th></tr></thead>
                        <tbody>
                        <tr><td colspan="2" class="baris-baru">{{ $k->deskripsi }}</td></tr>
                        @foreach ($k->dimensi as $d)
                            <tr><td>{{ \App\Models\Kokurikuler::DIMENSI[$d] }}</td><td>{{ \App\Models\Kokurikuler::PREDIKAT[$n?->capaian[$d] ?? ''] ?? '-' }}</td></tr>
                        @endforeach
                        <tr><td colspan="2">Catatan: {{ $n?->catatan ?? '-' }}</td></tr>
                        </tbody>
                    </table>
                @endforeach
                <div class="ttd">
                    <div>Orang tua/wali<div class="ruang"></div>{{ $siswa->nama_wali }}</div>
                    <div>Wali kelas<div class="ruang"></div>{{ $kelas->wali?->nama }}<br>NIP {{ $kelas->wali?->nip ?? '-' }}</div>
                </div>
            </x-lembar>
        @endif
    @endforeach
</x-cetak>
