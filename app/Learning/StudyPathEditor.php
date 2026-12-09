<?php

namespace App\Learning;

use App\Models\LearningExercise;
use App\Models\StudyPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class StudyPathEditor
{
    public function setPublication(StudyPath $path, bool $published): StudyPath
    {
        return DB::transaction(function () use ($path, $published): StudyPath {
            $current = StudyPath::query()->lockForUpdate()->findOrFail($path->id);
            if ($published) {
                return $this->save($current, [...$current->toArray(), 'published' => true]);
            }
            $current->forceFill(['published' => false])->save();

            return $current;
        });
    }

    public function save(StudyPath $path, array $input): StudyPath
    {
        $requiresSteps = Rule::requiredIf((bool) ($input['published'] ?? false));
        $data = Validator::validate($input, [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'track' => ['present', 'nullable', Rule::in(array_keys(config('learning.tracks')))],
            'published' => ['required', 'boolean'],
            'sections' => ['present', 'array', 'list', 'max:40', $requiresSteps],
            'sections.*' => ['required', 'array:title,steps'],
            'sections.*.title' => ['required', 'string', 'max:255'],
            'sections.*.steps' => ['present', 'array', 'list', 'max:40', $requiresSteps],
            'sections.*.steps.*' => ['required', 'array:key,title,exercise_id,intro,transfer,children'],
            'sections.*.steps.*.key' => ['required', 'uuid', 'distinct'],
            'sections.*.steps.*.title' => ['required', 'string', 'max:255'],
            'sections.*.steps.*.exercise_id' => ['nullable', 'string', 'max:80'],
            'sections.*.steps.*.intro' => ['nullable', 'string', 'max:24000'],
            'sections.*.steps.*.transfer' => ['nullable', 'string', 'max:24000'],
            'sections.*.steps.*.children' => ['sometimes', 'array', 'list', 'max:40'],
            'sections.*.steps.*.children.*' => ['required', 'array:key,title,exercise_id,intro,transfer'],
            'sections.*.steps.*.children.*.key' => ['required', 'uuid', 'distinct'],
            'sections.*.steps.*.children.*.title' => ['required', 'string', 'max:255'],
            'sections.*.steps.*.children.*.exercise_id' => ['nullable', 'string', 'max:80'],
            'sections.*.steps.*.children.*.intro' => ['nullable', 'string', 'max:24000'],
            'sections.*.steps.*.children.*.transfer' => ['nullable', 'string', 'max:24000'],
        ]);

        return DB::transaction(function () use ($path, $data): StudyPath {
            $ordered = collect(StudyPath::orderedSteps($data['sections']));
            if ($ordered->pluck('key')->map(fn (string $key) => strtolower($key))->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['sections' => 'Jede Aufgabe und Unteraufgabe braucht eine eindeutige UUID.']);
            }
            $ids = $ordered->pluck('exercise_id')->filter()->unique()->values();
            $exercises = LearningExercise::query()->whereKey($ids->all())->get()->keyBy('id');

            foreach ($data['sections'] as $s => &$section) {
                foreach ($section['steps'] as $i => &$step) {
                    $field = "sections.$s.steps.$i";
                    $step = $this->cleanStep($step, $field, $exercises, $data['track']);
                    foreach ($step['children'] ?? [] as $j => $child) {
                        $step['children'][$j] = $this->cleanStep($child, "$field.children.$j", $exercises, $data['track']);
                    }
                }
                unset($step);
            }
            unset($section);

            $path->forceFill($data)->save();

            return $path;
        });
    }

    private function cleanStep(array $step, string $field, Collection $exercises, ?string $track): array
    {
        $step['intro'] = RichText::clean($step['intro'] ?? null);
        $step['transfer'] = RichText::clean($step['transfer'] ?? null);
        $step['exercise_id'] = $step['exercise_id'] ?? null;

        if ($step['exercise_id'] === null) {
            if (empty($step['children']) && trim(html_entity_decode(strip_tags(($step['intro'] ?? '').($step['transfer'] ?? '')))) === '') {
                throw ValidationException::withMessages(["$field.exercise_id" => 'Ergänze einen Text, eine Unteraufgabe oder eine Lerneinheit.']);
            }
        } else {
            $exercise = $exercises->get($step['exercise_id']);
            if (! $exercise || ($track !== null && $exercise->track !== null && $exercise->track !== $track)) {
                throw ValidationException::withMessages(["$field.exercise_id" => 'Diese Lerneinheit passt nicht zur Vertiefung des Lernpfads.']);
            }
        }

        return $step;
    }
}
