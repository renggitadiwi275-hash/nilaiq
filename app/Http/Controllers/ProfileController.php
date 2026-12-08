<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load(['student.classroom', 'teacher']);

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $isStudent = $user->role === 'siswa';

        $data = $request->validate([
            // Nama siswa adalah data resmi sekolah, hanya admin yang dapat mengubah.
            'name' => [$isStudent ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'theme' => ['required', 'in:light,dark'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [], ['name' => 'nama', 'phone' => 'nomor HP', 'address' => 'alamat', 'avatar' => 'foto profil']);

        if ($request->hasFile('avatar')) {
            $this->deletePublicFile($user->avatar_path);
            $user->avatar_path = $this->storePublicFile($request->file('avatar'), 'avatars');
        } elseif ($request->boolean('remove_avatar')) {
            $this->deletePublicFile($user->avatar_path);
            $user->avatar_path = null;
        }

        if (! $isStudent && ! empty($data['name'])) {
            $user->name = $data['name'];
        }
        $user->email = $data['email'] ?? null;
        $user->theme = $data['theme'];
        $user->save();

        if ($user->teacher) {
            $user->teacher->update(array_filter([
                'name' => $isStudent ? null : $user->name,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ], fn ($v) => $v !== null));
        }

        if ($user->student) {
            $user->student->update(array_filter([
                'parent_phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ], fn ($v) => $v !== null));
        }

        return back()->with('celebrate', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], ['current_password' => 'kata sandi saat ini', 'password' => 'kata sandi baru']);

        $user = $request->user();
        $wasTemporary = (bool) $user->must_change_password;

        if (Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.']);
        }

        $user->forceFill([
            'password' => Hash::make($request->input('password')),
            'must_change_password' => false,
        ])->save();

        return $wasTemporary
            ? redirect()->route('dashboard')->with('celebrate', 'Kata sandi berhasil diganti. Akun Anda siap dipakai.')
            : back()->with('success', 'Kata sandi berhasil diganti.');
    }
}
