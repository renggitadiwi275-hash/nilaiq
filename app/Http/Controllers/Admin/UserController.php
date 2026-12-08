<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Manajemen akun pengguna. Akun guru & siswa dibuat dari pendaftaran mandiri atau
 * modul Data Guru/Data Siswa. Akun admin TIDAK dibuat dari halaman web: gunakan
 * perintah `php artisan nilaiq:admin` di server (lihat README) agar tidak ada
 * kata sandi admin yang tetap/terpampang. Di sini admin mengubah akun, mengatur
 * ulang kata sandi (sementara, wajib diganti), dan mengaktifkan/menonaktifkan akun.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->query('q');

        $users = User::query()
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->query('role')))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->query('status') === 'aktif'))
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'wali_kelas' THEN 1 WHEN 'guru' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $counts = User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');
        $counts['pending'] = User::where('approval_status', 'pending')->count();

        return view('admin.users.index', compact('users', 'counts'));
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        $user->fill([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
        ]);

        if ($user->id !== $request->user()->id) {
            $user->is_active = $request->boolean('is_active');
        }
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            // Kata sandi yang diatur admin untuk orang lain bersifat sementara.
            $user->must_change_password = $user->id !== $request->user()->id;
        }
        $user->save();

        // Sinkronkan nama ke profil guru/siswa.
        $user->teacher?->update(['name' => $user->name]);
        $user->student?->update(['name' => $user->name]);

        return redirect()->route('admin.pengguna.index')->with('success', 'Akun '.$user->name.' berhasil diperbarui.');
    }

    public function toggle(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Akun '.$user->name.' sekarang '.($user->is_active ? 'aktif' : 'nonaktif').'.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }
        if ($user->role !== 'admin') {
            return back()->with('error', 'Akun guru/siswa dihapus melalui menu Data Guru atau Data Siswa.');
        }
        if (in_array($user->username, array_column(AdminAccountService::FOUNDERS, 'username'), true)) {
            return back()->with('error', 'Akun admin tim pengembang tidak dapat dihapus. Nonaktifkan bila perlu.');
        }

        $this->deletePublicFile($user->avatar_path);
        $user->delete();

        return back()->with('success', 'Akun admin telah dihapus.');
    }

    protected function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'alpha_dash', 'max:60', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [], ['name' => 'nama', 'password' => 'kata sandi']);
    }
}
