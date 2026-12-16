<x-layout :title="($surat ? 'Ubah' : 'Catat').' Surat '.ucfirst($arah)">
    <form class="kartu" method="post" action="{{ $surat ? route('surat.update', $surat) : route('surat.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($surat)
            @method('put')
        @else
            <input type="hidden" name="arah" value="{{ $arah }}">
        @endif
        @if ($arah === 'keluar')
            <p>Nomor surat: {{ $surat?->nomor_surat ?? 'diberikan otomatis saat disimpan' }}</p>
        @endif
        <div class="grid">
            @if ($arah === 'masuk')
                <x-input name="nomor_surat" label="Nomor surat" :value="$surat?->nomor_surat" required maxlength="100" />
            @endif
            <x-input name="tanggal" label="Tanggal surat" type="date" :value="($surat?->tanggal ?? today())->toDateString()" required />
            <x-input name="pihak" :label="$arah === 'masuk' ? 'Pengirim' : 'Tujuan'" :value="$surat?->pihak" required maxlength="255" />
            <x-input name="perihal" label="Perihal" :value="$surat?->perihal" required maxlength="255" />
        </div>
        <p><label for="berkas">Scan surat (PDF, JPG, atau PNG, maksimal 5 MB, opsional)</label>
            <input id="berkas" name="berkas" type="file" accept=".pdf,.jpg,.jpeg,.png">
            @if ($surat?->berkas)
                <small><a href="{{ route('surat.berkas', $surat) }}">Lihat scan saat ini</a>. Memilih berkas baru akan menggantinya.</small>
            @endif
        </p>
        <p class="aksi"><button>Simpan</button> <a class="tombol lunak" href="{{ route('surat.index', ['arah' => $arah]) }}">Batal</a></p>
    </form>
</x-layout>
