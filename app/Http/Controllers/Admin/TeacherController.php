<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->query('q');

        $teachers = Teacher::with(['user', 'homeroomClassroom'])
            ->withCount('teachingAssignments')
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('nip', 'like', "%{$term}%")
                ->orWhere('expertise', 'like', "%{$term}%")))
            ->when($request->filled('role'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $request->query('role'))))
            ->when($request->filled('jk'), fn ($q) => $q->where('gender', $request->query('jk')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.teachers.index', compact('teachers'));
    }

    public function create()
    {
        return view('admin.teachers.form', ['teacher' => new Teacher(['gender' => 'P'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $temporary = $data['password'] ?: AdminAccountService::temporaryPassword();

        DB::transaction(function () use ($data, $temporary, $request) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make($temporary),
                'role' => 'guru',
                'is_active' => true,
                'approval_status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $request->user()->id,
                'must_change_password' => true,
            ]);

            Teacher::create(collect($data)->only(['nip', 'name', 'gender', 'phone', 'expertise', 'address'])->all() + ['user_id' => $user->id]);
        });

        $note = $data['password'] ? '' : ' Kata sandi sementara: '.$temporary.' (wajib diganti saat login pertama).';

        return redirect()->route('admin.guru.index')->with('celebrate', 'Data guru '.$data['name'].' berhasil ditambahkan.'.$note);
    }

    public function edit(Teacher $teacher)
    {
        return view('admin.teachers.form', ['teacher' => $teacher->load('user')]);
    }

    public function update(Request $request, Teacher $teacher)
    {
        $data = $this->validated($request, $teacher);

        DB::transaction(function () use ($data, $teacher) {
            $teacher->update(collect($data)->only(['nip', 'name', 'gender', 'phone', 'expertise', 'address'])->all());

            $user = $teacher->user;
            $user->fill([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
            ]);
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
                $user->must_change_password = true;
            }
            $user->save();
            $teacher->syncRole();
        });

        return redirect()->route('admin.guru.index')->with('success', 'Data guru '.$teacher->name.' berhasil diperbarui.');
    }

    public function destroy(Teacher $teacher)
    {
        if ($teacher->teachingAssignments()->exists()) {
            return back()->with('error', 'Guru masih memiliki penugasan mengajar. Hapus atau alihkan penugasannya terlebih dahulu.');
        }

        DB::transaction(function () use ($teacher) {
            $user = $teacher->user;
            $teacher->delete();
            $user?->delete();
        });

        return back()->with('success', 'Data guru '.$teacher->name.' telah dihapus.');
    }

    protected function validated(Request $request, ?Teacher $teacher = null): array
    {
        $userId = $teacher?->user_id;

        return $request->validate([
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('teachers', 'nip')->ignore($teacher?->id)],
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['nullable', 'in:L,P'],
            'phone' => ['nullable', 'string', 'max:20'],
            'expertise' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'username' => ['required', 'alpha_dash', 'max:60', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [], [
            'nip' => 'NIP', 'name' => 'nama', 'gender' => 'jenis kelamin', 'phone' => 'nomor HP',
            'expertise' => 'bidang keahlian', 'address' => 'alamat', 'role' => 'peran', 'password' => 'kata sandi',
        ]);
    }
}
