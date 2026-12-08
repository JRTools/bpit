# BPIT Lernplattform

Die Plattform führt im Selbststudium durch die Prüfung zum Bachelor Professional in IT. Der Lernpfad verbindet Lernziele der Prüfungsverordnung mit Fallübungen, Wiederholungen und Prüfungstraining.

## Technischer Aufbau

- PHP mit Laravel für Anmeldung, Validierung, Berechtigungen, Lernfortschritt und Veröffentlichung.
- Vue 3 mit TypeScript und Inertia für die Oberfläche. Laravel liefert die Seiten und verarbeitet Formulare unter derselben Domain. Vite baut die Frontend-Dateien.
- MariaDB für Konten, Lerninhalte, Inhaltsversionen, Antworten und Lernfortschritt. Das Schema wird über Laravel-Migrationen verwaltet.
- Das offizielle Vue Starter Kit liefert den Einstieg für Registrierung, Anmeldung, E-Mail-Verifizierung und Passwort-Reset. Die PHP-Version und Datenbankversion des Zielsystems bestimmen die konkrete Laravel-Version.

## Lernablauf

1. **Heute lernen** zeigt die nächste empfohlene Einheit und fällige Wiederholungen.
2. **Lernpfad** zeigt gemeinsame Prüfungsblöcke, verfügbare Vertiefungen und ihren jeweiligen Fortschritt.
3. **Lerneinheit** führt durch Einstiegsaufgabe, Erklärung, ausgearbeitetes Beispiel, angeleitete Übung und eigenständige Fallaufgabe.
4. **Feedback** macht erfüllte Kriterien und offene Punkte sichtbar. In der ersten Ausbaustufe erfolgt die Bewertung anhand eines Rasters zur Selbstkorrektur.
5. **Prüfungstraining** verbindet mehrere Lernziele in einem Fall. Die **Projektwerkstatt** begleitet Projektidee, Dokumentation, Präsentation und Fachgespräch.

Kurze Einstiegsaufgaben erlauben es, bei vorhandenem Wissen direkt in einen Anwendungsfall zu springen. Die Plattform zeigt den Abschluss einer Lerneinheit und den Nachweis einer Kompetenz als unterschiedliche Zustände.

## Konten und Vertiefungen

Lernende sehen ihre eigenen Entwürfe, Abgaben, Bewertungen und Wiederholungen. Die Redaktion erstellt, prüft und veröffentlicht Lernmaterial. Die Administration verwaltet Konten und Rollen. Laravel Policies prüfen die Zugriffsrechte bei jedem Zugriff auf persönliche Daten.

Im Lernprofil ist eine Vertiefung aktiv. Die Auswahl ist optional und jederzeit änderbar:

- IT-Infrastruktur und Vernetzung
- Informationssicherheit
- Softwareentwicklung
- Datenanalyse
- IT-Beratung und Kundenlösungen

Bei einem Wechsel ändern sich der empfohlene Lernpfad und die fälligen Lernaufgaben in der Startansicht. Gemeinsame Inhalte haben dieselben Lernziel-IDs in allen Vertiefungen. Beim Wechsel zurück stehen Entwürfe, Ergebnisse und Fortschritt der früheren Vertiefung wieder zur Verfügung. Nutzende können vor dem Wechsel sehen, welche Inhalte bereits veröffentlicht sind.

## Datenmodell

| Entität | Aufgabe |
| --- | --- |
| Nutzer und Lernprofil | Konto, Rolle, aktive Vertiefung und optionaler Prüfungstermin |
| Prüfungsbereich und Lernziel | Gemeinsames oder vertiefungsspezifisches Lernziel mit stabiler ID und Verordnungsbezug |
| Lerneinheit und Version | Lernmaterial, Übungsaufgaben und Bewertungsraster in einer veröffentlichten Fassung |
| Lernstand | Status je Nutzer und Lerneinheit, letzte Position und Wiederholungstermin |
| Antwortentwurf | Bearbeitungsstand je Nutzer, Aufgaben-ID und Inhaltsversion |
| Abgabe und Bewertung | Antwort, referenzierte Aufgabenfassung und Rückmeldung je Versuch |
| Inhaltsbatch | Auslieferung mehrerer Lerninhalte mit Status Entwurf oder veröffentlicht |

