<?php

namespace Tests\Feature;

use App\Models\SitePage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_collection_and_its_entries_and_menu_have_separate_access_checks(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();
        $trainer = User::factory()->create(['is_trainer' => true]);

        $create = function (string $slug, int $level, array $entries = [], bool $published = true): int {
            $this->post('/admin/site-pages', [
                'title' => $slug, 'slug' => $slug, 'kind' => $entries ? 'collection' : 'page',
                'visibility' => $level, 'published' => $published, 'body' => 'Text für '.$slug,
                'body_html' => $slug === 'allgemein' ? '<p><em>Text</em> <a href="javascript:void(0)">Link</a></p>' : null,
                'menu_label' => $slug, 'menu_position' => 0, 'entries' => $entries,
            ])->assertSessionHasNoErrors()->assertRedirect();

            return SitePage::query()->where('slug', $slug)->sole()->id;
        };

        $this->actingAs($admin);
        $public = $create('allgemein', 0);
        $internal = $create('trainerinfo', 2);
        $draft = $create('entwurf', 0, published: false);
        $create('sammlung', 1, [$internal, $public, $draft]);
        $create('startseite', 0, [$public, $internal]);
        $create('admininfo', 3);

        auth()->logout();
        $this->get('/info/sammlung')->assertNotFound();
        $this->get('/info/trainerinfo')->assertNotFound();
        $this->get('/')->assertInertia(fn ($page) => $page->component('site/Content')
            ->where('page.title', 'startseite')->has('entries', 1)
            ->where('entries.0.title', 'allgemein')
            ->where('entries.0.body_html', '<p><em>Text</em> <a>Link</a></p>')
            ->where('siteMenu', fn ($menu) => collect($menu)->pluck('title')->all() === ['allgemein', 'startseite']));

        $this->actingAs($member)->get('/info/sammlung')->assertInertia(fn ($page) => $page
            ->where('page.title', 'sammlung')->has('entries', 1)->where('entries.0.title', 'allgemein')
            ->where('siteMenu', function ($menu) {
                $items = collect($menu);

                return $items->pluck('title')->all() === ['sammlung', 'startseite']
                    && $items->first()['children'] === [
                        ['title' => 'Übersicht', 'href' => '/info/sammlung'],
                        ['title' => 'allgemein', 'href' => '/info/allgemein'],
                    ];
            }));
        $this->get('/admin/site-pages/create')->assertForbidden();

        $this->actingAs($trainer)->get('/info/sammlung')->assertInertia(fn ($page) => $page
            ->has('entries', 2)->where('entries.0.title', 'trainerinfo')
            ->where('siteMenu.0.children.1.title', 'trainerinfo')
            ->where('siteMenu.0.children.2.title', 'allgemein'));
        $this->get('/info/admininfo')->assertNotFound();
        $this->actingAs($admin)->get('/info/admininfo')->assertOk();
    }
}
