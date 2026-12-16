<x-layout title="Akun Staf">
    <p>Halaman ini untuk akun admin dan kepala sekolah. Akun guru dan siswa dibuat dari menu Guru, Siswa, atau Kelas.</p>
    <div class="kartu gulir"><table>
        <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr><td>{{ $u->name }}</td><td>{{ $u->username }}</td><td>{{ $u->role->label() }}</td><td><span class="lencana {{ $u->aktif ? 'ok' : '' }}">{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td>
                    @if ($u->is(auth()->user()))
                        Akun Anda
                    @else
                        <div class="aksi">
                            <form method="post" action="{{ route('akun.reset', $u) }}" data-konfirmasi="Reset password {{ $u->name }}?">@csrf @method('put') <button class="lunak kecil">Reset password</button></form>
                            <form method="post" action="{{ route('akun.toggle', $u) }}">@csrf @method('put') <button class="lunak kecil">{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                        </div>
                    @endif
                </td></tr>
        @endforeach
        </tbody>
    </table></div>
    <form class="kartu" method="post" action="{{ route('akun.store') }}">
        @csrf
        <h2>Tambah akun</h2>
        <div class="grid">
            <x-input name="name" label="Nama" required />
            <x-input name="username" label="Username" required maxlength="50" autocomplete="off" />
            <x-select name="role" label="Peran" :options="['admin' => 'Admin/Tata Usaha', 'kepsek' => 'Kepala Sekolah']" />
        </div>
        <p><button>Buat akun</button></p>
    </form>
</x-layout>