Die aktive Vertiefung ist unabhängig vom Lernstand gespeichert. Entwürfe und Abgaben sind an die jeweilige Inhaltsversion gebunden. Die Anwendung speichert Abgabe und zugehörige Fortschrittsänderung in derselben Datenbanktransaktion. Eindeutige Schlüssel sichern pro Nutzer und Lerneinheit einen Lernstand.

## Inhalte in Batches veröffentlichen

Inhalte werden als strukturierte Textdateien mit stabilen IDs und Metadaten angeliefert. Ein Import legt Entwürfe an und prüft Pflichtfelder, Lernzielreferenzen, Aufgaben und Bewertungsraster. Die Redaktion prüft die Vorschau aus Sicht der Lernenden und veröffentlicht den Batch gemeinsam. Eine Korrektur an einer veröffentlichten Aufgabe erzeugt eine neue Version. Frühere Abgaben bleiben anhand der damaligen Aufgabenfassung auswertbar.

## Abnahme des ersten Prototyps

1. Zwei Nutzer registrieren sich und erhalten unabhängige Lernstände.
2. Ein Nutzer beginnt eine gemeinsame Lerneinheit und eine Übung in IT-Infrastruktur. Ein Entwurf lässt sich nach erneuter Anmeldung in einem anderen Browser fortsetzen.
3. Der Nutzer wechselt zu Informationssicherheit und bearbeitet dort eine Beispielaufgabe. Nach dem Wechsel zurück sind Infrastrukturentwurf und gemeinsamer Lernstand verfügbar.
4. Die Redaktion veröffentlicht einen Batch. Neue Inhalte erscheinen in der passenden Vertiefung. Eine frühere Abgabe zeigt weiterhin ihre ursprüngliche Aufgabenfassung.
5. Lernende können weder über die Oberfläche noch über direkte Requests fremde Antworten lesen oder ändern.

## Quellen

