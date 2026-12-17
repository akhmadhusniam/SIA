<x-layout title="Hari Libur">
    <form class="kartu" method="post" action="{{ route('hari-libur.store') }}">
        @csrf
        <h2>Catat hari libur</h2>
        <p class="redup">Pada hari libur, Beranda tidak mengingatkan absensi siswa dan guru yang belum diisi. Untuk libur satu hari, isi tanggal mulai dan selesai yang sama.</p>
        <div class="grid">
            <x-input name="mulai" label="Mulai" type="date" required />
            <x-input name="selesai" label="Selesai" type="date" required />
            <x-input name="keterangan" label="Keterangan" required maxlength="150" placeholder="Libur semester 1" />
            <div><button>Simpan</button></div>
        </div>
    </form>
    <div class="kartu gulir"><table>
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $l)
            <tr><td>{{ $l->mulai->translatedFormat('d M Y') }}{{ $l->selesai->eq($l->mulai) ? '' : ' s.d. '.$l->selesai->translatedFormat('d M Y') }}</td><td>{{ $l->keterangan }}</td>
                <td><form method="post" action="{{ route('hari-libur.destroy', $l) }}" data-konfirmasi="Hapus hari libur {{ $l->keterangan }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form></td></tr>
        @empty
            <tr><td colspan="3">Belum ada hari libur yang dicatat.</td></tr>
        @endforelse
        </tbody>
    </table>{{ $daftar->links() }}</div>
</x-layout>
