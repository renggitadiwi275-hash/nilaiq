<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\GradeHistory;
use App\Models\Remedial;
use App\Models\TeachingAssignment;
use App\Services\GradeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RemedialController extends Controller
{
    use InteractsWithTeacher;

    public function index(Request $request, GradeService $grades)
    {
        $tas = $this->myAssignments();
        $selected = $request->filled('penugasan') ? $tas->firstWhere('id', (int) $request->query('penugasan')) : null;

        // Siswa di bawah KKM yang belum dijadwalkan remedial (dihitung dari nilai sebenarnya).
        $candidates = collect();
        foreach ($selected ? collect([$selected]) : $tas as $ta) {
            foreach ($grades->matrix($ta) as $row) {
                if ($row['final'] !== null && $row['final'] < $row['kkm'] && ! $row['remedial']) {
                    $candidates->push($row);
                }
            }
        }

        $term = $request->query('q');
        $remedials = Remedial::with(['student', 'teachingAssignment.subject', 'teachingAssignment.classroom'])
            ->whereIn('teaching_assignment_id', $selected ? [$selected->id] : $tas->pluck('id'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($term, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('name', 'like', "%{$term}%")))
            ->latest('scheduled_at')
            ->paginate(10)
            ->withQueryString();

        return view('guru.remedials.index', compact('tas', 'selected', 'candidates', 'remedials'));
    }

    public function store(Request $request, GradeService $grades)
    {
        $data = $request->validate([
            'teaching_assignment_id' => ['required', Rule::in($this->teachingQuery()->pluck('id')->all())],
            'student_id' => ['required', 'integer'],
            'scheduled_at' => ['required', 'date'],
            'method' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['scheduled_at' => 'jadwal', 'method' => 'bentuk remedial', 'notes' => 'catatan']);

        $ta = $this->authorizeTeaching(TeachingAssignment::findOrFail($data['teaching_assignment_id']));
        $row = $grades->matrix($ta)->first(fn ($r) => $r['student']->id === (int) $data['student_id']);

        if (! $row || $row['final'] === null || $row['final'] >= $row['kkm']) {
            return back()->with('error', 'Remedial hanya untuk siswa dengan nilai akhir di bawah KKM.');
        }

        Remedial::updateOrCreate(
            ['student_id' => $row['student']->id, 'teaching_assignment_id' => $ta->id],
            [
                'original_score' => $row['final'],
                'status' => 'dijadwalkan',
                'scheduled_at' => $data['scheduled_at'],
                'method' => $data['method'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]
        );

        AppNotification::send(
            $row['student']->user_id,
            'Jadwal remedial '.$ta->subject->name,
            'Remedial dijadwalkan '.nq_date($data['scheduled_at'], 'd M Y H:i').'. Persiapkan dirimu ya!',
            'remedial',
            '/siswa/evaluasi'
        );

        return back()->with('success', 'Remedial untuk '.$row['student']->name.' berhasil dijadwalkan.');
    }

    public function update(Request $request, Remedial $remedial)
    {
        $ta = $this->authorizeTeaching($remedial->teachingAssignment);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Remedial::STATUSES))],
            'remedial_score' => ['nullable', 'required_if:status,selesai', 'numeric', 'min:0', 'max:100'],
            'scheduled_at' => ['required', 'date'],
            'method' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'remedial_score.required_if' => 'Nilai remedial wajib diisi jika status selesai.',
        ], ['remedial_score' => 'nilai remedial', 'scheduled_at' => 'jadwal']);

        $oldScore = $remedial->remedial_score !== null ? (float) $remedial->remedial_score : null;
        $remedial->update($data + ['completed_at' => $data['status'] === 'selesai' ? now() : null]);

        $newScore = $remedial->remedial_score !== null ? (float) $remedial->remedial_score : null;
        if ($oldScore !== $newScore) {
            GradeHistory::create([
                'teaching_assignment_id' => $ta->id,
                'student_id' => $remedial->student_id,
                'assessment_component_id' => null,
                'component_name' => 'Nilai remedial',
                'old_score' => $oldScore,
                'new_score' => $newScore,
                'action' => 'remedial',
                'changed_by' => $request->user()->id,
            ]);
        }

        if ($data['status'] === 'selesai') {
            $effective = GradeService::effective($remedial->original_score, $remedial, (float) $ta->subject->kkm);
            AppNotification::send(
                $remedial->student->user_id,
                'Hasil remedial '.$ta->subject->name,
                'Nilai remedial '.nq_num($data['remedial_score']).' · nilai akhir menjadi '.nq_num($effective).'.',
                'remedial',
                '/siswa/evaluasi'
            );
        }

        return back()->with($data['status'] === 'selesai' ? 'celebrate' : 'success', 'Data remedial '.$remedial->student->name.' tersimpan.');
    }

    public function destroy(Remedial $remedial)
    {
        $this->authorizeTeaching($remedial->teachingAssignment);
        $remedial->delete();

        return back()->with('success', 'Data remedial telah dihapus.');
    }
}
