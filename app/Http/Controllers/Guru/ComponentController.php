<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\AssessmentComponent;
use App\Models\Grade;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan komponen penilaian & bobot. Seluruh komponen disimpan sekaligus
 * dan total bobot WAJIB tepat 100%.
 */
class ComponentController extends Controller
{
    use InteractsWithTeacher;

    public function index(TeachingAssignment $teachingAssignment)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);
        $gradeCounts = Grade::whereIn('assessment_component_id', $ta->components->pluck('id'))
            ->selectRaw('assessment_component_id, COUNT(*) as total')
            ->groupBy('assessment_component_id')
            ->pluck('total', 'assessment_component_id');

        return view('guru.components.index', compact('ta', 'gradeCounts'));
    }

    public function sync(Request $request, TeachingAssignment $teachingAssignment)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);
        $existingIds = $ta->components->pluck('id')->all();

        $data = $request->validate([
            'components' => ['required', 'array', 'min:1', 'max:10'],
            'components.*.id' => ['nullable', 'integer', Rule::in($existingIds)],
            'components.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'components.*.aspect' => ['required', Rule::in(array_keys(AssessmentComponent::ASPECTS))],
            'components.*.weight' => ['required', 'numeric', 'min:1', 'max:100'],
            'components.*.assessed_on' => ['nullable', 'date'],
        ], [
            'components.*.name.distinct' => 'Nama komponen tidak boleh sama.',
        ], [
            'components.*.name' => 'nama komponen', 'components.*.aspect' => 'aspek',
            'components.*.weight' => 'bobot', 'components.*.assessed_on' => 'tanggal penilaian',
        ]);

        $total = round(collect($data['components'])->sum(fn ($c) => (float) $c['weight']), 2);
        if (abs($total - 100) > 0.01) {
            throw ValidationException::withMessages([
                'components' => 'Total bobot harus tepat 100%. Total saat ini: '.nq_num($total, 2).'%.',
            ]);
        }

        DB::transaction(function () use ($ta, $data, $existingIds) {
            $keep = [];
            foreach (array_values($data['components']) as $i => $row) {
                $values = [
                    'name' => $row['name'],
                    'aspect' => $row['aspect'],
                    'weight' => $row['weight'],
                    'assessed_on' => $row['assessed_on'] ?? null,
                    'sort_order' => $i + 1,
                ];

                if (! empty($row['id'])) {
                    AssessmentComponent::whereKey($row['id'])->update($values);
                    $keep[] = (int) $row['id'];
                } else {
                    $keep[] = $ta->components()->create($values)->id;
                }
            }

            // Komponen yang dihapus dari form ikut dihapus beserta nilainya.
            AssessmentComponent::whereIn('id', array_diff($existingIds, $keep))->delete();
        });

        return redirect()->route('guru.components.index', $ta)
            ->with('celebrate', 'Komponen & bobot penilaian tersimpan. Total bobot 100%.');
    }

    public function template(TeachingAssignment $teachingAssignment)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);

        if (Grade::whereIn('assessment_component_id', $ta->components->pluck('id'))->exists()) {
            return back()->with('error', 'Template tidak dapat diterapkan karena sudah ada nilai yang diinput.');
        }

        DB::transaction(function () use ($ta) {
            $ta->components()->delete();
            $ta->applyDefaultComponents();
        });

        return back()->with('success', 'Template bobot bawaan diterapkan: '.TeachingAssignment::defaultTemplateLabel().'.');
    }
}
