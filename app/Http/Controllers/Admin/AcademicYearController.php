<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    public function index(Request $request)
    {
        $years = AcademicYear::with(['semesters' => fn ($q) => $q->withCount('teachingAssignments')])
            ->withCount('classrooms')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->query('q').'%'))
            ->orderByDesc('start_date')
            ->paginate(6)
            ->withQueryString();

        return view('admin.academic-years.index', compact('years'));
    }

    public function create()
    {
        return view('admin.academic-years.form', ['year' => new AcademicYear()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $request) {
            $year = AcademicYear::create($data + ['is_active' => false]);

            // Buat otomatis semester Ganjil & Genap jika diminta.
            if ($request->boolean('generate_semesters')) {
                $mid = $year->start_date->copy()->addMonths(6)->startOfMonth();
                $year->semesters()->create(['name' => 'Ganjil', 'start_date' => $year->start_date, 'end_date' => $mid->copy()->subDay()]);
                $year->semesters()->create(['name' => 'Genap', 'start_date' => $mid, 'end_date' => $year->end_date]);
            }
        });

        return redirect()->route('admin.tahun-ajaran.index')->with('celebrate', 'Tahun ajaran '.$data['name'].' berhasil ditambahkan.');
    }

    public function edit(AcademicYear $academicYear)
    {
        return view('admin.academic-years.form', ['year' => $academicYear]);
    }

    public function update(Request $request, AcademicYear $academicYear)
    {
        $academicYear->update($this->validated($request, $academicYear));

        return redirect()->route('admin.tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function destroy(AcademicYear $academicYear)
    {
        if ($academicYear->classrooms()->exists()) {
            return back()->with('error', 'Tahun ajaran masih memiliki data kelas.');
        }
        if ($academicYear->semesters()->whereHas('teachingAssignments')->exists()) {
            return back()->with('error', 'Semester pada tahun ajaran ini masih memiliki penugasan guru.');
        }

        $academicYear->delete();

        return back()->with('success', 'Tahun ajaran telah dihapus.');
    }

    public function activate(AcademicYear $academicYear)
    {
        DB::transaction(function () use ($academicYear) {
            AcademicYear::query()->update(['is_active' => false]);
            $academicYear->update(['is_active' => true]);

            // Pastikan ada satu semester aktif di tahun ajaran ini.
            if (! $academicYear->semesters()->where('is_active', true)->exists() && ($first = $academicYear->semesters()->first())) {
                Semester::query()->update(['is_active' => false]);
                $first->update(['is_active' => true]);
            }
        });
        Semester::forgetCurrent();

        return back()->with('success', 'Tahun ajaran '.$academicYear->name.' sekarang aktif.');
    }

    protected function validated(Request $request, ?AcademicYear $year = null): array
    {
        return $request->validate([
            'name' => ['required', 'regex:/^\d{4}\/\d{4}$/', Rule::unique('academic_years', 'name')->ignore($year?->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ], [
            'name.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ], ['name' => 'tahun ajaran', 'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai']);
    }
}
