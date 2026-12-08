<?php

namespace App\Services;

use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentNote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

/**
 * Menyusun data rapor digital (dipakai untuk pratinjau HTML dan PDF).
 */
class ReportCardService
{
    public function __construct(protected GradeService $grades)
    {
    }

    public function card(Student $student, Semester $semester): ReportCard
    {
        return ReportCard::firstOrNew(
            ['student_id' => $student->id, 'semester_id' => $semester->id],
            ['classroom_id' => $student->classroom_id, 'status' => 'draft']
        );
    }

    public function build(Student $student, ?Semester $semester = null): array
    {
        $semester ??= Semester::current();
        $semester?->loadMissing('academicYear');
        $student->loadMissing(['classroom.studyProgram', 'classroom.homeroomTeacher']);

        $rows = $semester ? $this->grades->studentResults($student, $semester) : collect();
        $rows = $rows->map(fn ($r) => $r + ['description' => GradeService::describe($r)]);

        return [
            'student' => $student,
            'semester' => $semester,
            'classroom' => $student->classroom,
            'card' => $semester ? $this->card($student, $semester) : new ReportCard(['status' => 'draft']),
            'rows' => $rows,
            'groups' => $rows->groupBy(fn ($r) => $r['subject']->group),
            'summary' => GradeService::summarize($rows),
            'notes' => $semester
                ? StudentNote::where('student_id', $student->id)->where('semester_id', $semester->id)->latest('noted_on')->limit(3)->get()
                : collect(),
            'homeroom' => $student->classroom?->homeroomTeacher,
            'school' => [
                'name' => setting('school_name'),
                'npsn' => setting('school_npsn'),
                'address' => setting('school_address'),
                'city' => setting('school_city'),
                'principal' => setting('principal_name'),
                'principal_nip' => setting('principal_nip'),
                'logo' => setting('school_logo') ? public_path('uploads/'.setting('school_logo')) : null,
            ],
        ];
    }

    /** Apakah seluruh mapel sudah memiliki nilai akhir (syarat validasi rapor). */
    public static function isComplete(array $data): bool
    {
        return $data['rows']->isNotEmpty() && $data['rows']->every(fn ($r) => $r['effective'] !== null);
    }

    public function download(Student $student, ?Semester $semester = null)
    {
        $data = $this->build($student, $semester);
        $pdf = Pdf::loadView('pdf.report-card', $data)->setPaper('a4', 'portrait');

        return request()->boolean('preview') ? $pdf->stream('rapor-'.Str::slug($student->name).'-'.Str::slug($data['semester']?->label ?? 'semester').'.pdf') : $pdf->download('rapor-'.Str::slug($student->name).'-'.Str::slug($data['semester']?->label ?? 'semester').'.pdf');
    }
}
