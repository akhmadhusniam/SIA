@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout title="Setor dan Tarik Bank">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('kas.index') }}">Buku kas</a></x-slot:aksi>
    @if ($admin)
        <form class="kartu" method="post" action="{{ route('kas.pindah') }}">
            @csrf
            <h2>Catat setor atau tarik</h2>
            <p class="redup">Memindahkan uang antara kas tunai dan bank. Total saldo tidak berubah. Dana BOS memakai Rekening BOS, dana lain memakai Rekening Komite.</p>
            <div class="grid">
                <x-input name="tanggal" label="Tanggal" type="date" :value="today()->toDateString()" max="{{ today()->toDateString() }}" required />
                <x-select name="arah" label="Jenis" :options="\App\Models\PindahKas::ARAH" />
                <x-select name="sumber_dana" label="Sumber dana" :options="array_combine(\App\Models\Pengeluaran::SUMBER_DANA, \App\Models\Pengeluaran::SUMBER_DANA)" />
                <x-input name="jumlah" label="Jumlah (Rp)" type="number" min="1" required />
                <x-input name="keterangan" label="Keterangan (opsional)" maxlength="255" />
            </div>
            <p><button>Simpan</button></p>
        </form>
    @endif
    <div class="kartu"><div class="gulir"><table>
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Sumber dana</th><th>Petugas</th><th class="angka">Jumlah</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $p)
            <tr><td>{{ $p->tanggal->translatedFormat('d M Y') }}</td><td>{{ \App\Models\PindahKas::ARAH[$p->arah] }}<br><small class="redup">{{ $p->keterangan }}</small></td><td>{{ $p->sumber_dana }}<br><small class="redup">{{ \App\Support\Kas::TEMPAT[\App\Support\Kas::tempat('transfer', $p->sumber_dana)] }}</small></td><td>{{ $p->petugas->name }}</td><td class="angka">@rupiah($p->jumlah)</td>
                <td>
                    @if ($p->dibatalkan_at)
                        <span class="lencana awas">Dibatalkan: {{ $p->alasan_batal }}</span>
                    @elseif ($admin)
                        <form class="aksi" method="post" action="{{ route('kas.pindah.batal', $p) }}" data-konfirmasi="Batalkan catatan ini?">@csrf @method('put') <input name="alasan_batal" aria-label="Alasan pembatalan {{ \App\Models\PindahKas::ARAH[$p->arah] }} {{ $p->tanggal->translatedFormat('d M Y') }}" placeholder="Alasan" required maxlength="255" style="width: 9rem"><button class="merah kecil">Batalkan</button></form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="6">Belum ada setor atau tarik.</td></tr>
        @endforelse
        </tbody>
    </table></div>{{ $daftar->links() }}</div>
</x-layout>
