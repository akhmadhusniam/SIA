@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
@php($total = array_sum(array_column($perKomponen->all(), 'jumlah')))
<x-layout title="Laporan Penggunaan Dana BOS">
    <x-slot:aksi><button class="lunak layar" onclick="print()">Cetak</button></x-slot:aksi>
    <form class="kartu baris layar">
        <x-input name="dari" label="Dari" type="date" :value="$dari" />
        <x-input name="sampai" label="Sampai" type="date" :value="$sampai" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <section class="kartu"><h2>{{ \Illuminate\Support\Carbon::parse($dari)->translatedFormat('j F Y') }} s.d. {{ \Illuminate\Support\Carbon::parse($sampai)->translatedFormat('j F Y') }}</h2>
        <dl class="ringkas">
            <div><dt>Saldo awal</dt><dd>@rupiah($saldo['awal'])</dd></div>
            <div><dt>Penerimaan</dt><dd>@rupiah($saldo['masuk'])</dd></div>
            <div><dt>Penggunaan</dt><dd>@rupiah($saldo['keluar'])</dd></div>
            @if ($saldo['pindah'] !== 0)
                <div><dt>Pindah antar-rekening</dt><dd>@rupiah($saldo['pindah'])</dd></div>
            @endif
            <div><dt>Saldo akhir</dt><dd>@rupiah($saldo['akhir'])</dd></div>
        </dl>
    </section>
    <section class="kartu"><h2>Penggunaan per komponen</h2>
        <div class="gulir"><table>
            <thead><tr><th>Komponen</th><th class="angka">Transaksi</th><th class="angka">Jumlah</th><th class="angka">Persen</th></tr></thead>
            <tbody>
            @foreach ($perKomponen as $komponen => $r)
                <tr><td>{!! $komponen === '' ? '<span class="lencana awas">Belum ada komponen</span>' : e($komponen) !!}</td><td class="angka">{{ $r['n'] }}</td>
                    <td class="angka">@rupiah($r['jumlah'])</td><td class="angka">{{ $total ? number_format($r['jumlah'] / $total * 100, 1, ',', '.') : '0' }}%</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><th>Total</th><th class="angka">{{ array_sum(array_column($perKomponen->all(), 'n')) }}</th><th class="angka">@rupiah($total)</th><th></th></tr></tfoot>
        </table></div>
    </section>
    @if ($tanpaKomponen->isNotEmpty())
        <section class="kartu layar"><h2>Pengeluaran BOS yang belum ada komponennya</h2>
            <p class="redup">Tercatat sebelum komponen BOS wajib diisi. Pilih komponennya supaya ikut terhitung di atas; perubahan tercatat di Log Aktivitas.</p>
            <div class="gulir"><table>
                <thead><tr><th>Tanggal</th><th>Uraian</th><th>Kategori</th><th class="angka">Jumlah</th><th></th></tr></thead>
                <tbody>
                @foreach ($tanpaKomponen as $p)
                    <tr><td>{{ $p->tanggal->translatedFormat('d M Y') }}</td><td>{{ $p->uraian }}</td><td>{{ $p->kategori }}</td><td class="angka">@rupiah($p->jumlah)</td>
                        <td>@if ($admin)
                            <form class="aksi" method="post" action="{{ route('pengeluaran.komponen', $p) }}">@csrf @method('put')
                                <select name="komponen_bos" aria-label="Komponen BOS untuk {{ $p->uraian }}" required>
                                    <option value="">Pilih komponen</option>
                                    @foreach (\App\Models\Pengeluaran::KOMPONEN_BOS as $k)
                                        <option>{{ $k }}</option>
                                    @endforeach
                                </select> <button class="kecil">Simpan</button></form>
                        @endif</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
    @endif
    <section class="kartu"><h2>Penerimaan dana BOS</h2>
        <div class="gulir"><table>
            <thead><tr><th>Tanggal</th><th>Uraian</th><th>Tempat</th><th class="angka">Jumlah</th></tr></thead>
            <tbody>
            @forelse ($penerimaan as $p)
                <tr><td>{{ $p->tanggal->translatedFormat('d M Y') }}</td><td>{{ $p->uraian }}</td><td>{{ \App\Support\Kas::TEMPAT[\App\Support\Kas::tempat($p->metode, 'BOS')] }}</td><td class="angka">@rupiah($p->jumlah)</td></tr>
            @empty
                <tr><td colspan="4">Tidak ada penerimaan BOS pada rentang ini.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="redup">Penerimaan dicatat di Buku Kas dengan sumber dana BOS. Rincian per transaksi ada di Ekspor Excel.</p>
    </section>
</x-layout>
