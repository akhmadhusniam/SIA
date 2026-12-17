@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout title="Siswa">
    <x-slot:aksi>
        @if ($admin)
            <a class="tombol lunak" href="{{ route('siswa.impor') }}">Impor Excel</a>
            <a class="tombol" href="{{ route('siswa.create') }}">Tambah siswa</a>
        @endif
    </x-slot:aksi>
    <form class="kartu baris">
        <x-input name="q" label="Cari nama atau NIS" type="search" :value="request('q')" />
        <x-select name="status" label="Status" :options="\App\Models\Siswa::STATUS" :value="request('status', 'aktif')" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <div class="kartu"><div class="gulir"><table>
        <thead><tr><th>NIS</th><th>Nama</th><th>L/P</th><th>Kelas</th><th>Wali</th><th>Akun</th><th></th></tr></thead>
        <tbody>
        @forelse ($siswa as $s)
            <tr>
                <td>{{ $s->nis }}</td><td>{{ $s->nama }}</td><td>{{ $s->jenis_kelamin }}</td><td>{{ $s->kelas->first()?->nama ?? '-' }}</td>
                <td>{{ $s->nama_wali }}<br><small class="redup">{{ $s->telepon_wali }}</small></td>
                <td>{{ $s->user ? 'Ada' : 'Belum' }}</td>
                <td>
                    @if (! $admin)
                        <a href="{{ route('siswa.induk', $s) }}">Buku induk</a>
                    @else
                        <div class="aksi">
                            <a href="{{ route('siswa.edit', $s) }}">Ubah</a>
                            <a href="{{ route('siswa.induk', $s) }}">Buku induk</a>
                            @if ($s->status === 'aktif')
                                <a href="{{ route('surat.keterangan', $s) }}">Surat keterangan</a>
                                <a href="{{ route('surat.pindah', $s) }}">Surat pindah</a>
                                <a href="{{ route('surat.pindah-masuk', $s) }}">Surat pindah masuk</a>
                            @endif
                            <form method="post" action="{{ route('siswa.akun', $s) }}" @if ($s->user) data-konfirmasi="Reset password {{ $s->nama }}?" @endif>@csrf <button class="lunak kecil">{{ $s->user ? 'Reset password' : 'Buat akun' }}</button></form>
                            <form method="post" action="{{ route('siswa.destroy', $s) }}" data-konfirmasi="Hapus {{ $s->nama }}? Untuk siswa yang lulus atau pindah, ubah statusnya saja.">@csrf @method('delete') <button class="merah kecil">Hapus</button></form>
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Tidak ada siswa yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table></div>{{ $siswa->links() }}</div>
</x-layout>
