@php($semua = auth()->user()->lihatSemua())
<x-layout title="Jurnal Mengajar">
    @unless ($semua)
        @if ($pengajaran->isEmpty())
            <p class="kartu">Anda belum mengajar mata pelajaran apa pun di tahun ajaran aktif.</p>
        @else
            <form class="kartu" method="post" action="{{ route('jurnal.store') }}">
                @csrf
                @method('put')
                <h2>{{ $isian ? 'Ubah jurnal' : 'Isi jurnal' }}</h2>
                <p class="redup">Satu jurnal untuk satu mata pelajaran di satu kelas per hari. Menyimpan kelas, mata pelajaran, dan tanggal yang sama mengubah isian sebelumnya.</p>
                <div class="grid">
                    <x-select name="pengajaran_id" label="Kelas dan mata pelajaran" :options="$pengajaran" :value="request('pengajaran_id')" kosong="Pilih" required />
                    <x-input name="tanggal" label="Tanggal" type="date" :value="$tanggal" max="{{ today()->toDateString() }}" required />
                    <x-input name="materi" label="Materi yang diajarkan" :value="$isian?->materi" required maxlength="255" />
                </div>
                <p><label for="catatan">Catatan (opsional)</label>
                    <textarea id="catatan" name="catatan" rows="3" maxlength="1000" placeholder="Siswa yang perlu perhatian, kendala, tindak lanjut" @error('catatan') aria-invalid="true" @enderror>{{ old('catatan', $isian?->catatan) }}</textarea>
                    @error('catatan') <small class="galat">{{ $message }}</small> @enderror</p>
                <p class="aksi"><button>Simpan jurnal</button>
                    @if ($isian)
                        <a class="tombol lunak" href="{{ route('jurnal.index', ['bulan' => $awal->format('Y-m')]) }}">Batal</a>
                    @endif
                </p>
            </form>
        @endif
    @endunless

    <form class="kartu baris">
        <x-input name="bulan" label="Bulan" type="month" :value="$awal->format('Y-m')" placeholder="2026-07" />
        @if ($semua)
            <x-select name="guru_id" label="Guru" :options="$daftarGuru" :value="request('guru_id')" kosong="Semua" />
        @endif
        <x-select name="kelas_id" label="Kelas" :options="$daftarKelas" :value="request('kelas_id')" kosong="Semua" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    @if ($rekap->isNotEmpty())
        <div class="kartu"><h2>Keterisian jurnal {{ $awal->translatedFormat('F Y') }}</h2>
            <p class="redup">Pertemuan terjadwal pada hari efektif sampai hari ini, menurut jadwal dan guru mapel saat ini.</p>
            <div class="gulir"><table>
                <thead><tr><th>Guru</th><th class="angka">Pertemuan</th><th class="angka">Berjurnal</th><th class="angka">Keterisian</th><th></th></tr></thead>
                <tbody>
                @foreach ($rekap as ['guru' => $g, 'wajib' => $wajib, 'terisi' => $terisi])
                    <tr><td>{{ $g->nama }}</td><td class="angka">{{ $wajib }}</td><td class="angka">{{ $terisi }}</td>
                        <td class="angka"><span class="lencana {{ $terisi === $wajib ? 'ok' : 'awas' }}">{{ floor($terisi / $wajib * 100) }}%</span></td>
                        <td><a href="{{ route('jurnal.index', ['bulan' => $awal->format('Y-m'), 'guru_id' => $g->id]) }}">Lihat jurnal</a></td></tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    @endif
    <div class="kartu"><h2>{{ $awal->translatedFormat('F Y') }}</h2>
        <div class="gulir"><table>
            <thead><tr><th>Tanggal</th><th>Kelas</th><th>Mata pelajaran</th>@if ($semua)<th>Guru</th>@endif<th>Materi</th><th>Catatan</th>@unless ($semua)<th></th>@endunless</tr></thead>
            <tbody>
            @forelse ($jurnal as $j)
                <tr><td>{{ $j->tanggal->translatedFormat('D, d M') }}</td><td>{{ $j->pengajaran->kelas->nama }}</td><td>{{ $j->pengajaran->mapel->nama }}</td>
                    @if ($semua)<td>{{ $j->guru->nama }}</td>@endif
                    <td>{{ $j->materi }}</td><td class="baris-baru">{{ $j->catatan }}</td>
                    @unless ($semua)
                        <td><div class="aksi"><a href="{{ route('jurnal.index', ['pengajaran_id' => $j->pengajaran_id, 'tanggal' => $j->tanggal->toDateString()]) }}">Ubah</a>
                            <form method="post" action="{{ route('jurnal.destroy', $j) }}" data-konfirmasi="Hapus jurnal {{ $j->pengajaran->mapel->nama }} {{ $j->tanggal->translatedFormat('d M') }}?">@csrf @method('delete') <button class="merah kecil">Hapus</button></form></div></td>
                    @endunless
                </tr>
            @empty
                <tr><td colspan="7">Belum ada jurnal pada bulan ini.</td></tr>
            @endforelse
            </tbody>
        </table></div>{{ $jurnal->links() }}
    </div>
</x-layout>
