@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout :title="$guru->nama">
    <x-slot:aksi>
        @if ($admin)
            <a class="tombol" href="{{ route('guru.edit', $guru) }}">Ubah data</a>
        @endif
    </x-slot:aksi>
    <p class="sapa">NIP {{ $guru->nip ?? '-' }} · {{ $guru->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} ·
        <span class="lencana {{ $guru->aktif ? 'ok' : '' }}">{{ $guru->aktif ? 'Aktif' : 'Nonaktif' }}</span>
        @if ($waliKelas->isNotEmpty()) · Wali kelas {{ $waliKelas->join(', ') }} @endif
        · Telepon {{ $guru->telepon ?? '-' }}
        @if ($wa = \App\Support\WhatsApp::tautan($guru->telepon, "Yth. Bapak/Ibu {$guru->nama},\n\n"))
            <a class="tombol lunak kecil" href="{{ $wa }}" target="_blank" rel="noopener">Hubungi via WA</a>
        @endif
        · Akun {{ $guru->user ? "ada ({$guru->user->username})" : 'belum dibuat' }}</p>

    <section class="kartu"><h2>Mengajar di tahun ajaran aktif</h2>
        @if ($pengajaran->isEmpty())
            <p class="redup">Belum mengajar mata pelajaran apa pun di tahun ajaran aktif.</p>
        @else
            <div class="gulir"><table>
                <thead><tr><th>Kelas</th><th>Mata pelajaran</th><th class="angka">Jam per minggu</th></tr></thead>
                <tbody>
                @foreach ($pengajaran as $p)
                    <tr><td>{{ $p->kelas->nama }}</td><td>{{ $p->mapel->nama }}</td><td class="angka">{{ $p->jadwal_count }}</td></tr>
                @endforeach
                </tbody>
                <tfoot><tr><th colspan="2">Total</th><th class="angka">{{ $pengajaran->sum('jadwal_count') }}</th></tr></tfoot>
            </table></div>
        @endif
    </section>

    <div class="dua">
        <section class="kartu"><h2>Kehadiran {{ $bulan->translatedFormat('F Y') }}</h2>
            <dl class="ringkas">
                @foreach (\App\Models\AbsensiGuru::STATUS as $kode => $label)
                    <div><dt>{{ $label }}</dt><dd>{{ $kehadiran[$kode] ?? 0 }} hari</dd></div>
                @endforeach
            </dl>
            <p><a href="{{ route('absensi-guru.rekap') }}">Rekap absensi guru</a></p>
        </section>
        <section class="kartu"><h2>Jurnal mengajar {{ $bulan->translatedFormat('F Y') }}</h2>
            @if ($jurnal)
                <dl class="ringkas">
                    <div><dt>Pertemuan sampai hari ini</dt><dd>{{ $jurnal['wajib'] }}</dd></div>
                    <div><dt>Berjurnal</dt><dd>{{ $jurnal['terisi'] }}</dd></div>
                    <div><dt>Keterisian</dt><dd><span class="lencana {{ $jurnal['terisi'] === $jurnal['wajib'] ? 'ok' : 'awas' }}">{{ floor($jurnal['terisi'] / $jurnal['wajib'] * 100) }}%</span></dd></div>
                </dl>
            @else
                <p class="redup">Belum ada pertemuan terjadwal bulan ini.</p>
            @endif
            <p><a href="{{ route('jurnal.index', ['guru_id' => $guru->id, 'bulan' => $bulan->format('Y-m')]) }}">Lihat jurnal</a></p>
        </section>
    </div>

    @if ($admin)
        <section class="kartu"><h2>Tindakan lain</h2>
            <div class="aksi">
                <form method="post" action="{{ route('guru.akun', $guru) }}" @if ($guru->user) data-konfirmasi="Reset password {{ $guru->nama }}?" @endif>@csrf <button class="lunak">{{ $guru->user ? 'Reset password akun' : 'Buat akun' }}</button></form>
                <form method="post" action="{{ route('guru.destroy', $guru) }}" data-konfirmasi="Hapus {{ $guru->nama }}? Untuk guru yang berhenti, ubah statusnya saja.">@csrf @method('delete') <button class="merah">Hapus guru</button></form>
            </div>
        </section>
    @endif
</x-layout>
