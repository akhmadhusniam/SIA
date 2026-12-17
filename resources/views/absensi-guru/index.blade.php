@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout title="Absensi Guru">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('absensi-guru.rekap') }}">Rekap bulanan</a></x-slot:aksi>
    <form class="kartu baris">
        <x-input name="tanggal" label="Tanggal" type="date" :value="$tanggal" max="{{ today()->toDateString() }}" />
        <button class="lunak">Tampilkan</button>
    </form>
    <form class="kartu" method="post" action="{{ route('absensi-guru.store') }}">
        @csrf
        @method('put')
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <h2>{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</h2>
        @if ($libur)
            <p class="pesan">Hari libur: {{ $libur->keterangan }}. Absensi tidak perlu diisi.</p>
        @endif
        @if ($guru->every(fn ($g) => $g->absensi->isEmpty()))
            <p class="redup">Absensi tanggal ini belum dicatat.{{ $admin ? ' Semua guru ditandai hadir; ubah yang tidak hadir lalu simpan.' : '' }}</p>
        @endif
        <fieldset @disabled(! $admin)>
            <div class="gulir"><table>
                <thead><tr><th>No</th><th>Nama</th><th>Status</th><th>Keterangan</th></tr></thead>
                <tbody>
                @forelse ($guru as $g)
                    @php($a = $g->absensi->first())
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $g->nama }}</td>
                        <td><div class="status" role="radiogroup" aria-label="Status {{ $g->nama }}">
                            @foreach (\App\Models\AbsensiGuru::STATUS as $kode => $label)
                                <label class="cek"><input type="radio" name="status[{{ $g->id }}]" value="{{ $kode }}" @checked(old("status.{$g->id}", $a?->status ?? ($admin ? 'H' : null)) === $kode)>{{ $label }}</label>
                            @endforeach
                        </div></td>
                        <td><input name="keterangan[{{ $g->id }}]" aria-label="Keterangan {{ $g->nama }}" value="{{ old("keterangan.{$g->id}", $a?->keterangan) }}" maxlength="255"></td></tr>
                @empty
                    <tr><td colspan="4">Belum ada guru aktif.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($admin && $guru->isNotEmpty())
                <p><button>Simpan absensi</button></p>
            @endif
        </fieldset>
    </form>
</x-layout>
