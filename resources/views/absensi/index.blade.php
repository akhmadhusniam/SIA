<x-layout title="Absensi Harian">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('absensi.rekap', ['kelas_id' => $kelas?->id]) }}">Rekap bulanan</a></x-slot:aksi>
    @if (! $kelas)
        <p class="kartu">Belum ada kelas yang bisa ditampilkan.</p>
    @else
        @php($boleh = Gate::allows('isi-absensi', $kelas))
        @php($berlaku = $izin->filter(fn ($i) => $i->status === 'disetujui')->keyBy('siswa_id'))
        @php($menunggu = $izin->where('status', 'menunggu'))
        <form class="kartu baris">
            <x-pilih-kelas :daftar="$daftarKelas" :kelas="$kelas" />
            <x-input name="tanggal" label="Tanggal" type="date" :value="$tanggal" max="{{ today()->toDateString() }}" />
            <button class="lunak">Tampilkan</button>
        </form>
        @if ($menunggu->isNotEmpty())
            <section class="kartu perhatian"><h2>Pengajuan izin dari orang tua</h2>
                <p class="redup">Jika disetujui, absensi Alpa pada tanggal tersebut berubah menjadi Sakit/Izin, dan tanggal yang belum diabsen langsung terisi di formulir di bawah.</p>
                <div class="gulir"><table>
                    <thead><tr><th>Nama</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($menunggu as $i)
                        <tr><td>{{ $i->siswa->nama }}</td><td>{{ \App\Models\Izin::JENIS[$i->jenis] }}</td><td>{{ $i->rentang() }}</td><td>{{ $i->alasan }}@if ($i->bukti)@can('lihat-izin', $i)<br><a href="{{ route('izin.bukti', $i) }}" target="_blank">Lihat bukti</a>@endcan @endif</td>
                            <td>@can('putus-izin', $i)
                                <form class="aksi" method="post" action="{{ route('izin.putus', $i) }}">@csrf @method('put')
                                    <input name="catatan" aria-label="Catatan untuk {{ $i->siswa->nama }}" placeholder="Catatan (opsional)" maxlength="255" style="width: 10rem">
                                    <button class="kecil" name="status" value="disetujui">Setujui</button>
                                    <button class="merah kecil" name="status" value="ditolak">Tolak</button></form>
                            @else
                                <span class="redup">Diputuskan wali kelas</span>
                            @endcan</td></tr>
                    @endforeach
                    </tbody>
                </table></div>
            </section>
        @endif
        <form class="kartu" method="post" action="{{ route('absensi.store', $kelas) }}">
            @csrf
            @method('put')
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
            <h2>{{ $kelas->nama }}, {{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</h2>
            @if ($libur)
                <p class="pesan">Hari libur: {{ $libur->keterangan }}. Absensi tidak perlu diisi.</p>
            @endif
            @if ($kelas->siswa->every(fn ($s) => $s->absensi->isEmpty()))
                <p class="redup">Absensi tanggal ini belum dicatat.{{ $boleh ? ' Semua siswa ditandai hadir; ubah yang tidak hadir lalu simpan.' : '' }}</p>
            @endif
            <fieldset @disabled(! $boleh)>
                <div class="gulir"><table>
                    <thead><tr><th>No</th><th>Nama</th><th>Status</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    @forelse ($kelas->siswa as $s)
                        @php($a = $s->absensi->first())
                        @php($iz = $berlaku->get($s->id))
                        <tr><td>{{ $loop->iteration }}</td><td>{{ $s->nama }}
                            @if ($boleh && $a?->status === 'A' && ($wa = $a->tautanWhatsapp($s, $kelas)))
                                <br><a class="tombol lunak kecil" href="{{ $wa }}" target="_blank" rel="noopener">Kabari wali via WA</a>
                            @endif
                            @if ($iz)
                                <br><span class="lencana">{{ \App\Models\Izin::JENIS[$iz->jenis] }} disetujui, dari orang tua</span>
                            @elseif ($menunggu->contains(fn ($i) => $i->siswa_id === $s->id && $i->berlakuPada($tanggal)))
                                <br><span class="lencana awas">Pengajuan izin menunggu</span>
                            @endif
                        </td>
                            <td><div class="status" role="radiogroup" aria-label="Status {{ $s->nama }}">
                                @foreach (\App\Models\Absensi::STATUS as $kode => $label)
                                    <label class="cek"><input type="radio" name="status[{{ $s->id }}]" value="{{ $kode }}" @checked(old("status.{$s->id}", $a?->status ?? $iz?->jenis ?? ($boleh ? 'H' : null)) === $kode)>{{ $label }}</label>
                                @endforeach
                            </div></td>
                            <td><input name="keterangan[{{ $s->id }}]" aria-label="Keterangan {{ $s->nama }}" value="{{ old("keterangan.{$s->id}", $a?->keterangan ?? $iz?->alasan) }}" maxlength="255"></td></tr>
                    @empty
                        <tr><td colspan="4">Kelas ini belum punya siswa.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
                @if ($boleh && $kelas->siswa->isNotEmpty())
                    <p><button>Simpan absensi</button></p>
                @endif
            </fieldset>
        </form>
    @endif
</x-layout>
