<x-publik title="Status Pendaftaran">
    @if (session('nomorBaru'))
        <div class="pesan" role="status">Pendaftaran diterima. Nomor pendaftaran: <strong>{{ session('nomorBaru') }}</strong>. Catat nomor ini untuk mengecek status.</div>
    @endif
    @if ($pendaftar)
        <section class="kartu">
            <dl class="ringkas">
                <div><dt>{{ $pendaftar->nomor }}</dt><dd>{{ $pendaftar->nama }}</dd></div>
                <div><dt>Status</dt><dd>{{ \App\Models\Pendaftar::STATUS[$pendaftar->status] }}</dd></div>
            </dl>
            @if ($pendaftar->status === 'diterima' && ! $pendaftar->siswa_id)
                <p>Silakan datang ke sekolah untuk daftar ulang.</p>
            @endif
        </section>
    @endif
    <form class="kartu" method="post" action="{{ route('ppdb.status') }}">
        @csrf
        <div class="grid">
            <x-input name="nomor" label="Nomor pendaftaran" placeholder="PPDB-0001" :value="session('nomorBaru')" required maxlength="20" />
            <x-input name="tanggal_lahir" label="Tanggal lahir anak" type="date" required />
        </div>
        <p><button>Cek status</button></p>
    </form>
</x-publik>
