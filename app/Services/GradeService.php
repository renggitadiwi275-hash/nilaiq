<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Remedial;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Seluruh logika perhitungan nilai NILAIQ ada di sini:
 *  - nilai akhir = Σ(nilai komponen × bobot) / 100 (bobot wajib total 100%)
 *  - nilai efektif setelah remedial (maksimal sama dengan KKM)
 *  - predikat A/B/C/D berbasis interval KKM
 *  - status ketuntasan, capaian kompetensi, tren bulanan, distribusi nilai
 */
class GradeService
{
    public const PREDICATE_LABELS = [
        'A' => 'Sangat Baik',
        'B' => 'Baik',
        'C' => 'Cukup',
        'D' => 'Perlu Bimbingan',
    ];

    public const ASPECTS = ['teori' => 'Teori', 'praktik' => 'Praktik', 'proyek' => 'Proyek'];

    // ------------------------------------------------------------------ Aturan dasar

    /**
     * Predikat berbasis KKM: interval = (100 − KKM) / 3.
     * D: < KKM, C: KKM s.d. KKM+i, B: KKM+i s.d. KKM+2i, A: ≥ KKM+2i.
     */
    public static function predicate(?float $score, float $kkm): ?string
    {
        if ($score === null) {
            return null;
        }

        $interval = max((100 - $kkm) / 3, 0.01);

        if ($score < $kkm) {
            return 'D';
        }
        if ($score < $kkm + $interval) {
            return 'C';
        }
        if ($score < $kkm + 2 * $interval) {
            return 'B';
        }

        return 'A';
    }

    /** Rentang nilai tiap predikat untuk ditampilkan sebagai keterangan. */
    public static function predicateRanges(float $kkm): array
    {
        $i = (100 - $kkm) / 3;

        return [
            'A' => [round($kkm + 2 * $i, 2), 100],
            'B' => [round($kkm + $i, 2), round($kkm + 2 * $i, 2)],
            'C' => [$kkm, round($kkm + $i, 2)],
            'D' => [0, $kkm],
        ];
    }

    public static function weightTotal(Collection $components): float
    {
        return round((float) $components->sum('weight'), 2);
    }

    /**
     * Nilai akhir berbobot. Null jika bobot ≠ 100% atau ada komponen yang belum dinilai.
     *
     * @param  array<int, float|null>  $scores  [component_id => score]
     */
    public static function weightedFinal(Collection $components, array $scores): ?float
    {
        if ($components->isEmpty() || abs(self::weightTotal($components) - 100) > 0.01) {
            return null;
        }

        $sum = 0.0;
        foreach ($components as $component) {
            $score = $scores[$component->id] ?? null;
            if ($score === null) {
                return null;
            }
            $sum += (float) $score * (float) $component->weight;
        }

        return round($sum / 100, 2);
    }

    /**
     * Nilai efektif setelah remedial selesai: max(nilai awal, min(nilai remedial, KKM)).
     */
    public static function effective(?float $final, ?Remedial $remedial, float $kkm): ?float
    {
        if ($final === null) {
            return null;
        }

        if ($remedial && $remedial->status === 'selesai' && $remedial->remedial_score !== null) {
            return round(max($final, min((float) $remedial->remedial_score, $kkm)), 2);
        }

        return $final;
    }

    /** Satu baris hasil (satu siswa × satu mapel). */
    public static function row(TeachingAssignment $ta, array $scores, ?Remedial $remedial): array
    {
        $kkm = (float) $ta->subject->kkm;
        $final = self::weightedFinal($ta->components, $scores);
        $effective = self::effective($final, $remedial, $kkm);

        return [
            'assignment' => $ta,
            'subject' => $ta->subject,
            'kkm' => $kkm,
            'scores' => $scores,
            'filled' => count(array_filter($scores, fn ($v) => $v !== null)),
            'component_count' => $ta->components->count(),
            'weights_valid' => $ta->weightsValid(),
            'final' => $final,
            'effective' => $effective,
            'predicate' => self::predicate($effective, $kkm),
            'passed' => $effective === null ? null : $effective >= $kkm,
            'remedial' => $remedial,
        ];
    }

    // ------------------------------------------------------------------ Kumpulan data

