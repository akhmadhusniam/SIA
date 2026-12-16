<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AkunController extends Controller
{
    /** Akun admin dan kepala sekolah; akun guru dan siswa dikelola dari data masing-masing. */
    public function index(): View
    {
        return view('akun.index', ['users' => User::whereIn('role', [Role::Admin, Role::Kepsek])->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash|unique:users',
            'role' => 'required|in:admin,kepsek',
        ]);
        $password = Str::password(10, symbols: false);
        User::create([...$data, 'password' => $password]);

        return back()->with('akunBaru', [[$data['name'], $data['username'], $password]]);
    }

    public function reset(Request $request, User $user): RedirectResponse
    {
        $this->pastikanStafLain($request, $user);
        $password = Str::password(10, symbols: false);
        $user->update(['password' => $password, 'harus_ganti_password' => true]);

        return back()->with('akunBaru', [[$user->name, $user->username, $password]]);
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        $this->pastikanStafLain($request, $user);
        $user->update(['aktif' => ! $user->aktif]);

        return back()->with('sukses', "Akun {$user->name} ".($user->aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function guru(Guru $guru): RedirectResponse
    {
        return $this->terbitkan($guru);
    }

    public function siswa(Siswa $siswa): RedirectResponse
    {
        return $this->terbitkan($siswa);
    }

    /** Membuat akun untuk semua anggota kelas yang belum punya. */
    public function kelas(Kelas $kelas): RedirectResponse
    {
        $baru = DB::transaction(fn () => $kelas->siswa()->with('user')->whereNull('siswa.user_id')->where('siswa.status', 'aktif')->get()
            ->map(fn (Siswa $s) => [$s->nama, $s->nis, $s->terbitkanAkun()])->all());

        return $baru
            ? back()->with('akunBaru', $baru)
            : back()->with('sukses', 'Semua siswa aktif di kelas ini sudah punya akun.');
    }

    private function terbitkan(Guru|Siswa $pemilik): RedirectResponse
    {
        $password = $pemilik->terbitkanAkun();

        return back()->with('akunBaru', [[$pemilik->nama, $pemilik->user->username, $password]]);
    }

    /** Admin tidak bisa mengunci dirinya sendiri; akun guru/siswa tidak lewat jalur ini. */
    private function pastikanStafLain(Request $request, User $user): void
    {
        abort_if($user->is($request->user()) || ! $user->lihatSemua(), 403);
    }
}
