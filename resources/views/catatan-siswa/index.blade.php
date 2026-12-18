<x-layout title="Catatan Prestasi dan Pelanggaran">
    @if (! $kelas)
        <p class="kartu">Belum ada kelas yang bisa ditampilkan.</p>
    @else
        <form class="kartu baris">
            <x-pilih-kelas :daftar="$daftarKelas" :kelas="$kelas" />
            <x-select name="jenis" label="Jenis" :options="\App\Models\CatatanSiswa::JENIS" :value="request('jenis')" kosong="Semua" />
            <button class="lunak">Tampilkan</button>
        </form>
        @can('catat-siswa', $kelas)
            <form class="kartu" method="post" action="{{ route('catatan-siswa.store', $kelas) }}">
                @csrf
                <h2>Catat untuk kelas {{ $kelas->nama }}</h2>
                <div class="grid">
                    <x-select name="siswa_id" label="Siswa" :options="$kelas->siswa->pluck('nama', 'id')" kosong="Pilih siswa" required />
                    <x-select name="jenis" label="Jenis" :options="\App\Models\CatatanSiswa::JENIS" />
                    <x-input name="tanggal" label="Tanggal" type="date" :value="today()->toDateString()" max="{{ today()->toDateString() }}" required />
                    <x-input name="uraian" label="Uraian" required maxlength="255" placeholder="Juara 2 lomba mewarnai" />
                    <div class="hanya-prestasi"><x-select name="tingkat" label="Tingkat" :options="array_combine(\App\Models\CatatanSiswa::TINGKAT, \App\Models\CatatanSiswa::TINGKAT)" /></div>
                    <div class="hanya-pelanggaran"><x-input name="tindak_lanjut" label="Tindak lanjut (opsional)" maxlength="255" placeholder="Dinasihati, orang tua dihubungi" /></div>
                </div>
                <p><button>Simpan</button></p>
            </form>
        @endcan
        <div class="kartu"><div class="gulir"><table>
            <thead><tr><th>Tanggal</th><th>Nama</th><th>Jenis</th><th>Uraian</th><th>Dicatat oleh</th><th></th></tr></thead>
            <tbody>
            @forelse ($catatan as $c)
                <tr><td>{{ $c->tanggal->translatedFormat('d M Y') }}</td><td>{{ $c->siswa->nama }}</td>
                    <td><span class="lencana {{ $c->jenis === 'prestasi' ? 'ok' : 'awas' }}">{{ \App\Models\CatatanSiswa::JENIS[$c->jenis] }}</span></td>
                    <td>{{ $c->uraian }}<br><small class="redup">{{ $c->jenis === 'prestasi' ? "Tingkat {$c->tingkat}" : $c->tindak_lanjut }}</small></td>
                    <td>{{ $c->petugas->name }}</td>
                    <td>@can('hapus-catatan-siswa', $c)
                        <form method="post" action="{{ route('catatan-siswa.destroy', $c) }}" data-konfirmasi="Hapus catatan {{ $c->siswa->nama }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form>
                    @endcan</td></tr>
            @empty
                <tr><td colspan="6">Belum ada catatan untuk kelas ini.</td></tr>
            @endforelse
            </tbody>
        </table></div>{{ $catatan->links() }}</div>
    @endif
</x-layout>
