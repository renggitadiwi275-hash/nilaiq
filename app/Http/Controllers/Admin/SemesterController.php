<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SemesterController extends Controller
{
    public function create(Request $request)
    {
        return view('admin.semesters.form', [
            'semester' => new Semester(['academic_year_id' => $request->query('tahun'), 'name' => 'Ganjil']),
            'years' => AcademicYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $semester = Semester::create($this->validated($request) + ['is_active' => false]);

        return redirect()->route('admin.tahun-ajaran.index')->with('celebrate', 'Semester '.$semester->name.' berhasil ditambahkan.');
    }

    public function edit(Semester $semester)
    {
        return view('admin.semesters.form', [
            'semester' => $semester,
            'years' => AcademicYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function update(Request $request, Semester $semester)
    {
        $semester->update($this->validated($request, $semester));

        return redirect()->route('admin.tahun-ajaran.index')->with('success', 'Semester berhasil diperbarui.');
    }

    public function destroy(Semester $semester)
    {
        if ($semester->teachingAssignments()->exists()) {
            return back()->with('error', 'Semester masih memiliki penugasan guru dan nilai.');
        }

        $semester->delete();
        Semester::forgetCurrent();

        return back()->with('success', 'Semester telah dihapus.');
    }

    public function activate(Semester $semester)
    {
        DB::transaction(function () use ($semester) {
            Semester::query()->update(['is_active' => false]);
            $semester->update(['is_active' => true]);
            AcademicYear::query()->update(['is_active' => false]);
            $semester->academicYear()->update(['is_active' => true]);
        });
        Semester::forgetCurrent();

        return back()->with('success', 'Semester '.$semester->name.' '.$semester->academicYear->name.' sekarang aktif.');
    }

    protected function validated(Request $request, ?Semester $semester = null): array
    {
        return $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => ['required', 'in:Ganjil,Genap',
                Rule::unique('semesters', 'name')->where('academic_year_id', $request->input('academic_year_id'))->ignore($semester?->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ], [
            'name.unique' => 'Semester tersebut sudah ada pada tahun ajaran yang dipilih.',
        ], ['academic_year_id' => 'tahun ajaran', 'name' => 'semester', 'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai']);
    }
}
