<?php

use App\Accounts\UserAdministration;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bpit:admin {email} {--revoke : Admin-Berechtigung entziehen}', function (string $email, UserAdministration $accounts): int {
    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error('Konto nicht gefunden.');

        return 1;
    }

    try {
        $accounts->update($user, ['role' => $this->option('revoke') ? ($user->is_trainer ? 'trainer' : 'member') : 'admin']);
    } catch (ValidationException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    $this->info($this->option('revoke') ? 'Admin-Berechtigung entzogen.' : 'Admin-Berechtigung erteilt.');

    return 0;
})->purpose('Verwaltet die Admin-Berechtigung eines vorhandenen BPIT-Kontos');

Artisan::command('bpit:user:list {--search= : Name oder E-Mail suchen}', function (UserAdministration $accounts): int {
    $rows = $accounts->query($this->option('search'))
        ->get(['id', 'name', 'email', 'is_admin', 'is_trainer', 'email_verified_at'])
        ->map(fn (User $user) => [$user->id, $user->name, $user->email, UserAdministration::role($user), $user->hasVerifiedEmail() ? 'ja' : 'nein']);
    $this->table(['ID', 'Name', 'E-Mail', 'Rolle', 'Verifiziert'], $rows);

    return 0;
})->purpose('Listet BPIT-Nutzerkonten auf');

Artisan::command('bpit:user:create {email} {--name=} {--role=member} {--verify : E-Mail-Bestätigung eintragen}', function (string $email, UserAdministration $accounts): int {
    $name = $this->option('name') ?? $this->ask('Name');
    $password = $this->secret('Passwort');
    if (! is_string($password) || $password === '' || $password !== $this->secret('Passwort wiederholen')) {
        $this->error('Gib ein Passwort ein und wiederhole es korrekt.');

        return 1;
    }

    try {
        $accounts->create(['name' => $name, 'email' => $email, 'role' => $this->option('role'), 'verified' => (bool) $this->option('verify')], $password);
    } catch (ValidationException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    $this->info('Konto angelegt.');

    return 0;
})->purpose('Legt ein BPIT-Konto mit verdeckter Passworteingabe an');

Artisan::command('bpit:user:update {account} {--name=} {--email=} {--role=} {--verify} {--unverify}', function (string $account, UserAdministration $accounts): int {
    $user = User::where('email', $account)->first();
    if (! $user || ($this->option('verify') && $this->option('unverify'))) {
        $this->error($user ? 'Wähle entweder --verify oder --unverify.' : 'Konto nicht gefunden.');

        return 1;
    }

    $changes = array_filter([
        'name' => $this->option('name'), 'email' => $this->option('email'), 'role' => $this->option('role'),
    ], fn (mixed $value) => $value !== null);
    if ($this->option('verify') || $this->option('unverify')) {
        $changes['verified'] = (bool) $this->option('verify');
    }
    if ($changes === []) {
        $this->error('Gib eine Änderung an, zum Beispiel --role=trainer.');

        return 1;
    }

    try {
        $accounts->update($user, $changes);
    } catch (ValidationException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    $this->info('Konto aktualisiert.');

    return 0;
})->purpose('Ändert Name, E-Mail, Rolle oder E-Mail-Bestätigung eines BPIT-Kontos');

Artisan::command('bpit:user:password-link {email}', function (string $email, UserAdministration $accounts): int {
    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error('Konto nicht gefunden.');

        return 1;
    }

    $status = $accounts->sendPasswordLink($user);
    if ($status !== Password::RESET_LINK_SENT) {
        $this->error(__($status));

        return 1;
    }

    $this->info('Passwortlink angefordert.');

    return 0;
})->purpose('Sendet einen Link zur Passwortvergabe oder zum Zurücksetzen');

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

Artisan::command('bpit:user:temporary-password {email}', function (string $email, UserAdministration $accounts): int {
    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error('Konto nicht gefunden.');

        return 1;
    }

    $password = $this->secret('Temporäres Passwort');
    $confirmation = $this->secret('Temporäres Passwort wiederholen');

    try {
        $accounts->setTemporaryPassword($user, [
            'password' => $password, 'password_confirmation' => $confirmation,
        ]);
    } catch (ValidationException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    $this->info('Temporäres Passwort gesetzt. Beim nächsten Login ist ein Passwortwechsel erforderlich.');

    return 0;
})->purpose('Setzt ein temporäres Passwort und verlangt seinen Wechsel beim nächsten Login');
