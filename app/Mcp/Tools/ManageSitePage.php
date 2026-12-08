<?php

namespace App\Mcp\Tools;

use App\Learning\SitePageEditor;
use App\Models\SitePage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('manage_site_page')]
#[Description('Listet, liest und speichert statische Webseiten, die Startseite (slug=startseite) und Sammelseiten. Die Menüfelder steuern Einträge in der Navigation. Bei save für bestehende Seiten zuerst read aufrufen und alle Angaben übernehmen. set_publication ändert nur die Freigabe.')]
class ManageSitePage extends Tool
{
    private const ACTIONS = ['list', 'read', 'save', 'set_publication'];

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->enum(self::ACTIONS)->required(),
            'id' => $schema->integer()->description('ID bei read, set_publication und bei Änderung einer bestehenden Seite.'),
            'page' => $schema->integer()->description('Seitennummer für list, ab 1.'),
            'title' => $schema->string(),
            'slug' => $schema->string()->description('URL-Name. startseite legt den Inhalt der Startseite fest.'),
            'kind' => $schema->string()->enum(['page', 'collection']),
            'visibility' => $schema->integer()->description('Mindestrolle: 0 öffentlich, 1 Mitglied, 2 Trainer, 3 Admin.'),
            'body' => $schema->string()->nullable()->description('Klartext oder Klartextfassung des formatierten Inhalts.'),
            'body_html' => $schema->string()->nullable()->description('Formatierter Inhalt als HTML. Wird serverseitig bereinigt.'),
            'menu_label' => $schema->string()->nullable()->description('Beschriftung des Menüeintrags. Null entfernt den Menüeintrag.'),
            'menu_position' => $schema->integer()->description('Sortierposition im Menü.'),
            'entries' => $schema->array()->items($schema->integer())->description('Geordnete Liste von IDs eingebundener Inhaltsseiten. Für Inhaltsseiten eine leere Liste übergeben.'),
            'published' => $schema->boolean()->description('Ob die Seite innerhalb ihrer Sichtbarkeitsstufe freigegeben ist.'),
        ];
    }

    public function handle(Request $request, SitePageEditor $editor): ResponseFactory
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(self::ACTIONS)],
            'id' => ['required_if:action,read,set_publication', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        if ($data['action'] === 'list') {
            $result = SitePage::query()->orderBy('title')->orderBy('id')
                ->paginate(30, ['id', 'slug', 'title', 'kind', 'visibility', 'published', 'menu_label', 'menu_position'],
                    'page', (int) ($data['page'] ?? 1));

            return Response::structured([
                'pages' => $result->items(),
                'page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'visibilities' => SitePage::VISIBILITIES,
            ]);
        }

        $page = isset($data['id']) ? SitePage::query()->find($data['id']) : new SitePage;

        if (! $page) {
            return Response::make(Response::error('Webseite nicht gefunden.'));
        }

        if ($data['action'] === 'save') {
            $page = $editor->save($page, $request->all());
        }

        if ($data['action'] === 'set_publication') {
            $publication = $request->validate(['published' => ['required', 'boolean']]);
            $page->forceFill($publication)->save();
        }

        return Response::structured([...$page->toArray(), 'entries' => $editor->entries($page)]);
    }
}
