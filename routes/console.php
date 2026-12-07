<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bpit:admin {email} {--revoke : Admin-Berechtigung entziehen}', function (string $email): int {
    $user = \App\Models\User::where('email', $email)->first();

    if (! $user) {
        $this->error('Konto nicht gefunden.');

        return 1;
    }

    $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();
    $this->info($user->is_admin ? 'Admin-Berechtigung erteilt.' : 'Admin-Berechtigung entzogen.');

    return 0;
})->purpose('Verwaltet die Admin-Berechtigung eines vorhandenen BPIT-Kontos');

Artisan::command('bpit:import-exercises {file : JSON-Datei nach dem bisherigen Lernformat} {--publish : Neue Einheiten sofort veröffentlichen}', function (string $file): int {
    try {
        $items = json_decode(\Illuminate\Support\Facades\File::get($file), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($items) || array_is_list($items)) {
            throw new \InvalidArgumentException('Erwartet wird ein JSON-Objekt mit Lerneinheiten nach ID.');
        }

        $exercises = [];
        foreach ($items as $id => $item) {
            if (! is_array($item) || ! array_key_exists('track', $item)) {
                throw new \InvalidArgumentException("Ungültige Lerneinheit: {$id}");
            }

            $track = \Illuminate\Support\Arr::pull($item, 'track');
            $section = \Illuminate\Support\Arr::pull($item, 'exam_section');
            $row = \App\Learning\ExerciseInput::row([
                'id' => $id,
                'track' => $track,
                'exam_section' => $section ?? ($id === 'project-objective-v1' && $track === null ? 13 : null),
                'position' => count($exercises) + 1,
                'content' => $item,
            ]);
            $exercises[] = [...$row, 'published' => (bool) $this->option('publish') && $row['exam_section'] !== null];
        }
    } catch (\Illuminate\Contracts\Filesystem\FileNotFoundException|\JsonException|\InvalidArgumentException|\Illuminate\Validation\ValidationException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    \Illuminate\Support\Facades\DB::transaction(function () use ($exercises): void {
        foreach (array_chunk($exercises, 100) as $chunk) {
            \App\Models\LearningExercise::upsert($chunk, ['id'], ['id']);
        }
    });

    $this->info('Import abgeschlossen. Vorhandene Einheiten behalten ihren Inhalt und Veröffentlichungsstatus.');

    return 0;
})->purpose('Übernimmt Lerneinheiten aus einer lokalen JSON-Datei in die Datenbank');
