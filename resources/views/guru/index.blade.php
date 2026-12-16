@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout title="Guru">
    <x-slot:aksi>
        @if ($admin)
            <a class="tombol" href="{{ route('guru.create') }}">Tambah guru</a>
        @endif
    </x-slot:aksi>
    <div class="kartu gulir"><table>
        <thead><tr><th>NIP</th><th>Nama</th><th>L/P</th><th>Telepon</th><th>Status</th><th>Username</th><th></th></tr></thead>
        <tbody>
        @forelse ($guru as $g)
            <tr>
                <td>{{ $g->nip ?? '-' }}</td><td>{{ $g->nama }}</td><td>{{ $g->jenis_kelamin }}</td><td>{{ $g->telepon ?? '-' }}</td>
                <td><span class="lencana {{ $g->aktif ? 'ok' : '' }}">{{ $g->aktif ? 'Aktif' : 'Nonaktif' }}</span></td><td>{{ $g->user?->username ?? 'Belum ada akun' }}</td>
                <td>
                    @if ($admin)
                        <div class="aksi">
                            <a href="{{ route('guru.edit', $g) }}">Ubah</a>
                            <form method="post" action="{{ route('guru.akun', $g) }}" @if ($g->user) data-konfirmasi="Reset password {{ $g->nama }}?" @endif>@csrf <button class="lunak kecil">{{ $g->user ? 'Reset password' : 'Buat akun' }}</button></form>
                            <form method="post" action="{{ route('guru.destroy', $g) }}" data-konfirmasi="Hapus {{ $g->nama }}? Untuk guru yang berhenti, ubah statusnya saja.">@csrf @method('delete') <button class="merah kecil">Hapus</button></form>
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada guru.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</x-layout>
