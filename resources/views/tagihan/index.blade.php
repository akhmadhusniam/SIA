@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout title="Tagihan">
    <form class="kartu baris">
        <x-input name="q" label="Cari nama atau NIS" type="search" :value="request('q')" />
        <x-select name="kelas_id" label="Kelas" :options="$kelas" :value="request('kelas_id')" kosong="Semua" />
        <x-select name="status" label="Status" :options="['belum' => 'Belum lunas', 'menunggak' => 'Lewat jatuh tempo', 'lunas' => 'Lunas']" :value="request('status')" kosong="Semua" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
        <button class="lunak" name="surat" value="1">Cetak surat tunggakan</button>
    </form>
    <div class="kartu"><h2>Total sisa tagihan: @rupiah($totalSisa)</h2>
        <div class="gulir"><table>
            <thead><tr><th>Siswa</th><th>Tagihan</th><th>Jatuh tempo</th><th class="angka">Nominal</th><th class="angka">Sisa</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($tagihan as $t)
                <tr><td><a href="{{ route('siswa.show', $t->siswa) }}">{{ $t->siswa->nama }}</a><br><small class="redup">{{ $t->siswa->nis }}</small></td><td>{{ $t->jenis }} {{ $t->periode }}</td><td>{{ $t->jatuh_tempo->translatedFormat('d M Y') }}</td>
                    <td class="angka">@rupiah($t->nominal)</td><td class="angka">@rupiah($t->sisa)</td>
                    <td>
                        @if ($t->sisa <= 0)
                            <span class="lencana ok">Lunas</span>
                        @elseif ($t->jatuh_tempo->lt(today()))
                            <span class="lencana awas">Menunggak</span>
                        @else
                            <span class="lencana">Belum lunas</span>
                        @endif
                    </td>
                    <td><div class="aksi"><a href="{{ route('tagihan.show', $t->id) }}">Rincian</a>
                        @if ($admin && $t->sisa > 0 && ($wa = $t->tautanWhatsapp()))
                            <a class="tombol lunak kecil" href="{{ $wa }}" target="_blank" rel="noopener">Ingatkan via WA</a>
                        @endif
                    </div></td></tr>
            @empty
                <tr><td colspan="7">Tidak ada tagihan yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table></div>{{ $tagihan->links() }}
    </div>
    @if ($admin && $kelas->isNotEmpty())
        <form class="kartu" method="post" action="{{ route('tagihan.store') }}">
            @csrf
            <h2>Buat tagihan massal</h2>
            <p class="redup">Aman diulang: siswa yang sudah punya tagihan dengan jenis dan bulan yang sama dilewati.</p>
            <fieldset><legend>Kelas</legend><div class="pilihan">
                @foreach ($kelas as $id => $nama)
                    <label class="cek"><input type="checkbox" name="kelas[]" value="{{ $id }}" @checked(in_array($id, old('kelas', $kelas->keys()->all())))> {{ $nama }}</label>
                @endforeach
            </div></fieldset>
            <div class="grid">
                <x-input name="jenis" label="Jenis" value="SPP" required maxlength="50" />
                <x-input name="periode" label="Bulan" type="month" :value="now()->format('Y-m')" placeholder="2026-07" required />
                <x-input name="nominal" label="Nominal per siswa (Rp)" type="number" min="1" required />
                <x-input name="jatuh_tempo" label="Jatuh tempo" type="date" required />
            </div>
            <p><button>Buat tagihan</button></p>
        </form>
    @endif
</x-layout>
