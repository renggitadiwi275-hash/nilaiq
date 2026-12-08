<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\StudyProgram;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    public function index(Request $request)
    {
        $classrooms = Classroom::with(['studyProgram', 'academicYear', 'homeroomTeacher'])
            ->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->query('q').'%'))
            ->when($request->filled('program'), fn ($q) => $q->where('study_program_id', $request->query('program')))
            ->when($request->filled('tingkat'), fn ($q) => $q->where('grade_level', $request->query('tingkat')))
            ->when($request->filled('tahun'), fn ($q) => $q->where('academic_year_id', $request->query('tahun')))
            ->orderBy('grade_level')->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.classrooms.index', [
            'classrooms' => $classrooms,
            'programs' => StudyProgram::orderBy('code')->get(),
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'currentYear' => AcademicYear::current(),
        ]);
    }

    /**
     * Buat banyak kelas sekaligus, mis. tingkat X–XII untuk program TKJ dengan
     * 2 rombel → X TKJ 1, X TKJ 2, XI TKJ 1, ... Kelas yang sudah ada dilewati.
     */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'levels' => ['required', 'array', 'min:1'],
            'levels.*' => ['in:10,11,12'],
            'programs' => ['required', 'array', 'min:1'],
            'programs.*' => ['integer', 'exists:study_programs,id'],
            'parallel' => ['required', 'integer', 'min:1', 'max:10'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:60'],
        ], [], [
            'levels' => 'tingkat', 'programs' => 'program keahlian', 'parallel' => 'jumlah rombel',
            'academic_year_id' => 'tahun ajaran', 'capacity' => 'kapasitas',
        ]);

        $programs = StudyProgram::whereIn('id', $data['programs'])->orderBy('code')->get();
        $created = [];
        $skipped = 0;

        DB::transaction(function () use ($data, $programs, &$created, &$skipped) {
            foreach (array_map('intval', $data['levels']) as $level) {
                foreach ($programs as $program) {
                    for ($n = 1; $n <= (int) $data['parallel']; $n++) {
                        $name = Classroom::LEVELS[$level].' '.$program->code.' '.$n;
                        $classroom = Classroom::firstOrCreate(
                            ['name' => $name, 'academic_year_id' => $data['academic_year_id']],
                            ['grade_level' => $level, 'study_program_id' => $program->id, 'capacity' => $data['capacity']]
                        );
                        $classroom->wasRecentlyCreated ? $created[] = $name : $skipped++;
                    }
                }
            }
        });

        if (! $created) {
            return back()->with('info', 'Tidak ada kelas baru: semua kelas yang dipilih sudah ada.');
        }

        return back()->with('celebrate', count($created).' kelas dibuat ('.implode(', ', array_slice($created, 0, 6)).(count($created) > 6 ? ', …' : '').')'
            .($skipped ? '. '.$skipped.' kelas sudah ada dan dilewati.' : '.'));
    }

    public function create()
    {
        return view('admin.classrooms.form', $this->formData(new Classroom([
            'grade_level' => 10,
            'capacity' => 36,
            'academic_year_id' => AcademicYear::current()?->id,
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            Classroom::create($data + ['homeroom_teacher_id' => null]);
        });

        return redirect()->route('admin.kelas.index')->with('celebrate', 'Kelas '.$data['name'].' berhasil ditambahkan.');
    }

    public function edit(Classroom $classroom)
    {
        return view('admin.classrooms.form', $this->formData($classroom));
    }

    public function update(Request $request, Classroom $classroom)
    {
        $data = $this->validated($request, $classroom);
        $previous = $classroom->homeroom_teacher_id;
        // Admin tidak menetapkan wali kelas; admin hanya dapat melepaskannya.
        if ($request->boolean('release_homeroom')) {
            $data['homeroom_teacher_id'] = null;
        }

        DB::transaction(function () use ($data, $classroom, $previous) {
            $classroom->update($data);
            $this->syncHomeroomRoles($classroom->homeroom_teacher_id, $previous);
        });

        return redirect()->route('admin.kelas.index')->with('success', 'Kelas '.$classroom->name.' berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom)
    {
        if ($classroom->students()->exists()) {
            return back()->with('error', 'Kelas masih memiliki siswa. Pindahkan siswa terlebih dahulu.');
        }

        $previous = $classroom->homeroom_teacher_id;
        $classroom->delete();
        $this->syncHomeroomRoles(null, $previous);

        return back()->with('success', 'Kelas '.$classroom->name.' telah dihapus.');
    }

    /**
     * Guru yang ditetapkan sebagai wali kelas otomatis mendapat akses wali kelas
     * (role wali_kelas) pada akun gurunya, dan kembali menjadi guru biasa bila
     * tidak lagi memegang kelas.
     */
    protected function syncHomeroomRoles(?int $newTeacherId, ?int $previousTeacherId): void
    {
        foreach (array_unique(array_filter([$newTeacherId, $previousTeacherId])) as $teacherId) {
            Teacher::with('user')->find($teacherId)?->syncRole();
        }
    }

    protected function formData(Classroom $classroom): array
    {
        return [
            'classroom' => $classroom,
            'programs' => StudyProgram::orderBy('name')->get(),
            'years' => AcademicYear::orderByDesc('start_date')->get(),
        ];
    }

    protected function validated(Request $request, ?Classroom $classroom = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:40',
                Rule::unique('classrooms', 'name')->where('academic_year_id', $request->input('academic_year_id'))->ignore($classroom?->id)],
            'grade_level' => ['required', 'in:10,11,12'],
            'study_program_id' => ['required', 'exists:study_programs,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:60'],
        ], [], [
            'name' => 'nama kelas', 'grade_level' => 'tingkat', 'study_program_id' => 'program keahlian',
            'academic_year_id' => 'tahun ajaran', 'homeroom_teacher_id' => 'wali kelas', 'capacity' => 'kapasitas',
        ]);
    }
}
