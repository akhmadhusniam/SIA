<x-cetak :title="'Kartu pelajar '.$kelas->nama" massal>
    <x-slot:atas>
        <p class="layar redup" style="text-align: center">{{ $siswa->count() }} kartu. Cetak di kertas A4 dengan skala 100% (matikan "sesuaikan dengan halaman"),
            tempel pas foto 2 × 3, lalu gunting mengikuti garis tepi kartu.</p>
    </x-slot:atas>
    {{-- Ukuran kartu 85,6 × 54 mm (ukuran KTP); 10 kartu per lembar A4. --}}
    <style>@page { size: A4; margin: 8mm; }</style>
    <div class="kartu-pelajar">
        @foreach ($siswa as $s)
            <article class="kp">
                <header>
                    @if (config('sekolah.logo'))
                        <img src="{{ route('logo') }}" alt="">
                    @endif
                    <div><strong>Kartu Pelajar</strong>{{ config('sekolah.nama') }}</div>
                </header>
                <div class="kp-isi">
                    <div class="kp-foto">Pas foto<br>2 × 3</div>
                    <dl>
                        <dt>Nama</dt><dd class="kp-nama">{{ $s->nama }}</dd>
                        <dt>NIS / NISN</dt><dd>{{ $s->nis }} / {{ $s->nisn ?? '-' }}</dd>
                        <dt>Tempat, tgl. lahir</dt><dd>{{ $s->tempat_lahir ?? '-' }}, {{ $s->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}</dd>
                        <dt>Alamat</dt><dd class="kp-alamat">{{ $s->alamat ?? '-' }}</dd>
                    </dl>
                </div>
                <footer>
                    <span>Kelas {{ $kelas->nama }}<br>Tahun ajaran {{ $kelas->tahunAjaran->nama }}</span>
                    <span>Kepala Sekolah<br><b>{{ config('sekolah.kepala') ?: '....................' }}</b></span>
                </footer>
            </article>
        @endforeach
    </div>
</x-cetak>
