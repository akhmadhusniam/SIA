<x-layout title="Tabungan Siswa">
    <form class="kartu baris">
        <x-input name="q" label="Cari nama atau NIS" type="search" :value="request('q')" />
        <x-select name="kelas_id" label="Kelas" :options="$kelas" :value="request('kelas_id')" kosong="Semua" />
        <button class="lunak">Tampilkan</button>
        <button class="lunak" name="ekspor" value="1">Ekspor Excel</button>
    </form>
    <div class="kartu"><h2>Total saldo: @rupiah($total)</h2>
        <p class="redup">Uang tabungan adalah titipan siswa, dicatat terpisah dari Buku Kas sekolah. Siswa yang sudah lulus atau pindah tetap tampil selama saldonya belum diambil.</p>
        <div class="gulir"><table>
            <thead><tr><th>Siswa</th><th>Kelas</th><th class="angka">Saldo</th><th></th></tr></thead>
            <tbody>
            @forelse ($siswa as $s)
                <tr><td>{{ $s->nama }}<br><small class="redup">{{ $s->nis }}</small></td>
                    <td>{{ $s->kelas->first()?->nama ?? '' }}
                        @if ($s->status !== 'aktif')<span class="lencana awas">{{ \App\Models\Siswa::STATUS[$s->status] }}, saldo belum diambil</span>@endif</td>
                    <td class="angka">@rupiah($s->saldo)</td>
                    <td><a href="{{ route('tabungan.show', $s) }}">Buka buku tabungan</a></td></tr>
            @empty
                <tr><td colspan="4">Tidak ada siswa yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table></div>{{ $siswa->links() }}
    </div>
</x-layout>
