<x-cetak :title="'Buku Induk '.$siswa->nama">
    <h2>BUKU INDUK SISWA</h2>
    <table class="identitas">
        <tr><td>Nama</td><td>: {{ $siswa->nama }}</td><td>NIS / NISN</td><td>: {{ $siswa->nis }} / {{ $siswa->nisn ?? '-' }}</td></tr>
        <tr><td>Jenis kelamin</td><td>: {{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td><td>Status</td><td>: {{ \App\Models\Siswa::STATUS[$siswa->status] }}</td></tr>
        <tr><td>Agama</td><td colspan="3">: {{ $siswa->agama ?? '-' }}</td></tr>
        <tr><td>Tempat, tanggal lahir</td><td>: {{ $siswa->tempat_lahir }}, {{ $siswa->tanggal_lahir->translatedFormat('d F Y') }}</td><td>{{ $masuk ? 'Pindahan dari' : 'Asal TK/PAUD' }}</td><td>: {{ $masuk ? $masuk->pihak.' ('.$masuk->tanggal->translatedFormat('d M Y').')' : ($pendaftar?->asal_sekolah ?? '-') }}</td></tr>
        <tr><td>Alamat</td><td colspan="3">: {{ $siswa->alamat }}</td></tr>
        <tr><td>Nama ayah</td><td>: {{ $siswa->nama_ayah ?? '-' }}</td><td>Nama ibu</td><td>: {{ $siswa->nama_ibu ?? '-' }}</td></tr>
        <tr><td>Pekerjaan ayah</td><td>: {{ $siswa->pekerjaan_ayah ?? '-' }}</td><td>Pekerjaan ibu</td><td>: {{ $siswa->pekerjaan_ibu ?? '-' }}</td></tr>
        <tr><td>Orang tua/wali</td><td colspan="3">: {{ $siswa->nama_wali }}{{ $siswa->telepon_wali ? ", telp. {$siswa->telepon_wali}" : '' }}</td></tr>
    </table>

    <table class="data">
        <thead><tr><th>Tahun ajaran</th><th>Kelas</th><th>Wali kelas</th><th>Keputusan akhir tahun</th></tr></thead>
        <tbody>
        @forelse ($kelas as $k)
            @php($naik = $catatan->get("{$k->tahun_ajaran_id}-2")?->naik)
            <tr><td>{{ $k->tahunAjaran->nama }}</td><td>{{ $k->nama }}</td><td>{{ $k->wali?->nama ?? '-' }}</td>
                <td>{{ $naik === null ? '-' : ($naik ? 'Naik ke kelas '.($k->tingkat + 1) : 'Tinggal di kelas '.$k->tingkat) }}</td></tr>
        @empty
            <tr><td colspan="4">Belum pernah terdaftar di kelas.</td></tr>
        @endforelse
        </tbody>
    </table>

    @foreach ($kelas as $k)
        @php($tahun = $k->tahunAjaran)
        <table class="data">
            <thead>
                <tr><th colspan="3">Kelas {{ $k->nama }}, tahun ajaran {{ $tahun->nama }}</th></tr>
                <tr><th>Mata pelajaran</th><th class="angka">Semester 1</th><th class="angka">Semester 2</th></tr>
            </thead>
            <tbody>
            @foreach ($mapel->whereIn('id', $nilai->where('tahun_ajaran_id', $tahun->id)->pluck('mapel_id')) as $m)
                <tr><td>{{ $m->nama }}</td>
                    @foreach ([1, 2] as $sem)
                        <td class="angka">{{ $nilai->first(fn ($n) => $n->tahun_ajaran_id === $tahun->id && $n->semester === $sem && $n->mapel_id === $m->id)?->akhir ?? '-' }}</td>
                    @endforeach
                </tr>
            @endforeach
            @foreach (['S' => 'Sakit', 'I' => 'Izin', 'A' => 'Tanpa keterangan'] as $kode => $label)
                <tr><td>{{ $label }} (hari)</td>
                    @foreach ([1, 2] as $sem)
                        @php([$dari, $sampai] = $tahun->rentang($sem))
                        <td class="angka">{{ $siswa->absensi->where('status', $kode)->filter(fn ($a) => $a->tanggal->between($dari, $sampai))->count() }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    @endforeach

    @if ($prestasi->isNotEmpty())
        <table class="data">
            <thead><tr><th>Tanggal</th><th>Kelas</th><th>Prestasi</th><th>Tingkat</th></tr></thead>
            <tbody>
            @foreach ($prestasi as $p)
                <tr><td>{{ $p->tanggal->translatedFormat('d F Y') }}</td><td>{{ $p->kelas->nama }}</td><td>{{ $p->uraian }}</td><td>{{ $p->tingkat }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($siswa->status !== 'aktif')
        <table class="data">
            <thead><tr><th>Keterangan keluar</th></tr></thead>
            <tbody><tr><td>
                {{ \App\Models\Siswa::STATUS[$siswa->status] }}.
                @if ($pindah)
                    Pindah ke {{ $pindah->pihak }} dengan alasan {{ $pindah->keperluan }}, surat nomor {{ $pindah->nomor_surat }} tanggal {{ $pindah->tanggal->translatedFormat('d F Y') }}.
                @endif
            </td></tr></tbody>
        </table>
    @endif
    <p class="redup">Dicetak {{ today()->translatedFormat('d F Y') }}. Nilai "-" berarti komponen nilai belum lengkap.</p>
</x-cetak>
