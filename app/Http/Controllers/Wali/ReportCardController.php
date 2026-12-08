<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Concerns\InteractsWithHomeroom;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\Student;
use App\Services\GradeService;
use App\Services\ReportCardService;
use Illuminate\Http\Request;

class ReportCardController extends Controller
{
    use InteractsWithHomeroom;

    public function index(Request $request, GradeService $grades)
    {
        $classroom = $this->homeroom();
        $semester = Semester::current();
        $result = $grades->classResults($classroom, $semester);

        $cards = $semester
            ? ReportCard::where('semester_id', $semester->id)->whereIn('student_id', $result['students']->pluck('id'))->get()->keyBy('student_id')
            : collect();

        $status = $request->query('status');
        $students = $result['students']->filter(function ($s) use ($cards, $status) {
            $current = $cards->get($s->id)?->status ?? 'draft';

            return ! $status || $status === $current;
        });

        return view('wali.report-cards.index', [
            'classroom' => $classroom,
            'semester' => $semester,
            'students' => $students,
            'summaries' => $result['summaries'],
            'cells' => $result['cells'],
            'cards' => $cards,
            'counts' => [
                'draft' => $result['students']->count() - $cards->whereIn('status', ['diperiksa', 'divalidasi'])->count(),
                'diperiksa' => $cards->where('status', 'diperiksa')->count(),
                'divalidasi' => $cards->where('status', 'divalidasi')->count(),
            ],
        ]);
    }

    public function edit(Student $student, ReportCardService $service)
    {
        $this->authorizeStudent($student);
        $data = $service->build($student);

        return view('wali.report-cards.edit', $data + ['complete' => ReportCardService::isComplete($data)]);
    }

    public function update(Request $request, Student $student, ReportCardService $service)
    {
        $this->authorizeStudent($student);
        $semester = Semester::current();
        abort_unless($semester, 404);

        $data = $request->validate([
            'sick' => ['required', 'integer', 'min:0', 'max:200'],
            'permit' => ['required', 'integer', 'min:0', 'max:200'],
            'absent' => ['required', 'integer', 'min:0', 'max:200'],
            'homeroom_note' => ['nullable', 'string', 'max:1000'],
        ], [], ['sick' => 'sakit', 'permit' => 'izin', 'absent' => 'tanpa keterangan', 'homeroom_note' => 'catatan wali kelas']);

        $card = $service->card($student, $semester);
        if ($card->status === 'divalidasi') {
            return back()->with('error', 'Rapor sudah divalidasi. Batalkan validasi terlebih dahulu untuk mengubah.');
        }

        $card->fill($data + ['classroom_id' => $student->classroom_id])->save();

        return back()->with('success', 'Data rapor '.$student->name.' tersimpan.');
    }

    public function status(Request $request, Student $student, ReportCardService $service)
    {
        $this->authorizeStudent($student);
        $semester = Semester::current();
        abort_unless($semester, 404);

        $action = $request->validate(['action' => ['required', 'in:periksa,validasi,batal']])['action'];
        $data = $service->build($student, $semester);
        $card = $data['card'];

        if ($action === 'validasi' && ! ReportCardService::isComplete($data)) {
            return back()->with('error', 'Rapor belum dapat divalidasi: masih ada mata pelajaran yang nilainya belum lengkap.');
        }

        $card->classroom_id = $student->classroom_id;

        match ($action) {
            'periksa' => $card->fill(['status' => 'diperiksa', 'checked_at' => now(), 'validated_at' => null, 'validated_by' => null]),
            'validasi' => $card->fill(['status' => 'divalidasi', 'checked_at' => $card->checked_at ?? now(), 'validated_at' => now(), 'validated_by' => $request->user()->id]),
            // Validasi dibatalkan → kode QR lama tidak berlaku lagi.
            'batal' => $card->fill(['status' => 'diperiksa', 'validated_at' => null, 'validated_by' => null, 'verification_code' => null]),
        };
        $card->save();
        $card->ensureVerificationCode();

        if ($action === 'validasi') {
            AppNotification::send(
                $student->user_id,
                'Rapor '.$semester->label.' tersedia',
                'Rapor digitalmu sudah divalidasi wali kelas dan dapat diunduh.',
                'rapor',
                '/siswa/rapor'
            );
        }

        $messages = [
            'periksa' => 'Rapor '.$student->name.' ditandai sudah diperiksa.',
            'validasi' => 'Rapor '.$student->name.' berhasil divalidasi!',
            'batal' => 'Validasi rapor '.$student->name.' dibatalkan.',
        ];

        return back()->with($action === 'validasi' ? 'celebrate' : 'success', $messages[$action]);
    }

    public function preview(Student $student, ReportCardService $service)
    {
        $this->authorizeStudent($student);

        return view('shared.report-card-preview', $service->build($student) + [
            'backUrl' => route('wali.report-cards.edit', $student),
            'pdfUrl' => route('wali.report-cards.pdf', $student),
        ]);
    }

    public function pdf(Student $student, ReportCardService $service)
    {
        $this->authorizeStudent($student);

        return $service->download($student);
    }
}
