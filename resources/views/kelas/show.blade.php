@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
@php($pengajar = $kelas->pengajaran->pluck('guru_id', 'mapel_id'))
<x-layout :title="'Kelas '.$kelas->nama.' ('.$kelas->tahunAjaran->nama.')'">
    <section class="kartu">
        <div class="judul"><h2>Siswa ({{ $kelas->siswa->count() }})</h2>
            @if ($admin)
                <a class="tombol lunak kecil" href="{{ route('kelas.kartu', $kelas) }}" target="_blank">Cetak kartu pelajar</a>
                <form method="post" action="{{ route('kelas.akun', $kelas) }}">@csrf <button class="lunak kecil">Buat akun untuk siswa yang belum punya</button></form>
                @if ($kelas->tingkat === 6)
                    <form method="post" action="{{ route('kelas.lulus', $kelas) }}" data-konfirmasi="Luluskan semua siswa aktif di {{ $kelas->nama }}? Akun login mereka ikut dinonaktifkan. Siswa yang tidak lulus harus dikeluarkan dari kelas dulu.">@csrf <button class="lunak kecil">Luluskan semua siswa</button></form>
                @endif
            @endif
        </div>
        <div class="gulir"><table>
            <thead><tr><th>No</th><th>NIS</th><th>Nama</th><th>L/P</th><th>Akun</th><th></th></tr></thead>
            <tbody>
            @forelse ($kelas->siswa as $s)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $s->nis }}</td><td>{{ $s->nama }} {{ $s->status === 'aktif' ? '' : "({$s->status})" }}</td><td>{{ $s->jenis_kelamin }}</td><td>{{ $s->user ? 'Ada' : 'Belum' }}</td>
                    <td>
                        @if ($admin)
                            <form method="post" action="{{ route('kelas.siswa.destroy', [$kelas, $s]) }}" data-konfirmasi="Keluarkan {{ $s->nama }} dari kelas ini?">@csrf @method('delete') <button class="merah kecil">Keluarkan</button></form>
                        @endif
                    </td></tr>
            @empty
                <tr><td colspan="6">Belum ada siswa.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    @if ($admin)
        <section class="kartu"><h2>Tambah siswa</h2>
            <p class="redup">Berisi siswa aktif yang belum punya kelas pada {{ $kelas->tahunAjaran->nama }}. Untuk kenaikan kelas, pilih kelas asalnya; siswa yang tinggal kelas menurut rapor tidak ikut "Pilih semua".</p>
            <form class="baris">
                <x-select name="asal" label="Kelas asal" :options="$kelasAsal" :value="request('asal')" kosong="Semua" />
                <button class="lunak">Saring</button>
            </form>
            @if ($calon->isEmpty())
                <p>Tidak ada siswa yang bisa ditambahkan.</p>
            @else
                <form method="post" action="{{ route('kelas.siswa.store', $kelas) }}">
                    @csrf
                    <p><label class="cek"><input type="checkbox" onchange="this.form.querySelectorAll('.calon').forEach(c => c.checked = this.checked)"> Pilih semua ({{ $calon->count() }})</label></p>
                    <div class="pilihan">
                        @foreach ($calon as $s)
                            @if ($tinggal->contains($s->id))
                                <label class="cek"><input type="checkbox" name="siswa_id[]" value="{{ $s->id }}"> {{ $s->nama }} ({{ $s->nis }}) <span class="lencana awas">Tinggal kelas</span></label>
                            @else
                                <label class="cek"><input class="calon" type="checkbox" name="siswa_id[]" value="{{ $s->id }}"> {{ $s->nama }} ({{ $s->nis }})</label>
                            @endif
                        @endforeach
                    </div>
                    <button>Tambahkan ke {{ $kelas->nama }}</button>
                </form>
            @endif
        </section>
    @endif
    <form class="kartu" method="post" action="{{ route('kelas.update', $kelas) }}">
        @csrf
        @method('put')
        <h2>Pengaturan kelas dan guru mapel</h2>
        <p class="redup">Mapel yang diubah menjadi "Tidak diajarkan" ikut hilang dari jadwal kelas ini.</p>
        <fieldset @disabled(! $admin)>
            <div class="grid">
                <x-input name="nama" label="Nama kelas" :value="$kelas->nama" required maxlength="20" />
                <x-select name="tingkat" label="Tingkat" :options="array_combine(range(1, 6), range(1, 6))" :value="$kelas->tingkat" />
                <x-select name="wali_guru_id" label="Wali kelas" :options="$guru" :value="$kelas->wali_guru_id" kosong="Pilih guru" required />
                @foreach ($mapel as $m)
                    <div><label for="guru-{{ $m->id }}">{{ $m->nama }}</label>
                        <select id="guru-{{ $m->id }}" name="guru[{{ $m->id }}]">
                            <option value="">Tidak diajarkan</option>
                            @foreach ($guru as $id => $nama)
                                <option value="{{ $id }}" @selected((int) old("guru.{$m->id}", $pengajar[$m->id] ?? 0) === $id)>{{ $nama }}</option>
                            @endforeach
                        </select></div>
                @endforeach
            </div>
            @if ($admin)
                <p><button>Simpan pengaturan</button></p>
            @endif
        </fieldset>
    </form>
</x-layout>
