@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout :title="'Kelas '.($tahun?->nama ?? '')">
    <form class="kartu baris">
        <x-select name="tahun_ajaran_id" label="Tahun ajaran" :options="$semuaTahun" :value="$tahun?->id" />
        <button class="lunak">Tampilkan</button>
    </form>
    <div class="kartu gulir"><table>
        <thead><tr><th>Kelas</th><th>Tingkat</th><th>Wali kelas</th><th>Siswa</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $k)
            <tr><td>{{ $k->nama }}</td><td>{{ $k->tingkat }}</td><td>{{ $k->wali?->nama ?? '-' }}</td><td>{{ $k->siswa_count }}</td>
                <td><div class="aksi"><a href="{{ route('kelas.show', $k) }}">{{ $admin ? 'Kelola' : 'Lihat' }}</a>
                    @if ($admin && $k->siswa_count === 0)
                        <form method="post" action="{{ route('kelas.destroy', $k) }}" data-konfirmasi="Hapus kelas {{ $k->nama }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form>
                    @endif
                </div></td></tr>
        @empty
            <tr><td colspan="5">Belum ada kelas untuk tahun ajaran ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if ($admin && $tahun)
        <form class="kartu" method="post" action="{{ route('kelas.store') }}">
            @csrf
            <input type="hidden" name="tahun_ajaran_id" value="{{ $tahun->id }}">
            <h2>Tambah kelas {{ $tahun->nama }}</h2>
            <div class="grid">
                <x-input name="nama" label="Nama kelas" placeholder="1A" required maxlength="20" />
                <x-select name="tingkat" label="Tingkat" :options="array_combine(range(1, 6), range(1, 6))" />
                <x-select name="wali_guru_id" label="Wali kelas" :options="$guru" kosong="Pilih guru" required />
            </div>
            <p><button>Tambah kelas</button></p>
        </form>
    @endif
</x-layout>
