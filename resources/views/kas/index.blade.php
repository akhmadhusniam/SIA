@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
@php($sumberDana = array_combine(\App\Models\Pengeluaran::SUMBER_DANA, \App\Models\Pengeluaran::SUMBER_DANA))
@php($adaPindah = $ringkasan->contains(fn ($r) => $r['pindah'] !== 0))
<x-layout title="Buku Kas">
    <x-slot:aksi><a class="tombol lunak layar" href="{{ route('kas.pindah') }}">Setor, tarik, pindah</a> <button class="lunak layar" onclick="print()">Cetak</button></x-slot:aksi>
    <form class="kartu baris layar">
        <x-input name="bulan" label="Bulan" type="month" :value="$awal->format('Y-m')" placeholder="2026-07" />
        <x-select name="sumber" label="Sumber dana" :options="$sumberDana" :value="request('sumber')" kosong="Semua" />
        <x-select name="tempat" label="Tempat" :options="\App\Support\Kas::TEMPAT" :value="request('tempat')" kosong="Semua" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <section class="kartu"><h2>Saldo {{ $awal->translatedFormat('F Y') }}</h2>
        <dl class="ringkas">
            @foreach (\App\Support\Kas::TEMPAT as $kode => $label)
                <div><dt>{{ $label }}</dt><dd>@rupiah($perTempat[$kode])</dd></div>
            @endforeach
        </dl>
        <div class="gulir"><table>
            <thead><tr><th>Sumber dana</th><th class="angka">Saldo awal</th><th class="angka">Masuk</th><th class="angka">Keluar</th>
                @if ($adaPindah)
                    <th class="angka">Pindah</th>
                @endif
                <th class="angka">Saldo akhir</th>
                @foreach (\App\Support\Kas::METODE as $label)
                    <th class="angka">{{ $label }}</th>
                @endforeach
            </tr></thead>
            <tbody>
            @foreach ($ringkasan as $sumber => $r)
                <tr><td>{{ $sumber }}
                        @if (min($r['tunai'], $r['transfer']) < 0)
                            <span class="lencana awas">Minus, periksa catatan</span>
                        @endif
                    </td>
                    <td class="angka">@rupiah($r['awal'])</td><td class="angka">@rupiah($r['masuk'])</td><td class="angka">@rupiah($r['keluar'])</td>
                    @if ($adaPindah)
                        <td class="angka">@rupiah($r['pindah'])</td>
                    @endif
                    <td class="angka"><strong>@rupiah($r['akhir'])</strong></td>
                    <td class="angka">@rupiah($r['tunai'])</td><td class="angka">@rupiah($r['transfer'])</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><th>Total</th><th class="angka">@rupiah($ringkasan->sum('awal'))</th><th class="angka">@rupiah($ringkasan->sum('masuk'))</th><th class="angka">@rupiah($ringkasan->sum('keluar'))</th>
                @if ($adaPindah)
                    <th class="angka">@rupiah($ringkasan->sum('pindah'))</th>
                @endif
                <th class="angka">@rupiah($ringkasan->sum('akhir'))</th><th class="angka">@rupiah($ringkasan->sum('tunai'))</th><th class="angka">@rupiah($ringkasan->sum('transfer'))</th></tr></tfoot>
        </table></div>
        <p class="redup">Kas tunai dan Bank adalah rincian saldo akhir. Pembayaran siswa otomatis masuk ke {{ \App\Support\Kas::DANA_SISWA }}: yang tunai ke kas tunai, yang transfer ke bank.
            Uang BOS di bank ada di Rekening BOS; SPP/Komite dan Lainnya di Rekening Komite.</p>
    </section>
    @if ($admin)
        <form class="kartu layar" method="post" action="{{ route('kas.store') }}">
            @csrf
            <h2>Catat penerimaan lain</h2>
            <p class="redup">Untuk saldo awal, dana BOS, hibah, dan sejenisnya. Pembayaran siswa dan pengeluaran dicatat di menunya masing-masing.</p>
            <div class="grid">
                <x-input name="tanggal" label="Tanggal" type="date" :value="today()->toDateString()" max="{{ today()->toDateString() }}" required />
                <x-select name="sumber_dana" label="Sumber dana" :options="$sumberDana" />
                <x-select name="metode" label="Diterima di" :options="\App\Support\Kas::METODE" />
                <x-input name="uraian" label="Uraian" placeholder="Saldo awal" required maxlength="255" />
                <x-input name="jumlah" label="Jumlah (Rp)" type="number" min="1" required />
            </div>
            <p><button>Simpan penerimaan</button></p>
        </form>
    @endif
    <section class="kartu"><h2>Transaksi {{ collect([request('sumber'), \App\Support\Kas::TEMPAT[request('tempat')] ?? null])->filter()->implode(', ') }}</h2>
        <div class="gulir"><table>
            <thead><tr><th>Tanggal</th><th>Uraian</th><th>Sumber</th><th class="angka">Masuk</th><th class="angka">Keluar</th><th class="angka">Saldo</th><th class="layar"></th></tr></thead>
            <tbody>
            <tr><td></td><td>Saldo awal bulan</td><td></td><td></td><td></td><td class="angka">@rupiah($saldoAwal)</td><td class="layar"></td></tr>
            @foreach ($mutasi as $m)
                <tr><td>{{ $m->tanggal->translatedFormat('d M Y') }}</td><td>{{ $m->uraian }}</td><td>{{ $m->sumber_dana }}<br><small class="redup">{{ \App\Support\Kas::TEMPAT[$m->tempat] }}</small></td>
                    <td class="angka">@if ($m->masuk > 0) @rupiah($m->masuk) @endif</td><td class="angka">@if ($m->keluar > 0) @rupiah($m->keluar) @endif</td><td class="angka">@rupiah($m->saldo)</td>
                    <td class="layar">
                        @if (in_array($m->jenis, ['pindah', 'antar']))
                            <a href="{{ route('kas.pindah') }}">Rincian</a>
                        @elseif ($m->jenis !== 'penerimaan')
                            <a href="{{ route($m->jenis.'.index', ['dari' => $m->tanggal->toDateString(), 'sampai' => $m->tanggal->toDateString()]) }}">Rincian</a>
                        @elseif ($admin)
                            <form class="aksi" method="post" action="{{ route('kas.batal', $m->id) }}" data-konfirmasi="Batalkan penerimaan {{ $m->uraian }}?">@csrf @method('put') <input name="alasan_batal" aria-label="Alasan pembatalan {{ $m->uraian }}" placeholder="Alasan" required maxlength="255" style="width: 9rem"><button class="merah kecil">Batalkan</button></form>
                        @endif
                    </td></tr>
            @endforeach
            </tbody>
        </table></div>
        @if ($dibatalkan->isNotEmpty())
            <h3>Penerimaan yang dibatalkan</h3>
            <ul>
                @foreach ($dibatalkan as $p)
                    <li>{{ $p->tanggal->translatedFormat('d M Y') }}, {{ $p->uraian }} ({{ $p->sumber_dana }}), @rupiah($p->jumlah): {{ $p->alasan_batal }}</li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layout>
