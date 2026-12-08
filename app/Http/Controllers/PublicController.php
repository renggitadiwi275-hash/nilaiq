<?php

namespace App\Http\Controllers;

use App\Models\TeamMember;

class PublicController extends Controller
{
    /** Halaman "Tentang NILAIQ": judul, tema, tujuan, manfaat, fitur, teknologi, struktur database. */
    public function about()
    {
        return view('public.about', [
            'tables' => \App\Support\DatabaseSchema::tables(),
            'relations' => \App\Support\DatabaseSchema::relations(),
        ]);
    }

    /**
     * Verifikasi keaslian rapor dari QR Code. Hanya menampilkan identitas dan
     * status validasi (tanpa nilai) agar data siswa tetap terlindungi.
     */
    public function verifyReport(string $code)
    {
        $card = \App\Models\ReportCard::with(['student', 'classroom', 'semester.academicYear', 'validator'])
            ->where('verification_code', $code)
            ->where('status', 'divalidasi')
            ->first();

        return response()->view('public.verify-report', ['card' => $card, 'code' => $code], $card ? 200 : 404);
    }

    /** Unduh QR Code (SVG) menuju halaman masuk NILAIQ. */
    public function qr(string $target)
    {
        $url = match ($target) {
            'masuk' => route('login'),
            'tentang' => route('about'),
            default => abort(404),
        };

        return response(\App\Support\QrCode::svg($url, 10), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="qr-nilaiq-'.$target.'.svg"',
        ]);
    }

    public function team()
    {
        $members = TeamMember::orderBy('sort_order')->orderBy('id')->get();

        return view('public.team', compact('members'));
    }
}
