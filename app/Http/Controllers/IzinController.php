<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Izin;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IzinController extends Controller
{
    /** Diajukan dari akun siswa (orang tua) untuk anaknya sendiri. */
    public function store(Request $request): RedirectResponse
    {
        $siswa = $request->user()->siswa;
        $tahun = TahunAjaran::aktif();
        if (! $tahun || ! $siswa->kelasPada($tahun)) {
            return back()->with('gagal', 'Pengajuan izin hanya untuk siswa yang terdaftar di kelas tahun ajaran aktif.');
        }
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Izin::JENIS))],
            'mulai' => 'required|date_format:Y-m-d|after_or_equal:'.today()->subDays(Izin::MUNDUR)->toDateString(),
            'selesai' => 'required|date_format:Y-m-d|after_or_equal:mulai',
            'alasan' => 'required|string|max:255',
        ], ['mulai.after_or_equal' => 'Izin hanya bisa diajukan paling lama '.Izin::MUNDUR.' hari ke belakang.']);
        if (Carbon::parse($data['mulai'])->diffInDays($data['selesai']) >= Izin::LAMA) {
            throw ValidationException::withMessages(['selesai' => 'Paling lama '.Izin::LAMA.' hari per pengajuan. Untuk yang lebih lama, hubungi wali kelas.']);
        }
        $bertumpuk = $siswa->izin()->where('status', '!=', 'ditolak')->where('mulai', '<=', $data['selesai'])->where('selesai', '>=', $data['mulai'])->exists();
        if ($bertumpuk) {
            throw ValidationException::withMessages(['mulai' => 'Sudah ada pengajuan pada tanggal tersebut.']);
        }
        $siswa->izin()->create([...$data, 'diajukan_oleh' => $request->user()->id]);

        return back()->with('sukses', 'Pengajuan terkirim ke wali kelas.');
    }

    /** Orang tua menarik pengajuan yang belum diputuskan. */
    public function destroy(Request $request, Izin $izin): RedirectResponse
    {
        abort_unless($izin->siswa_id === $request->user()->siswa->id, 403);
        $dihapus = Izin::whereKey($izin->id)->where('status', 'menunggu')->delete();

        return $dihapus
            ? back()->with('sukses', 'Pengajuan dibatalkan.')
            : back()->with('gagal', 'Pengajuan ini sudah diputuskan wali kelas.');
    }

    /**
     * Disetujui: absensi Alpa pada rentangnya menjadi Sakit/Izin. Tanggal yang belum diabsen tidak dibuat,
     * supaya kelas tidak tampak sudah diabsen; formulir absensi mengisinya otomatis dari izin ini.
     */
    public function putus(Request $request, Izin $izin): RedirectResponse
    {
        Gate::authorize('putus-izin', $izin);
        $data = $request->validate(['status' => 'required|in:disetujui,ditolak', 'catatan' => 'nullable|string|max:255']);

        $diubah = DB::transaction(function () use ($izin, $data, $request) {
            $diubah = Izin::whereKey($izin->id)->where('status', 'menunggu')
                ->update([...$data, 'diputus_oleh' => $request->user()->id, 'diputus_at' => now()]);
            if ($diubah && $data['status'] === 'disetujui') {
                Absensi::where('siswa_id', $izin->siswa_id)->whereBetween('tanggal', [$izin->mulai->toDateString(), $izin->selesai->toDateString()])
                    ->where('status', 'A')->update(['status' => $izin->jenis, 'keterangan' => $izin->alasan, 'dicatat_oleh' => $request->user()->id]);
            }

            return $diubah;
        });

        return $diubah
            ? back()->with('sukses', 'Pengajuan '.($data['status'] === 'disetujui' ? 'disetujui.' : 'ditolak.'))
            : back()->with('gagal', 'Pengajuan ini sudah diputuskan sebelumnya.');
    }
}
