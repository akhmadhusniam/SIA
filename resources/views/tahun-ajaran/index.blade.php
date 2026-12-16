<x-layout title="Tahun Ajaran">
    <form class="kartu baris" method="post" action="{{ route('tahun-ajaran.store') }}">
        @csrf
        <x-input name="tahun_mulai" label="Tahun mulai (2026 berarti 2026/2027)" type="number" min="2000" max="2100" :value="($daftar->first()?->tahun_mulai ?? now()->year - 1) + 1" required />
        <button>Tambah</button>
    </form>
    <div class="kartu gulir"><table>
        <thead><tr><th>Tahun ajaran</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $t)
            <tr><td>{{ $t->nama }}</td>
                <td><span class="lencana {{ $t->aktif ? 'ok' : '' }}">{{ $t->aktif ? "Aktif, semester {$t->semester_aktif}" : 'Tidak aktif' }}</span></td>
                <td><div class="aksi">
                    @foreach ([1, 2] as $s)
                        @if (! $t->aktif || $t->semester_aktif !== $s)
                            <form method="post" action="{{ route('tahun-ajaran.aktif', $t) }}" data-konfirmasi="Aktifkan {{ $t->nama }} semester {{ $s }}? Guru tidak bisa lagi mengubah nilai semester lain.">@csrf @method('put') <input type="hidden" name="semester" value="{{ $s }}"><button class="lunak kecil">Aktifkan semester {{ $s }}</button></form>
                        @endif
                    @endforeach
                    @if (! $t->aktif)
                        <form method="post" action="{{ route('tahun-ajaran.destroy', $t) }}" data-konfirmasi="Hapus {{ $t->nama }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form>
                    @endif
                </div></td></tr>
        @empty
            <tr><td colspan="3">Belum ada tahun ajaran.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</x-layout>
