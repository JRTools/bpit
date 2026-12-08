<?php

namespace App\Learning;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExerciseInput
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'id' => ['required', 'string', 'max:80', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
            'track' => ['present', 'nullable', Rule::in(array_keys(config('learning.tracks')))],
            'exam_section' => ['sometimes', 'nullable', 'integer', Rule::in(array_keys(ExamStructure::areas()))],
            'position' => ['required', 'integer', 'between:0,65535'],
            'content' => ['required', 'array:title,prompt,goal,reference,reference_url,case,explanation,example,hint,criteria,solution,blocks'],
            'content.title' => ['required', 'string', 'max:255'],
            'content.prompt' => ['required', 'string', 'max:12000'],
            'content.goal' => ['sometimes', 'required', 'string', 'max:1000'],
            'content.reference' => ['sometimes', 'required', 'string', 'max:1000'],
            'content.reference_url' => ['sometimes', 'required', 'url:https', 'max:1000'],
            'content.case' => ['sometimes', 'required', 'string', 'max:12000'],
            'content.explanation' => ['sometimes', 'array', 'list', 'max:20'],
            'content.explanation.*' => ['required', 'string', 'max:4000'],
            'content.example' => ['sometimes', 'required', 'string', 'max:12000'],
            'content.hint' => ['sometimes', 'required', 'string', 'max:12000'],
            'content.criteria' => ['sometimes', 'array', 'list', 'max:20'],
            'content.criteria.*' => ['required', 'string', 'max:4000'],
            'content.blocks' => ['sometimes', 'array', 'list', 'max:24'],
            'content.blocks.*' => ['required', 'array:type,title,text'],
            'content.blocks.*.type' => ['required', Rule::in(['case', 'explanation', 'comparison', 'timeline', 'task', 'rubric'])],
            'content.blocks.*.title' => ['required', 'string', 'max:120'],
            'content.blocks.*.text' => ['present', 'nullable', 'string', 'max:8000'],
            'content.solution' => ['sometimes', 'required', 'string', 'max:12000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function row(array $data): array
    {
        $exercise = Validator::validate($data, self::rules());
        $exercise['exam_section'] = isset($exercise['exam_section'])
            ? (int) $exercise['exam_section']
            : ExamStructure::areaForTrack($exercise['track']);

        $requiredTrack = ExamStructure::areas()[$exercise['exam_section']]['track'] ?? null;
        if ($requiredTrack !== null && $requiredTrack !== $exercise['track']) {
            throw ValidationException::withMessages([
                'exam_section' => 'Der Spezialisierungsbereich muss zur Vertiefung der Lerneinheit passen.',
            ]);
        }

        $types = array_column($exercise['content']['blocks'] ?? [], 'type');
        foreach (['task', 'rubric'] as $type) {
            if (count(array_keys($types, $type, true)) > 1) {
                throw ValidationException::withMessages(['content.blocks' => 'Antwortaufgabe und Bewertungsraster sind jeweils einmal pro Einheit verfügbar.']);
            }
        }

        $exercise['content'] = json_encode($exercise['content'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return $exercise;
    }
}
