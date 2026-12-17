<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pencarian siswa dan guru dari kotak cari di menu samping; satu hasil langsung membuka profilnya. */
class CariController extends Controller
{
    private const BATAS = 50;

    public function __invoke(Request $request): View|RedirectResponse
    {
        $q = $request->validate(['q' => 'required|string|max:100'])['q'];
        $siswa = Siswa::with(['kelas' => fn ($k) => $k->whereRelation('tahunAjaran', 'aktif', true)])
            ->cari($q)->orderByRaw("status = 'aktif' desc")->orderBy('nama')->limit(self::BATAS)->get();
        $guru = Guru::where(fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nip', 'like', "{$q}%"))
            ->orderByDesc('aktif')->orderBy('nama')->limit(self::BATAS)->get();

        if ($siswa->count() + $guru->count() === 1) {
            return redirect($siswa->isNotEmpty() ? route('siswa.show', $siswa->first()) : route('guru.show', $guru->first()));
        }

        return view('cari', ['q' => $q, 'siswa' => $siswa, 'guru' => $guru, 'batas' => self::BATAS]);
    }
}