    /** Matriks nilai semua siswa untuk satu penugasan mengajar. */
    public function matrix(TeachingAssignment $ta): Collection
    {
        $ta->loadMissing(['components', 'subject', 'classroom']);

        $students = Student::where('classroom_id', $ta->classroom_id)
            ->where('status', 'aktif')->orderBy('name')->get();

        $grades = Grade::whereIn('assessment_component_id', $ta->components->pluck('id'))
            ->whereIn('student_id', $students->pluck('id'))
            ->get(['student_id', 'assessment_component_id', 'score']);

        $map = [];
        foreach ($grades as $g) {
            $map[$g->student_id][$g->assessment_component_id] = (float) $g->score;
        }

        $remedials = Remedial::where('teaching_assignment_id', $ta->id)->get()->keyBy('student_id');

        return $students->map(function (Student $student) use ($ta, $map, $remedials) {
            $scores = [];
            foreach ($ta->components as $component) {
                $scores[$component->id] = $map[$student->id][$component->id] ?? null;
            }

            return ['student' => $student] + self::row($ta, $scores, $remedials->get($student->id));
        });
    }

    /** Semua mapel milik satu siswa pada satu semester. */
    public function studentResults(Student $student, ?Semester $semester = null): Collection
    {
        $semester ??= Semester::current();
        if (! $semester || ! $student->classroom_id) {
            return collect();
        }

        $tas = $this->classAssignments($student->classroom_id, $semester->id);

        $grades = Grade::where('student_id', $student->id)
            ->whereIn('assessment_component_id', $tas->flatMap(fn ($t) => $t->components->pluck('id')))
            ->pluck('score', 'assessment_component_id');

        $remedials = Remedial::where('student_id', $student->id)
            ->whereIn('teaching_assignment_id', $tas->pluck('id'))
            ->get()->keyBy('teaching_assignment_id');

        return $tas->map(function (TeachingAssignment $ta) use ($grades, $remedials) {
            $scores = [];
            foreach ($ta->components as $component) {
                $scores[$component->id] = isset($grades[$component->id]) ? (float) $grades[$component->id] : null;
            }

            return self::row($ta, $scores, $remedials->get($ta->id));
        })->values();
    }

    /**
     * Rekap satu kelas: daftar mapel, siswa, dan sel hasil [student_id][ta_id].
     */
    public function classResults(Classroom $classroom, ?Semester $semester = null): array
    {
        $semester ??= Semester::current();
        $tas = $semester ? $this->classAssignments($classroom->id, $semester->id) : collect();
        $students = $classroom->students()->where('status', 'aktif')->orderBy('name')->get();

        $componentIds = $tas->flatMap(fn ($t) => $t->components->pluck('id'));
        $grades = Grade::whereIn('assessment_component_id', $componentIds)
            ->whereIn('student_id', $students->pluck('id'))
            ->get(['student_id', 'assessment_component_id', 'score']);

        $map = [];
        foreach ($grades as $g) {
            $map[$g->student_id][$g->assessment_component_id] = (float) $g->score;
        }

        $remedials = Remedial::whereIn('teaching_assignment_id', $tas->pluck('id'))->get()
            ->keyBy(fn ($r) => $r->student_id.'-'.$r->teaching_assignment_id);

        $cells = [];
        $summaries = [];
        foreach ($students as $student) {
            $rows = [];
            foreach ($tas as $ta) {
                $scores = [];
                foreach ($ta->components as $component) {
                    $scores[$component->id] = $map[$student->id][$component->id] ?? null;
                }
                $rows[$ta->id] = self::row($ta, $scores, $remedials->get($student->id.'-'.$ta->id));
            }
            $cells[$student->id] = $rows;
            $summaries[$student->id] = self::summarize($rows);
        }

        return [
            'assignments' => $tas,
            'students' => $students,
            'cells' => $cells,
            'summaries' => $summaries,
        ];
    }

    /** Penugasan mengajar suatu kelas, diurutkan: umum lalu kejuruan. */
    public function classAssignments(int $classroomId, int $semesterId): Collection
    {
        return TeachingAssignment::with(['components', 'subject', 'teacher'])
            ->where('classroom_id', $classroomId)
            ->where('semester_id', $semesterId)
            ->get()
            ->sortBy(fn ($t) => ($t->subject->group === 'umum' ? '0' : '1').$t->subject->name)
            ->values();
    }

    // ------------------------------------------------------------------ Ringkasan & analisis

