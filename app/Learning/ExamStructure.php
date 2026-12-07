<?php

namespace App\Learning;

class ExamStructure
{
    /** @return array<int, array{title: string, track?: string}> */
    public static function areas(): array
    {
        $parts = config('exam.parts');

        return array_replace(...array_column($parts, 'areas'));
    }

    public static function areaForTrack(?string $track): ?int
    {
        if ($track === null) {
            return null;
        }

        foreach (self::areas() as $section => $area) {
            if (($area['track'] ?? null) === $track) {
                return $section;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function partsForTrack(?string $track): array
    {
        $parts = [];

        foreach (config('exam.parts') as $id => $part) {
            $areas = [];
            foreach ($part['areas'] as $section => $area) {
                if (! isset($area['track']) || $area['track'] === $track) {
                    $areas[] = ['section' => $section, 'title' => $area['title']];
                }
            }

            $parts[] = ['id' => $id, 'section' => $part['section'], 'title' => $part['title'], 'areas' => $areas];
        }

        return $parts;
    }
}
