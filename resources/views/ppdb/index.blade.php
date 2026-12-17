@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout title="Penerimaan Siswa Baru">
    <section class="kartu">
        <h2>Pendaftaran online: {{ $dibuka ? "dibuka untuk {$dibuka->nama}" : 'ditutup' }}</h2>
        <p>Alamat formulir untuk orang tua: <a href="{{ route('ppdb.daftar') }}">{{ route('ppdb.daftar') }}</a></p>
        @if ($admin)
            <form class="baris" method="post" action="{{ route('ppdb.buka') }}">
                @csrf
                @method('put')
                <x-select name="tahun_dibuka" label="Terima pendaftaran untuk" :options="$semuaTahun" :value="$dibuka?->id" kosong="Tutup pendaftaran" />
                <button class="lunak">Simpan</button>
            </form>
        @endif
    </section>
    <form class="kartu baris">
        <x-select name="tahun_ajaran_id" label="Tahun ajaran" :options="$semuaTahun" :value="$tahunId" />
        <x-select name="status" label="Status" :options="\App\Models\Pendaftar::STATUS" :value="request('status')" kosong="Semua" />
        <x-input name="q" label="Cari nama" type="search" :value="request('q')" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <div class="kartu">
        <dl class="ringkas">
            @foreach (\App\Models\Pendaftar::STATUS as $kode => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $jumlah[$kode] ?? 0 }}</dd></div>
            @endforeach
        </dl>
        <div class="gulir"><table>
            <thead><tr><th>Nomor</th><th>Nama</th><th>L/P</th><th>Lahir</th><th>Wali</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($pendaftar as $p)
                <tr>
                    <td>{{ $p->nomor }}</td>
                    <td><details><summary>{{ $p->nama }}</summary>
                        {{ $p->alamat }}<br>Agama: {{ $p->agama ?? '-' }}<br>Ayah: {{ $p->nama_ayah ?? '-' }} ({{ $p->pekerjaan_ayah ?? '-' }}), ibu: {{ $p->nama_ibu ?? '-' }} ({{ $p->pekerjaan_ibu ?? '-' }})<br>Asal: {{ $p->asal_sekolah ?? '-' }}<br>NISN: {{ $p->nisn ?? '-' }}<br>Daftar: {{ $p->created_at->translatedFormat('d M Y H:i') }}</details>
                        @foreach (\App\Models\Pendaftar::BERKAS as $kolom => $label)
                            @if ($p->$kolom)
                                <small><a href="{{ route('ppdb.berkas', [$p, $kolom]) }}" target="_blank">{{ $label }}</a></small>
                            @endif
                        @endforeach</td>
                    <td>{{ $p->jenis_kelamin }}</td><td>{{ $p->tempat_lahir }}, {{ $p->tanggal_lahir->translatedFormat('d M Y') }}</td>
                    <td>{{ $p->nama_wali }}<br><small class="redup">{{ $p->telepon_wali }}</small></td>
                    <td><span class="lencana {{ ['diterima' => 'ok', 'ditolak' => 'awas'][$p->status] ?? '' }}">{{ $p->siswa ? "Siswa, NIS {$p->siswa->nis}" : \App\Models\Pendaftar::STATUS[$p->status] }}</span></td>
                    <td>
                        @if ($admin && ! $p->siswa_id)
                            <div class="aksi">
                                @foreach (['baru' => ['diterima' => 'Terima', 'ditolak' => 'Tolak'], 'diterima' => ['baru' => 'Batal terima'], 'ditolak' => ['baru' => 'Batal tolak']][$p->status] as $status => $label)
                                    <form method="post" action="{{ route('ppdb.update', $p) }}">@csrf @method('put') <input type="hidden" name="status" value="{{ $status }}"><button class="lunak kecil">{{ $label }}</button></form>
                                @endforeach
                                @if ($p->status === 'diterima')
                                    <form class="aksi" method="post" action="{{ route('ppdb.daftar-ulang', $p) }}">@csrf <input name="nis" aria-label="NIS untuk {{ $p->nama }}" placeholder="NIS" required maxlength="20" style="width: 7rem"><button class="kecil">Jadikan siswa</button></form>
                                @else
                                    <form method="post" action="{{ route('ppdb.destroy', $p) }}" data-konfirmasi="Hapus pendaftaran {{ $p->nama }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada pendaftar yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table></div>{{ $pendaftar->links() }}
    </div>
</x-layout>