    /** Rata-rata, jumlah mapel tuntas & remedial dari kumpulan baris hasil. */
    public static function summarize(iterable $rows): array
    {
        $rows = collect($rows);
        $finals = $rows->pluck('effective')->filter(fn ($v) => $v !== null);

        return [
            'average' => $finals->count() ? round($finals->avg(), 2) : null,
            'passed' => $rows->filter(fn ($r) => $r['passed'] === true)->count(),
            'failed' => $rows->filter(fn ($r) => $r['passed'] === false)->count(),
            'complete' => $finals->count(),
            'total' => $rows->count(),
        ];
    }

    /** Capaian kompetensi per aspek (teori/praktik/proyek) dalam persen 0–100. */
    public static function competencies(iterable $rows): array
    {
        $acc = ['teori' => [0, 0], 'praktik' => [0, 0], 'proyek' => [0, 0]];

        foreach ($rows as $row) {
            foreach ($row['assignment']->components as $component) {
                $score = $row['scores'][$component->id] ?? null;
                if ($score === null || ! isset($acc[$component->aspect])) {
                    continue;
                }
                $acc[$component->aspect][0] += $score * $component->weight;
                $acc[$component->aspect][1] += $component->weight;
            }
        }

        return array_map(fn ($a) => $a[1] > 0 ? round($a[0] / $a[1], 1) : null, $acc);
    }

    /** Tren rata-rata nilai per bulan berdasarkan tanggal pelaksanaan komponen. */
    public static function monthlyTrend(iterable $rows, int $months = 6): array
    {
        $buckets = [];
        foreach ($rows as $row) {
            foreach ($row['assignment']->components as $component) {
                $score = $row['scores'][$component->id] ?? null;
                if ($score === null || ! $component->assessed_on) {
                    continue;
                }
                $buckets[$component->assessed_on->format('Y-m')][] = $score;
            }
        }

        ksort($buckets);
        $buckets = array_slice($buckets, -$months, null, true);

        $labels = [];
        $values = [];
        foreach ($buckets as $key => $scores) {
            $labels[] = Carbon::createFromFormat('Y-m-d', $key.'-01')->locale('id')->translatedFormat('M');
            $values[] = round(array_sum($scores) / count($scores), 1);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /** Distribusi nilai akhir ke dalam lima rentang. */
    public static function distribution(iterable $finals): array
    {
        $bins = ['< 60' => 0, '60–69' => 0, '70–79' => 0, '80–89' => 0, '90–100' => 0];

        foreach ($finals as $value) {
            if ($value === null) {
                continue;
            }
            $key = match (true) {
                $value < 60 => '< 60',
                $value < 70 => '60–69',
                $value < 80 => '70–79',
                $value < 90 => '80–89',
                default => '90–100',
            };
            $bins[$key]++;
        }

        return ['labels' => array_keys($bins), 'values' => array_values($bins)];
    }

    /** Statistik ringkas untuk matriks satu penugasan. */
    public static function matrixStats(Collection $matrix): array
    {
        $finals = $matrix->pluck('effective')->filter(fn ($v) => $v !== null)->values();
        $passed = $matrix->filter(fn ($r) => $r['passed'] === true)->count();
        $graded = $finals->count();

        return [
            'students' => $matrix->count(),
            'graded' => $graded,
            'average' => $graded ? round($finals->avg(), 2) : null,
            'max' => $graded ? $finals->max() : null,
            'min' => $graded ? $finals->min() : null,
            'passed' => $passed,
            'failed' => $matrix->filter(fn ($r) => $r['passed'] === false)->count(),
            'pass_rate' => $graded ? round($passed / $graded * 100, 1) : null,
            'predicates' => collect(['A', 'B', 'C', 'D'])->mapWithKeys(
                fn ($p) => [$p => $matrix->where('predicate', $p)->count()]
            )->all(),
        ];
    }

    /** Deskripsi capaian otomatis untuk rapor. */
    public static function describe(array $row): string
    {
        $subject = $row['subject']->name;
        $comp = self::competencies([$row]);
        $comp = array_filter($comp, fn ($v) => $v !== null);
        arsort($comp);
        $strength = $comp ? self::ASPECTS[array_key_first($comp)] : null;

        $text = match ($row['predicate']) {
            'A' => "Menunjukkan penguasaan yang sangat baik pada {$subject}",
            'B' => "Menunjukkan penguasaan yang baik pada {$subject}",
            'C' => "Cukup menguasai kompetensi {$subject}",
            'D' => "Perlu bimbingan untuk mencapai KKM pada {$subject}",
            default => "Nilai {$subject} belum lengkap",
        };

        if ($strength && $row['predicate']) {
            $text .= ', terutama pada aspek '.strtolower($strength);
        }

        return $text.'.';
    }
}
