<?php

namespace App\Learning;

use App\Models\LearningExercise;
use App\Models\StudyPath;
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
            'sections.*.steps.*' => ['required', 'array:key,title,exercise_id,intro,transfer'],
            'sections.*.steps.*.key' => ['required', 'uuid', 'distinct'],
            'sections.*.steps.*.title' => ['required', 'string', 'max:255'],
            'sections.*.steps.*.exercise_id' => ['nullable', 'string', 'max:80'],
            'sections.*.steps.*.intro' => ['nullable', 'string', 'max:24000'],
            'sections.*.steps.*.transfer' => ['nullable', 'string', 'max:24000'],
        ]);

        return DB::transaction(function () use ($path, $data): StudyPath {
            $ids = collect($data['sections'])->pluck('steps')->collapse()->pluck('exercise_id')->filter()->unique()->values();
            $exercises = LearningExercise::query()->whereKey($ids->all())->get()->keyBy('id');

            foreach ($data['sections'] as $s => &$section) {
                foreach ($section['steps'] as $i => &$step) {
                    $step['intro'] = RichText::clean($step['intro'] ?? null);
                    $step['transfer'] = RichText::clean($step['transfer'] ?? null);
                    $step['exercise_id'] = $step['exercise_id'] ?? null;
                    $field = "sections.$s.steps.$i.exercise_id";
                    if ($step['exercise_id'] === null) {
                        if (trim(html_entity_decode(strip_tags(($step['intro'] ?? '').($step['transfer'] ?? '')))) === '') {
                            throw ValidationException::withMessages([$field => 'Ergänze einen Text oder wähle eine Lerneinheit.']);
                        }

                        continue;
                    }

                    $exercise = $exercises->get($step['exercise_id']);
                    if (! $exercise || ($data['track'] !== null && $exercise->track !== null && $exercise->track !== $data['track'])) {
                        throw ValidationException::withMessages([$field => 'Diese Lerneinheit passt nicht zur Vertiefung des Lernpfads.']);
                    }
                }
                unset($step);
            }
            unset($section);

            $path->forceFill($data)->save();

            return $path;
        });
    }
}
