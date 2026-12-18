@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout :title="$siswa->nama">
    <x-slot:aksi>
        @if ($admin)
            <a class="tombol" href="{{ route('siswa.edit', $siswa) }}">Ubah data</a>
        @endif
        <a class="tombol lunak" href="{{ route('siswa.induk', $siswa) }}">Buku induk</a>
    </x-slot:aksi>
    <p class="sapa">NIS {{ $siswa->nis }} · NISN {{ $siswa->nisn ?? '-' }} ·
        <span class="lencana {{ $siswa->status === 'aktif' ? 'ok' : '' }}">{{ \App\Models\Siswa::STATUS[$siswa->status] }}</span>
        @if ($kelas) · Kelas {{ $kelas->nama }}, wali kelas {{ $kelas->wali?->nama ?? '-' }} @endif</p>

    <div class="dua">
        <section class="kartu"><h2>Identitas</h2>
            <table>
                <tr><th>Jenis kelamin</th><td>{{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                <tr><th>Tempat, tanggal lahir</th><td>{{ $siswa->tempat_lahir }}, {{ $siswa->tanggal_lahir->translatedFormat('d F Y') }}</td></tr>
                <tr><th>Agama</th><td>{{ $siswa->agama ?? '-' }}</td></tr>
                <tr><th>Alamat</th><td>{{ $siswa->alamat }}</td></tr>
                <tr><th>Akun</th><td>{{ $siswa->user ? "Ada ({$siswa->user->username})" : 'Belum dibuat' }}</td></tr>
            </table>
        </section>
        <section class="kartu"><h2>Orang tua/wali</h2>
            <table>
                <tr><th>Ayah</th><td>{{ $siswa->nama_ayah ?? '-' }}<br><small class="redup">{{ $siswa->pekerjaan_ayah }}</small></td></tr>
                <tr><th>Ibu</th><td>{{ $siswa->nama_ibu ?? '-' }}<br><small class="redup">{{ $siswa->pekerjaan_ibu }}</small></td></tr>
                <tr><th>Wali yang dihubungi</th><td>{{ $siswa->nama_wali }}</td></tr>
                <tr><th>Telepon</th><td>{{ $siswa->telepon_wali ?? '-' }}
                    @if ($wa = $siswa->tautanWhatsapp("Yth. Bapak/Ibu {$siswa->nama_wali},\n\n"))
                        <a class="tombol lunak kecil" href="{{ $wa }}" target="_blank" rel="noopener">Hubungi via WA</a>
                    @endif
                </td></tr>
            </table>
        </section>
    </div>

    <section class="kartu"><h2>Absensi {{ $tahun ? "semester {$tahun->semester_aktif} tahun ajaran {$tahun->nama}" : '' }}</h2>
        @if ($kelas)
            <dl class="ringkas">
                @foreach (\App\Models\Absensi::STATUS as $kode => $label)
                    <div><dt>{{ $label }}</dt><dd>{{ $absensi[$kode] ?? 0 }} hari</dd></div>
                @endforeach
            </dl>
            <p><a href="{{ route('absensi.rekap', ['kelas_id' => $kelas->id]) }}">Rekap absensi kelas {{ $kelas->nama }}</a></p>
        @else
            <p class="redup">Tidak terdaftar di kelas pada tahun ajaran aktif.</p>
        @endif
    </section>

    <section class="kartu"><h2>Tagihan belum lunas</h2>
        @if ($tagihan->isEmpty())
            <p class="redup">Tidak ada tagihan yang belum lunas.</p>
        @else
            <div class="gulir"><table>
                <thead><tr><th>Tagihan</th><th>Jatuh tempo</th><th class="angka">Sisa</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @foreach ($tagihan as $t)
                    <tr><td>{{ $t->jenis }} {{ $t->periode }}</td><td>{{ $t->jatuh_tempo->translatedFormat('d M Y') }}</td><td class="angka">@rupiah($t->sisa)</td>
                        <td>@if ($t->jatuh_tempo->lt(today()))<span class="lencana awas">Menunggak</span>@else<span class="lencana">Belum lunas</span>@endif</td>
                        <td><div class="aksi"><a href="{{ route('tagihan.show', $t->id) }}">Rincian</a>
                            @if ($admin && ($wa = $t->tautanWhatsapp()))
                                <a class="tombol lunak kecil" href="{{ $wa }}" target="_blank" rel="noopener">Ingatkan via WA</a>
                            @endif
                        </div></td></tr>
                @endforeach
                </tbody>
                <tfoot><tr><th colspan="2">Total</th><th class="angka">@rupiah($tagihan->sum('sisa'))</th><th colspan="2"></th></tr></tfoot>
            </table></div>
            @if ($admin && $tagihan->count() > 1 && ($wa = \App\Models\Tagihan::tautanWhatsappGabungan($siswa, $tagihan)))
                <p><a class="tombol lunak" href="{{ $wa }}" target="_blank" rel="noopener">Ingatkan semua tagihan via WA</a>
                    <small class="redup">Satu pesan berisi {{ $tagihan->count() }} tagihan dan totalnya.</small></p>
            @endif
        @endif
    </section>

    <section class="kartu"><h2>Tabungan</h2>
        <p>Saldo <strong>@rupiah($saldoTabungan)</strong> · <a href="{{ route('tabungan.show', $siswa) }}">Buka buku tabungan</a></p>
    </section>

    <section class="kartu"><h2>Prestasi dan pelanggaran</h2>
        @if ($catatanSiswa->isEmpty())
            <p class="redup">Belum ada catatan.</p>
        @else
            <div class="gulir"><table>
                <thead><tr><th>Tanggal</th><th>Kelas</th><th>Jenis</th><th>Uraian</th></tr></thead>
                <tbody>
                @foreach ($catatanSiswa as $c)
                    <tr><td>{{ $c->tanggal->translatedFormat('d M Y') }}</td><td>{{ $c->kelas->nama }} <small class="redup">{{ $c->kelas->tahunAjaran->nama }}</small></td>
                        <td><span class="lencana {{ $c->jenis === 'prestasi' ? 'ok' : 'awas' }}">{{ \App\Models\CatatanSiswa::JENIS[$c->jenis] }}</span></td>
                        <td>{{ $c->uraian }}<br><small class="redup">{{ $c->jenis === 'prestasi' ? "Tingkat {$c->tingkat}" : $c->tindak_lanjut }}</small></td></tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
        @if ($kelas)
            <p><a href="{{ route('catatan-siswa.index', ['kelas_id' => $kelas->id]) }}">Catatan kelas {{ $kelas->nama }}</a></p>
        @endif
    </section>

    @if ($admin)
        <section class="kartu"><h2>Tindakan lain</h2>
            <div class="aksi">
                @if ($siswa->status === 'aktif')
                    <a class="tombol lunak" href="{{ route('surat.keterangan', $siswa) }}">Surat keterangan</a>
                    <a class="tombol lunak" href="{{ route('surat.pindah', $siswa) }}">Surat pindah</a>
                    <a class="tombol lunak" href="{{ route('surat.pindah-masuk', $siswa) }}">Surat pindah masuk</a>
                    @if ($kelas)
                        <a class="tombol lunak" href="{{ route('kelas.kartu', [$kelas, 'siswa_id' => $siswa->id]) }}" target="_blank">Kartu pelajar</a>
                    @endif
                @endif
                <form method="post" action="{{ route('siswa.akun', $siswa) }}" @if ($siswa->user) data-konfirmasi="Reset password {{ $siswa->nama }}?" @endif>@csrf <button class="lunak">{{ $siswa->user ? 'Reset password akun' : 'Buat akun' }}</button></form>
                <form method="post" action="{{ route('siswa.destroy', $siswa) }}" data-konfirmasi="Hapus {{ $siswa->nama }}? Untuk siswa yang lulus atau pindah, ubah statusnya saja.">@csrf @method('delete') <button class="merah">Hapus siswa</button></form>
            </div>
        </section>
    @endif
</x-layout>
