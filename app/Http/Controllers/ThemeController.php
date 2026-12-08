<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ThemeController extends Controller
{
    /** Simpan preferensi tema (light/dark) agar berlaku di semua perangkat. */
    public function update(Request $request)
    {
        $data = $request->validate(['theme' => ['required', 'in:light,dark']]);
        $request->user()->forceFill(['theme' => $data['theme']])->save();

        return response()->json(['ok' => true, 'theme' => $data['theme']]);
    }
}
