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
                <td>{{ $g->nip ?? '-' }}</td><td><a href="{{ route('guru.show', $g) }}">{{ $g->nama }}</a></td><td>{{ $g->jenis_kelamin }}</td><td>{{ $g->telepon ?? '-' }}</td>
                <td><span class="lencana {{ $g->aktif ? 'ok' : '' }}">{{ $g->aktif ? 'Aktif' : 'Nonaktif' }}</span></td><td>{{ $g->user?->username ?? 'Belum ada akun' }}</td>
                <td><div class="aksi">
                    <a href="{{ route('guru.show', $g) }}">Profil</a>
                    @if ($admin)
                        <a href="{{ route('guru.edit', $g) }}">Ubah</a>
                    @endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada guru.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</x-layout>