- [Prüfungsverordnung zum Bachelor Professional in IT](https://www.gesetze-im-internet.de/baproitfprv/)
- [Laravel Starter Kits](https://laravel.com/starter-kits)
- [Laravel Datenbankunterstützung](https://laravel.com/docs/database)

## Prototyp lokal starten

Benötigt werden PHP 8.3 oder neuer, Composer, Node.js 24 und eine leere MariaDB-Datenbank. Der PHP-Datenbanktreiber PDO MySQL muss aktiviert sein.

```sh
composer install
cp .env.example .env
php artisan key:generate
```

Trage den MariaDB-Zugang in `.env` ein. Für Registrierung und Passwort-Reset ist im lokalen Betrieb der Mail-Log-Treiber voreingestellt. Der Bestätigungslink steht dann in `storage/logs/laravel.log`. Für einen Betrieb mit tatsächlichem Mailversand ist ein Mailtransport zu konfigurieren.

```sh
php artisan migrate
npm install
npm run build
php artisan serve
```

## Lerninhalte und OAuth-MCP

Die Lerninhalte liegen in MariaDB. Das Repository liefert das Schema und die Anwendung. Ein leeres System zeigt den Lernpfad ohne Lerneinheiten.

Der MCP-Server nutzt Streamable HTTP unter `https://<BPIT-Domain>/mcp/learning-content`. Verbinde einen OAuth-fähigen MCP-Client mit dem Endpunkt. Die Anmeldung erfolgt über das vorhandene BPIT-Konto, mit OAuth Authorization Code und PKCE sowie dem Scope `mcp:use`. Ein Benutzer ohne Admin-Berechtigung erhält keinen Zugriff auf die MCP-Tools. Die Berechtigung wird für jede Anfrage anhand des aktuellen Kontos geprüft. Trage in `MCP_REDIRECT_DOMAINS` die erlaubten Callback-Ursprünge deines Clients als kommagetrennte Liste ein, jeweils mit Protokoll und Host. Standardmäßig sind lokale Loopback-Callbacks erlaubt. Nutze HTTPS für externe Callback-Ursprünge.

| Tool | Funktion |
| --- | --- |
| `list_learning_exercises` | Metadaten einschließlich Entwürfe anzeigen |
| `get_learning_exercise` | Eine Einheit vollständig lesen |
| `save_learning_exercise` | Entwurf anlegen oder Inhalt einer Einheit ersetzen |
| `set_exercise_publication` | Einheit im Lernpfad freigeben oder ausblenden |

Der Lernpfad verwendet die vier Prüfungsteile aus § 3 BAProITFPrV und die Prüfungsbereiche der §§ 8 bis 18. Die aktive Vertiefung bestimmt den passenden Spezialisierungsbereich. Gemeinsame und vertiefungsspezifische Aufgaben können in den übrigen Prüfungsbereichen erscheinen. Die Zuordnung erfolgt im Admin-Review oder über das MCP-Feld `exam_section`.

Neue Einheiten starten als Entwürfe. Änderungen an einer bereits veröffentlichten Einheit werden direkt sichtbar. Beim Ausblenden bleiben Nutzerantworten erhalten. Verwende eine neue Einheit-ID für fachlich grundlegend geänderte Aufgaben.

### Upgrade eines bestehenden Deployments

Wenn du die bisherigen Einheiten übernehmen möchtest, exportiere sie **vor dem Deployment** aus der alten Version in eine private temporäre Datei außerhalb des Webroots. Das hält die IDs und den Bezug zu gespeicherten Antworten stabil.

```sh
umask 077
export BPIT_CONTENT_EXPORT="$(mktemp)"
php artisan tinker --execute='echo json_encode(config("learning.exercises"), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);' > "$BPIT_CONTENT_EXPORT"
```

Spiele anschließend die neue Version ein. installiere die PHP-Abhängigkeiten und führe die Migrationen aus. Generiere die OAuth-Schlüssel beim ersten Einrichten und bewahre dieselben Schlüssel bei späteren Deployments auf.

```sh
composer install --no-dev --optimize-autoloader
php artisan config:clear
php artisan migrate --force
php artisan passport:keys
```

Wenn du die Exportdatei angelegt hast, übernimm sie aus demselben Terminal und entferne sie nach dem erfolgreichen Import. Der Import überspringt vorhandene IDs und veröffentlicht auf Wunsch nur die neu importierten Einheiten.

```sh
php artisan bpit:import-exercises "$BPIT_CONTENT_EXPORT" --publish &&
rm -- "$BPIT_CONTENT_EXPORT"
```

Erteile einem vorhandenen Konto die Admin-Berechtigung und baue das Frontend neu:

```sh
php artisan bpit:admin admin@example.org
npm ci --include=dev
npm run build
```

Die Berechtigung lässt sich mit `php artisan bpit:admin admin@example.org --revoke` entziehen. In Produktion muss `APP_URL` auf die öffentliche HTTPS-Adresse zeigen. Die Passport-Schlüssel gehören auf den Server außerhalb des Webroots.

## Lehrpläne und Abdeckung

Unter **Lehrpläne** können verifizierte Konten eine persönliche Lernstruktur anlegen. Admins können Lehrpläne für angemeldete Lernende freigeben. Ein Lehrplan besteht aus verschachtelten, sortierbaren Gliederungspunkten. Ein Lernziel kann in mehreren Punkten verwendet werden. Lerneinheiten lassen sich mit mehreren Lernzielen verknüpfen.

Für die redaktionelle Reihenfolge zuerst den Plan und seine Gliederung anlegen, danach überprüfbare Lernziele formulieren und schließlich passende Lerninhalte erstellen oder zuordnen. Die Abdeckung zeigt Punkte ohne Lernziel, nicht zugeordnete Ziele und Ziele ohne veröffentlichte Lerneinheit. Verknüpfte Entwürfe können Admins sehen. Lernende sehen und öffnen veröffentlichte Einheiten. Antwortentwürfe gehören weiterhin zum Nutzer und zur Lerneinheit und werden damit über verschiedene Pläne hinweg fortgesetzt.

Über MCP listet `list_curricula` die verfügbaren Pläne. `read_curriculum` liest den vollständigen Plan oder die Lernziele eines Punkts beziehungsweise die Inhalte eines Ziels. Über `manage_curriculum` lassen sich Pläne, Gliederungspunkte und Ziele anlegen sowie Zuordnungen setzen oder lösen.

Lernziele können Detailziele enthalten. Über `manage_curriculum` mit `save_objective` ordnet `parent_objective_id` ein Detailziel seiner übergeordneten Anforderung zu. `source` und `source_reference` identifizieren ein Lernziel innerhalb eines Lehrplans und erlauben wiederholte Importe ohne neue Duplikate. Verwende als Quelle den Band mit Ausgabe und als Fundstelle dessen Gliederungsnummer. `competency_level` speichert bei Bedarf das fachliche Anwendungsniveau. Die Lehrplanansicht und `read_curriculum` zeigen je übergeordnetem Ziel die Anzahl der Detailziele mit zugeordnetem und mit veröffentlichtem Inhalt.

## Redaktion und Lernansicht

Unter **Inhalte prüfen** können Admins eine Einheit anlegen oder bearbeiten. Inhalte, Lernschritte und Zuordnungen stehen in MariaDB. Als Lernschritte stehen Fallkarte, Erklärung, Vergleichstabelle, Zeitbudget, Antwortaufgabe und Bewertungsraster bereit. Der Editor sortiert die Schritte und zeigt eine Vorschau. Neue Einheiten werden als Entwurf gespeichert und im Review veröffentlicht.

Unter **Lernen** öffnet sich die Gliederung eines zugänglichen Lehrplans. Eine Lerneinheit kann in mehreren Lernzielen erscheinen. Jede Zuordnung hat eine didaktische Rolle und eine Reihenfolge. Über MCP verwendet `save_learning_exercise` für die Lernschritte das Feld `content.blocks`. `manage_curriculum` akzeptiert bei der Zuordnung zu Einheiten die Felder `learning_role` und `learning_position`.

Unter **Webseiten** verwalten Admins auch allgemeine Inhaltsseiten ohne Lernziel. Ein optionaler Menütitel legt den Navigationslink an. Der URL-Name `startseite` bestimmt die Seite für `/`. Die Sichtbarkeit gilt aufsteigend für Public, Member, Trainer und Admin. Admins können einem Konto die Trainerberechtigung in der Redaktion zuweisen.

Sammelseiten zeigen ausgewählte Inhaltsseiten in redaktioneller Reihenfolge. BPIT prüft die Veröffentlichung und Sichtbarkeitsstufe der Sammelseite und jedes eingebundenen Eintrags. Die Menüanzeige verwendet dieselbe Prüfung wie der direkte Seitenaufruf.

## Nutzerverwaltung

Administratoren können unter **Nutzerverwaltung** Konten suchen, anlegen und bearbeiten. Die Rollen sind Mitglied, Trainer und Admin. Die E-Mail-Bestätigung ist separat einstellbar. Ein neuer Webaccount kann sein Passwort über den Link zur Passwortvergabe festlegen. Der Versand setzt einen eingerichteten Mailtransport voraus.

Im BPIT-Projektverzeichnis stehen für die Administration über SSH folgende Befehle bereit:

```sh
php artisan bpit:user:list --search=beispiel
php artisan bpit:user:create person@example.org --name="Vorname Nachname" --role=member
php artisan bpit:user:update person@example.org --role=trainer
php artisan bpit:user:password-link person@example.org
```

Der Erstellungsbefehl fragt das Passwort verdeckt ab. `bpit:admin` nutzt ebenfalls die gemeinsame Rollenprüfung.

Ein temporäres Passwort kann beim jeweiligen Konto in der **Nutzerverwaltung** oder per SSH gesetzt werden:

```sh
php artisan bpit:user:temporary-password person@example.org
```

Der Befehl fragt das Passwort verdeckt ab. BPIT verlangt nach der Anmeldung den Wechsel auf ein anderes Passwort, bevor das Konto Inhalte oder MCP-Tools verwenden kann.

### TinyMCE in der Redaktion

Der Frontend-Build bündelt TinyMCE 8 und das BPIT-Menü „Baustein einfügen“
lokal. Die Integration verwendet die GPL-Option (GPL-2.0-or-later).
Versionsstand und Bezugsquelle von TinyMCE stehen in `package-lock.json`.
Die Lizenzhinweise des Editors liegen unter `public/licenses/`.

Für das Update sind die Composer-Abhängigkeiten, der Frontend-Build und
`php artisan migrate --force` erforderlich. Bestehende Klartexte bleiben
lesbar. Formatierte Inhalte werden über das Redaktionssystem in MariaDB
gespeichert.
