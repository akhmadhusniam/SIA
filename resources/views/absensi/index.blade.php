<x-layout title="Absensi Harian">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('absensi.rekap', ['kelas_id' => $kelas?->id]) }}">Rekap bulanan</a></x-slot:aksi>
    @if (! $kelas)
        <p class="kartu">Belum ada kelas yang bisa ditampilkan.</p>
    @else
        @php($boleh = Gate::allows('isi-absensi', $kelas))
        <form class="kartu baris">
            <x-pilih-kelas :daftar="$daftarKelas" :kelas="$kelas" />
            <x-input name="tanggal" label="Tanggal" type="date" :value="$tanggal" max="{{ today()->toDateString() }}" />
            <button class="lunak">Tampilkan</button>
        </form>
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
                        <tr><td>{{ $loop->iteration }}</td><td>{{ $s->nama }}
                            @if ($boleh && $a?->status === 'A' && ($wa = $a->tautanWhatsapp($s, $kelas)))
                                <br><a class="tombol lunak kecil" href="{{ $wa }}" target="_blank" rel="noopener">Kabari wali via WA</a>
                            @endif
                        </td>
                            <td><div class="status" role="radiogroup" aria-label="Status {{ $s->nama }}">
                                @foreach (\App\Models\Absensi::STATUS as $kode => $label)
                                    <label class="cek"><input type="radio" name="status[{{ $s->id }}]" value="{{ $kode }}" @checked(old("status.{$s->id}", $a?->status ?? ($boleh ? 'H' : null)) === $kode)>{{ $label }}</label>
                                @endforeach
                            </div></td>
                            <td><input name="keterangan[{{ $s->id }}]" aria-label="Keterangan {{ $s->nama }}" value="{{ old("keterangan.{$s->id}", $a?->keterangan) }}" maxlength="255"></td></tr>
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
