<x-layout title="Pengumuman">
    <form class="kartu" method="post" action="{{ $pengumuman ? route('pengumuman.update', $pengumuman) : route('pengumuman.store') }}">
        @csrf
        @if ($pengumuman)
            @method('put')
        @endif
        <h2>{{ $pengumuman ? "Ubah {$pengumuman->judul}" : 'Tulis pengumuman' }}</h2>
        <p class="redup">{{ \App\Models\Pengumuman::DI_BERANDA }} pengumuman terbaru tampil di Beranda semua pengguna, termasuk guru dan siswa/orang tua.</p>
        <x-input name="judul" label="Judul" :value="$pengumuman?->judul" required maxlength="150" />
        <p><label for="isi">Isi</label>
            <textarea id="isi" name="isi" rows="5" maxlength="2000" required @error('isi') aria-invalid="true" @enderror>{{ old('isi', $pengumuman?->isi) }}</textarea>
            @error('isi') <small class="galat">{{ $message }}</small> @enderror</p>
        <p class="aksi"><button>{{ $pengumuman ? 'Simpan' : 'Terbitkan' }}</button>
            @if ($pengumuman)
                <a class="tombol lunak" href="{{ route('pengumuman.index') }}">Batal</a>
            @endif
        </p>
    </form>
    <div class="kartu gulir"><table>
        <thead><tr><th>Tanggal</th><th>Judul</th><th>Isi</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $p)
            <tr><td>{{ $p->created_at->translatedFormat('d M Y') }}</td><td>{{ $p->judul }}</td><td>{{ Str::limit($p->isi, 120) }}</td>
                <td><div class="aksi"><a href="{{ route('pengumuman.edit', $p) }}">Ubah</a>
                    <form method="post" action="{{ route('pengumuman.destroy', $p) }}" data-konfirmasi="Hapus pengumuman {{ $p->judul }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form></div></td></tr>
        @empty
            <tr><td colspan="4">Belum ada pengumuman.</td></tr>
        @endforelse
        </tbody>
    </table>{{ $daftar->links() }}</div>
</x-layout>
