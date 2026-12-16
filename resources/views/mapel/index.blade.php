<x-layout title="Mata Pelajaran">
    <form class="kartu" method="post" action="{{ $mapel ? route('mapel.update', $mapel) : route('mapel.store') }}">
        @csrf
        @if ($mapel)
            @method('put')
        @endif
        <h2>{{ $mapel ? "Ubah {$mapel->nama}" : 'Tambah mata pelajaran' }}</h2>
        <div class="grid">
            <x-input name="kode" label="Kode" :value="$mapel?->kode" required maxlength="10" />
            <x-input name="nama" label="Nama" :value="$mapel?->nama" required />
            <x-input name="kkm" label="KKM/KKTP" type="number" min="0" max="100" :value="$mapel?->kkm ?? 70" required />
            <x-input name="urutan" label="Urutan di rapor" type="number" min="1" max="99" :value="$mapel?->urutan ?? $daftar->count() + 1" required />
        </div>
        <p class="aksi"><button>Simpan</button>
            @if ($mapel)
                <a class="tombol lunak" href="{{ route('mapel.index') }}">Batal</a>
            @endif
        </p>
    </form>
    <div class="kartu gulir"><table>
        <thead><tr><th>Urutan</th><th>Kode</th><th>Nama</th><th>KKM</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $m)
            <tr><td>{{ $m->urutan }}</td><td>{{ $m->kode }}</td><td>{{ $m->nama }}</td><td>{{ $m->kkm }}</td>
                <td><div class="aksi"><a href="{{ route('mapel.edit', $m) }}">Ubah</a>
                    <form method="post" action="{{ route('mapel.destroy', $m) }}" data-konfirmasi="Hapus {{ $m->nama }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form></div></td></tr>
        @empty
            <tr><td colspan="5">Belum ada mata pelajaran.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</x-layout>
