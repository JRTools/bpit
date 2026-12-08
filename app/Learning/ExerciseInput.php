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
            'content' => ['required', 'array:title,prompt,prompt_html,goal,reference,reference_url,case,explanation,example,hint,criteria,solution,blocks,formatted'],
            'content.title' => ['required', 'string', 'max:255'],
            'content.prompt' => ['required', 'string', 'max:12000'],
            'content.prompt_html' => ['sometimes', 'nullable', 'string', 'max:48000'],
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
            'content.blocks.*' => ['required', 'array:type,title,text,html'],
            'content.blocks.*.type' => ['required', Rule::in(['case', 'explanation', 'comparison', 'diagram', 'timeline', 'task', 'rubric'])],
            'content.blocks.*.title' => ['required', 'string', 'max:120'],
            'content.blocks.*.text' => ['present', 'nullable', 'string', 'max:8000'],
            'content.blocks.*.html' => ['sometimes', 'nullable', 'string', 'max:32000'],
            'content.formatted' => ['sometimes', 'array:goal,case,explanation,example,hint,criteria,solution'],
            'content.formatted.goal' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'content.formatted.explanation' => ['sometimes', 'nullable', 'string', 'max:120000'],
            'content.formatted.criteria' => ['sometimes', 'array', 'list', 'max:20'],
            'content.formatted.criteria.*' => ['nullable', 'string', 'max:16000'],
            ...array_fill_keys(
                ['content.formatted.case', 'content.formatted.example', 'content.formatted.hint', 'content.formatted.solution'],
                ['sometimes', 'nullable', 'string', 'max:48000'],
            ),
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

        if (isset($exercise['content']['prompt_html'])) {
            $exercise['content']['prompt_html'] = RichText::clean($exercise['content']['prompt_html']);
        }

        foreach ($exercise['content']['formatted'] ?? [] as $field => $value) {
            $exercise['content']['formatted'][$field] = $field === 'criteria'
                ? array_map(RichText::clean(...), array_slice($value, 0, count($exercise['content']['criteria'] ?? [])))
                : RichText::clean($value);
        }

        foreach ($exercise['content']['blocks'] ?? [] as $index => $block) {
            if ($block['type'] === 'diagram') {
                $definition = trim($block['text'] ?? '');
                if (str_contains($definition, '%%{')
                    || ! preg_match('/\A(?:flowchart|graph|sequenceDiagram|classDiagram|stateDiagram(?:-v2)?|erDiagram|gantt)(?:\s|\z)/', $definition)) {
                    throw ValidationException::withMessages([
                        "content.blocks.$index.text" => 'Verwende eine unterstützte Mermaid-Definition ohne Konfigurationsanweisungen.',
                    ]);
                }
                $exercise['content']['blocks'][$index]['text'] = $definition;
            }

            if (isset($block['html'])) {
                $exercise['content']['blocks'][$index]['html'] = $block['type'] === 'comparison'
                    ? null
                    : RichText::clean($block['html']);
            }
        }

        $exercise['content'] = json_encode($exercise['content'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return $exercise;
    }
}
