<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\DemoDataService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = collect(array_keys(Setting::DEFAULTS))->mapWithKeys(fn ($k) => [$k => setting($k)])->all();

        $demo = app(DemoDataService::class)->stats();

        return view('admin.settings.edit', compact('settings', 'demo'));
    }

    /** Nonaktifkan / aktifkan kembali seluruh akun data contoh. */
    public function demoToggle(Request $request, DemoDataService $demo)
    {
        $active = $request->input('action') === 'aktifkan';
        $count = $demo->setActive($active);

        return back()->with('success', $count.' akun contoh sekarang '.($active ? 'aktif kembali.' : 'nonaktif (tidak bisa login, data tetap tersimpan).'));
    }

    /** Hapus permanen data contoh (butuh konfirmasi ketik HAPUS). */
    public function demoPurge(Request $request, DemoDataService $demo)
    {
        $request->validate(['confirm' => ['required', 'in:HAPUS']], ['confirm.in' => 'Ketik HAPUS (huruf kapital) untuk mengonfirmasi.'], ['confirm' => 'konfirmasi']);

        $result = $demo->purge();

        return back()->with('success', "Data contoh dihapus: {$result['users']} akun, {$result['teachers']} guru, {$result['students']} siswa, {$result['assignments']} penugasan beserta nilainya. Kelas, mapel, dan program keahlian tetap ada.");
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:150'],
            'school_npsn' => ['nullable', 'string', 'max:20'],
            'school_address' => ['nullable', 'string', 'max:255'],
            'school_city' => ['nullable', 'string', 'max:80'],
            'principal_name' => ['nullable', 'string', 'max:120'],
            'principal_nip' => ['nullable', 'string', 'max:30'],
            'default_kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'app_tagline' => ['nullable', 'string', 'max:120'],
            'school_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
        ], [], [
            'school_name' => 'nama sekolah', 'school_npsn' => 'NPSN', 'school_address' => 'alamat sekolah',
            'school_city' => 'kota', 'principal_name' => 'nama kepala sekolah', 'principal_nip' => 'NIP kepala sekolah',
            'default_kkm' => 'KKM bawaan', 'school_logo' => 'logo sekolah',
        ]);

        $values = collect($data)->except(['school_logo', 'remove_logo'])->map(fn ($v) => $v ?? '')->all();

        $oldLogo = setting('school_logo');
        if ($request->hasFile('school_logo')) {
            $this->deletePublicFile($oldLogo ?: null);
            $values['school_logo'] = $this->storePublicFile($request->file('school_logo'), 'school');
        } elseif ($request->boolean('remove_logo')) {
            $this->deletePublicFile($oldLogo ?: null);
            $values['school_logo'] = '';
        }

        Setting::put($values);

        return back()->with('celebrate', 'Pengaturan aplikasi berhasil disimpan.');
    }
}
