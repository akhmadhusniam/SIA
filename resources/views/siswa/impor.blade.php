<x-layout title="Impor Siswa dari Excel">
    <x-slot:aksi><a class="tombol lunak" href="{{ route('siswa.index') }}">Kembali</a></x-slot:aksi>
    <section class="kartu">
        <h2>1. Isi template, atau pakai ekspor Dapodik</h2>
        <p><a class="tombol lunak" href="{{ route('siswa.impor.template') }}">Unduh template</a></p>
        <p class="redup">Berkas Daftar Peserta Didik yang diunduh dari Dapodik (.xlsx) bisa langsung diunggah tanpa diubah: NIPD dipakai sebagai NIS,
            HP sebagai telepon wali, dan Rombel Saat Ini sebagai kelas. Jika data wali kosong, nama ayah (atau ibu) dipakai sebagai wali.
            Siswa yang NIPD-nya kosong di Dapodik akan ditolak; lengkapi dulu di berkasnya.</p>
        <div class="gulir"><table>
            <thead><tr><th>Kolom</th><th>Wajib</th><th>Cara mengisi</th></tr></thead>
            <tbody>
                <tr><td>NIS</td><td>Ya</td><td>Belum pernah dipakai. Menjadi username siswa.</td></tr>
                <tr><td>NISN</td><td>Tidak</td><td>10 digit</td></tr>
                <tr><td>Nama</td><td>Ya</td><td>Nama lengkap</td></tr>
                <tr><td>L/P</td><td>Ya</td><td>L atau P</td></tr>
                <tr><td>Agama</td><td>Tidak</td><td>{{ implode(', ', \App\Models\Siswa::AGAMA) }}</td></tr>
                <tr><td>Tempat Lahir</td><td>Ya</td><td>Contoh: Bandung</td></tr>
                <tr><td>Tanggal Lahir</td><td>Ya</td><td>Hari/bulan/tahun, contoh: 25/03/2019</td></tr>
                <tr><td>Alamat</td><td>Ya</td><td>Alamat rumah</td></tr>
                <tr><td>Nama Ayah</td><td>Tidak</td><td>Nama ayah kandung</td></tr>
                <tr><td>Pekerjaan Ayah</td><td>Tidak</td><td>Contoh: Wiraswasta, Petani, PNS</td></tr>
                <tr><td>Nama Ibu</td><td>Tidak</td><td>Nama ibu kandung</td></tr>
                <tr><td>Pekerjaan Ibu</td><td>Tidak</td><td>Contoh: Mengurus rumah tangga, Pedagang</td></tr>
                <tr><td>Nama Wali</td><td>Ya</td><td>Nama orang tua atau wali</td></tr>
                <tr><td>Telepon Wali</td><td>Tidak</td><td>Contoh: 081234567890</td></tr>
                <tr><td>Kelas</td><td>Tidak</td>
                    <td>{{ $kelas->isEmpty() ? 'Kosongkan, karena belum ada kelas di tahun ajaran aktif.' : "Kelas {$tahun->nama} yang tersedia: ".$kelas->implode(', ') }}</td></tr>
            </tbody>
        </table></div>
    </section>
    <form class="kartu" method="post" action="{{ route('siswa.impor') }}" enctype="multipart/form-data">
        @csrf
        <h2>2. Unggah berkas</h2>
        <p class="redup">Maksimal {{ $maksBaris }} siswa dan 5 MB. Hanya sheet pertama yang dibaca. Jika ada satu baris yang salah, tidak ada yang disimpan; perbaiki lalu unggah lagi.</p>
        <label for="berkas">Berkas Excel (.xlsx)</label>
        <input id="berkas" name="berkas" type="file" accept=".xlsx" required>
        <p><button>Impor siswa</button></p>
    </form>
</x-layout>
