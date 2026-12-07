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

Der erste reguläre Batch behandelt Infrastrukturmigration:

1. Anforderungen und Abhängigkeiten ermitteln.
2. Migrationsvarianten vergleichen und eine Entscheidung begründen.
3. Umstellung, Abnahme und Rollback planen.
4. Die drei Kompetenzen in einem zusammenhängenden Abschlussfall anwenden.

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

Der Prototyp enthält eine gemeinsame Aufgabe, einen Lernblock zur Infrastrukturmigration und eine Aufgabe zur Informationssicherheit. Der Infrastrukturblock umfasst drei Einheiten und einen Abschlussfall mit Raster zur Selbstbewertung. Antworten werden über „Entwurf speichern“ gesichert. Die übrigen Vertiefungen sind auswählbar. Redaktion, eine serverseitig gespeicherte Bewertung und Projektwerkstatt sind als nächste Ausbaustufen im Entwurf beschrieben.
