<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('pengaturan.index');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:20|alpha_dash',
            'alamat' => 'required|string|max:255',
            'kota' => 'required|string|max:100',
            'telepon' => 'nullable|string|max:30',
            'kepala' => 'required|string|max:255',
            'kepala_nip' => 'nullable|string|max:30',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg|max:1024',
            'hapus_logo' => 'nullable|boolean',
        ]);
        unset($data['logo'], $data['hapus_logo']);
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logo', 'local');
        } elseif ($request->boolean('hapus_logo')) {
            $data['logo'] = null;
        }
        Pengaturan::upsert(
            collect($data)->map(fn ($nilai, $kunci) => ['kunci' => $kunci, 'nilai' => $nilai])->values()->all(),
            ['kunci'],
            ['nilai'],
        );
        if (array_key_exists('logo', $data) && config('sekolah.logo')) {
            Storage::disk('local')->delete(config('sekolah.logo')); // logo lama
        }

        return back()->with('sukses', 'Pengaturan sekolah disimpan.');
    }

    public function logo(): StreamedResponse
    {
        abort_unless(config('sekolah.logo') && Storage::disk('local')->exists(config('sekolah.logo')), 404);

        return Storage::disk('local')->response(config('sekolah.logo'), headers: ['X-Content-Type-Options' => 'nosniff']);
    }

    public function cadangan(): BinaryFileResponse|RedirectResponse
    {
        if (Artisan::call('sims:cadangkan') !== 0) {
            return back()->with('gagal', 'Cadangan gagal dibuat. Rinciannya ada di storage/logs/laravel.log.');
        }

        return response()->download(Storage::disk('local')->path(collect(Storage::disk('local')->files('cadangan'))->sort()->last()));
    }
}
