@php($admin = auth()->user()->role === \App\Enums\Role::Admin)
<x-layout :title="'Surat '.ucfirst($arah)">
    <x-slot:aksi>
        @if ($admin)
            <a class="tombol" href="{{ route('surat.create', ['arah' => $arah]) }}">Catat surat {{ $arah }}</a>
        @endif
    </x-slot:aksi>
    <form class="kartu baris">
        <x-select name="arah" label="Agenda" :options="['masuk' => 'Surat masuk', 'keluar' => 'Surat keluar']" :value="$arah" />
        <x-input name="q" label="Cari nomor, perihal, atau pihak" type="search" :value="request('q')" />
        <button class="lunak">Tampilkan</button>
    </form>
    <div class="kartu"><div class="gulir"><table>
        <thead><tr><th>Agenda</th><th>Nomor surat</th><th>Tanggal</th><th>{{ $arah === 'masuk' ? 'Pengirim' : 'Tujuan' }}</th><th>Perihal</th><th></th></tr></thead>
        <tbody>
        @forelse ($surat as $s)
            <tr><td>{{ $s->nomor_agenda }}/{{ $s->tahun }}</td><td>{{ $s->nomor_surat }}</td><td>{{ $s->tanggal->translatedFormat('d M Y') }}</td><td>{{ $s->pihak }}</td><td>{{ $s->perihal }}</td>
                <td><div class="aksi">
                    @if ($s->berkas)
                        <a href="{{ route('surat.berkas', $s) }}">Scan</a>
                    @endif
                    @if ($s->siswa_id)
                        <a href="{{ route('surat.cetak', $s) }}">Cetak</a>
                    @endif
                    @if ($admin)
                        <a href="{{ route('surat.edit', $s) }}">Ubah</a>
                    @endif
                </div></td></tr>
        @empty
            <tr><td colspan="6">Belum ada surat {{ $arah }}.</td></tr>
        @endforelse
        </tbody>
    </table></div>{{ $surat->links() }}</div>
    @if ($admin)
        <p class="redup">Surat keterangan aktif, surat pindah, dan surat pindah masuk siswa dibuat dari menu Siswa dan otomatis masuk agenda surat keluar.</p>
    @endif
</x-layout>
