@php
    $user = auth()->user();
    $admin = $user->role === \App\Enums\Role::Admin;
    $guru = $user->role === \App\Enums\Role::Guru;
    $lanjut = session('lanjut', []);
@endphp
<x-layout :title="$guru ? 'Jadwal Mengajar' : 'Jadwal Pelajaran '.$kelas?->nama">
    <x-slot:aksi><button class="lunak layar" onclick="print()">Cetak</button></x-slot:aksi>
    @if ($daftarKelas->isNotEmpty())
        <form class="kartu baris layar"><x-pilih-kelas :daftar="$daftarKelas" :kelas="$kelas ?? $daftarKelas->first()" /> <button class="lunak">Tampilkan</button></form>
    @endif
    @if (! $guru && ! $kelas)
        <p class="kartu">Belum ada kelas pada tahun ajaran aktif.</p>
    @else
        <div class="minggu">
            @foreach (\App\Models\Jadwal::HARI as $hari => $nama)
                <section class="kartu">
                    <h2>{{ $nama }}</h2>
                    <ul>
                        @forelse ($jadwal->get($hari, []) as $j)
                            <li>
                                <span class="redup">{{ $j->jam() }}</span><br>
                                <strong>{{ $j->pengajaran->mapel->nama }}</strong><br>
                                {{ $guru ? 'Kelas '.$j->pengajaran->kelas->nama : $j->pengajaran->guru->nama }}
                                @if ($admin)
                                    <form class="layar" method="post" action="{{ route('jadwal.destroy', $j) }}" data-konfirmasi="Hapus {{ $j->pengajaran->mapel->nama }}, {{ $nama }} {{ $j->jam() }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form>
                                @endif
                            </li>
                        @empty
                            <li class="redup">Kosong</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>
        @if ($admin && $pengajaran->isEmpty())
            <p class="kartu layar">Kelas ini belum punya guru mapel. <a href="{{ route('kelas.show', $kelas) }}">Atur dulu di halaman kelas.</a></p>
        @elseif ($admin)
            <form class="kartu layar" method="post" action="{{ route('jadwal.store', $kelas) }}">
                @csrf
                <h2>Tambah jadwal {{ $kelas->nama }}</h2>
                <p class="redup">Jam istirahat cukup dibiarkan kosong. Jadwal yang bentrok untuk kelas atau gurunya akan ditolak.</p>
                <div class="grid">
                    <x-select name="pengajaran_id" label="Mata pelajaran (guru)" :options="$pengajaran" />
                    <x-select name="hari" label="Hari" :options="\App\Models\Jadwal::HARI" :value="$lanjut['hari'] ?? 1" />
                    <x-input name="mulai" label="Jam mulai" type="time" :value="$lanjut['mulai'] ?? '07:00'" required />
                    <x-input name="selesai" label="Jam selesai" type="time" required />
                </div>
                <p><button>Tambah jadwal</button></p>
            </form>
        @endif
    @endif
</x-layout>
