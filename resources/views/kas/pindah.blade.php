@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout title="Setor, Tarik, dan Pindah Rekening">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('kas.index') }}">Buku kas</a></x-slot:aksi>
    @if ($admin)
        <form class="kartu" method="post" action="{{ route('kas.pindah') }}">
            @csrf
            <h2>Catat perpindahan uang</h2>
            <p class="redup">Total uang tidak berubah. Dana BOS memakai Rekening BOS, dana lain memakai Rekening Komite.
                Pindah antar-rekening juga memindahkan saldo ke sumber dana tujuan.</p>
            <div class="grid">
                <x-input name="tanggal" label="Tanggal" type="date" :value="today()->toDateString()" max="{{ today()->toDateString() }}" required />
                <x-select name="arah" label="Jenis" :options="\App\Models\PindahKas::ARAH" />
                <x-select name="sumber_dana" label="Sumber dana" :options="array_combine(\App\Models\Pengeluaran::SUMBER_DANA, \App\Models\Pengeluaran::SUMBER_DANA)" />
                <div class="tujuan"><x-select name="ke_sumber_dana" label="Ke sumber dana" :options="array_combine(\App\Models\Pengeluaran::SUMBER_DANA, \App\Models\Pengeluaran::SUMBER_DANA)" kosong="Pilih tujuan" /></div>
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
            <tr><td>{{ $p->tanggal->translatedFormat('d M Y') }}</td><td>{{ \App\Models\PindahKas::ARAH[$p->arah] }}<br><small class="redup">{{ $p->keterangan }}</small></td><td>{{ collect([$p->sumber_dana, $p->ke_sumber_dana])->filter()->implode(' ke ') }}<br><small class="redup">{{ collect([$p->sumber_dana, $p->ke_sumber_dana])->filter()->map(fn ($s) => \App\Support\Kas::TEMPAT[\App\Support\Kas::tempat('transfer', $s)])->implode(' ke ') }}</small></td><td>{{ $p->petugas->name }}</td><td class="angka">@rupiah($p->jumlah)</td>
                <td>
                    @if ($p->dibatalkan_at)
                        <span class="lencana awas">Dibatalkan: {{ $p->alasan_batal }}</span>
                    @elseif ($admin)
                        <form class="aksi" method="post" action="{{ route('kas.pindah.batal', $p) }}" data-konfirmasi="Batalkan catatan ini?">@csrf @method('put') <input name="alasan_batal" aria-label="Alasan pembatalan {{ \App\Models\PindahKas::ARAH[$p->arah] }} {{ $p->tanggal->translatedFormat('d M Y') }}" placeholder="Alasan" required maxlength="255" style="width: 9rem"><button class="merah kecil">Batalkan</button></form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="6">Belum ada perpindahan uang.</td></tr>
        @endforelse
        </tbody>
    </table></div>{{ $daftar->links() }}</div>
</x-layout>
