<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\TeacherApplicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Pendaftaran mandiri.
 * - Siswa: langsung aktif dan dapat masuk.
 * - Guru : berstatus "menunggu persetujuan" sampai admin menyetujui pengajuan
 *          mapel, kelas, dan (opsional) wali kelas.
 * Admin tidak dapat mendaftar sendiri.
 */
class RegisterController extends Controller
{
    public function showStudent()
    {
        return view('auth.register-student', ['classrooms' => $this->classrooms()]);
    }

    public function storeStudent(Request $request)
    {
        $classroomIds = $this->classrooms()->pluck('id')->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'username' => ['nullable', 'required_without:email', 'alpha_dash', 'min:3', 'max:60', 'unique:users,username'],
            'email' => ['nullable', 'required_without:username', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'classroom_id' => ['required', 'integer', Rule::in($classroomIds)],
        ], [
            'classroom_id.in' => 'Pilih kelas yang tersedia.',
            'username.required_without' => 'Isi username atau email untuk akun Anda.',
            'email.required_without' => 'Isi username atau email untuk akun Anda.',
        ], $this->attributes());

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $this->registrationUsername($data['username'] ?? null, $data['email'] ?? null),
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'siswa',
                'is_active' => true,
                'approval_status' => 'approved',
            ]);

            Student::create([
                'user_id' => $user->id,
                'classroom_id' => $data['classroom_id'],
                'name' => $data['name'],
                'status' => 'aktif',
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('siswa.dashboard')
            ->with('celebrate', 'Akun berhasil dibuat. Selamat datang di NILAIQ, '.$user->first_name.'!');
    }

    public function showTeacher()
    {
        return view('auth.register-teacher', [
            'classrooms' => $this->classrooms(),
            'subjects' => Subject::with('studyProgram')->orderBy('group')->orderBy('name')->get(),
        ]);
    }

    public function storeTeacher(Request $request, TeacherApplicationService $applications)
    {
        $classrooms = $this->classrooms();
        $classroomIds = $classrooms->pluck('id')->all();
        // Kelas yang belum memiliki wali kelas — hanya ini yang dapat dipilih sebagai kelas perwalian.
        $freeHomeroomIds = $classrooms->whereNull('homeroom_teacher_id')->pluck('id')->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'username' => ['nullable', 'required_without:email', 'alpha_dash', 'min:3', 'max:60', 'unique:users,username'],
            'email' => ['nullable', 'required_without:username', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'role_choice' => ['required', Rule::in(['guru', 'guru_wali'])],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*' => ['integer', 'exists:subjects,id'],
            'classrooms' => ['required', 'array', 'min:1'],
            'classrooms.*' => ['integer', Rule::in($classroomIds)],
            'homeroom_classroom_id' => ['nullable', 'required_if:role_choice,guru_wali', 'integer', Rule::in($freeHomeroomIds)],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'role_choice.required' => 'Pilih jenis pendaftaran: Guru atau Guru sekaligus Wali Kelas.',
            'subjects.required' => 'Pilih minimal satu mata pelajaran yang Anda ampu.',
            'classrooms.required' => 'Pilih minimal satu kelas yang Anda ajar.',
            'homeroom_classroom_id.required_if' => 'Pilih kelas yang akan menjadi tanggung jawab Anda sebagai wali kelas.',
            'homeroom_classroom_id.in' => 'Kelas tersebut sudah memiliki wali kelas. Pilih kelas lain.',
            'username.required_without' => 'Isi username atau email untuk akun Anda.',
            'email.required_without' => 'Isi username atau email untuk akun Anda.',
        ], $this->attributes());

        // Pastikan minimal ada satu pasangan mapel-kelas yang sesuai program keahlian.
        $subjects = Subject::whereIn('id', $data['subjects'])->get();
        $classes = Classroom::whereIn('id', $data['classrooms'])->get();
        $validPairs = $subjects->sum(fn ($s) => $classes->filter(fn ($c) => TeacherApplicationService::pairMakesSense($s, $c))->count());
        if ($validPairs === 0) {
            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors([
                'classrooms' => 'Mapel kejuruan yang dipilih tidak sesuai dengan program keahlian kelas yang dipilih.',
            ]);
        }

        $user = DB::transaction(function () use ($data, $request, $applications) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $this->registrationUsername($data['username'] ?? null, $data['email'] ?? null),
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'guru',
                'is_active' => true,
                'approval_status' => 'pending',
            ]);

            $teacher = Teacher::create(['user_id' => $user->id, 'name' => $data['name']]);

            $applications->submit(
                $teacher,
                $data['subjects'],
                $data['classrooms'],
                $data['role_choice'] === 'guru_wali' ? (int) $data['homeroom_classroom_id'] : null,
                $data['note'] ?? null
            );

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.status')
            ->with('success', 'Pendaftaran terkirim. Admin akan meninjau pengajuan Anda.');
    }

    /** Kelas pada tahun ajaran aktif, diurutkan X → XII lalu nama. */
    protected function classrooms(): Collection
    {
        $year = AcademicYear::current();

        return Classroom::with('studyProgram')
            ->when($year, fn ($q) => $q->where('academic_year_id', $year->id))
            ->orderBy('grade_level')->orderBy('name')
            ->get();
    }

    /** Create a unique internal username when someone registers with email only. */
    protected function registrationUsername(?string $username, ?string $email): string
    {
        if ($username !== null && $username !== '') {
            return $username;
        }

        $localPart = str_replace(['.', '+'], '_', Str::before((string) $email, '@'));
        $base = Str::slug($localPart, '_');
        if (strlen($base) < 3) {
            $base = 'user_'.$base;
        }
        $base = substr($base, 0, 55);
        $candidate = $base;
        $suffix = 2;

        while (User::where('username', $candidate)->exists()) {
            $tail = (string) $suffix++;
            $candidate = substr($base, 0, 60 - strlen($tail)).$tail;
        }

        return $candidate;
    }

    protected function attributes(): array
    {
        return [
            'name' => 'nama lengkap', 'username' => 'username', 'email' => 'email', 'password' => 'kata sandi',
            'classroom_id' => 'kelas', 'subjects' => 'mata pelajaran', 'classrooms' => 'kelas yang diajar',
            'homeroom_classroom_id' => 'kelas perwalian', 'note' => 'catatan', 'role_choice' => 'jenis pendaftaran',
        ];
    }
}
