<?php

namespace App\Http\Middleware;

use App\Models\SitePage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'canManageLearningContent' => $request->user()?->can('manage-learning-content') ?? false,
            'siteMenu' => fn () => $this->siteMenu($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /** @return list<array{title: string, href: string, children?: list<array{title: string, href: string}>}> */
    private function siteMenu(Request $request): array
    {
        $pages = SitePage::query()->visibleTo($request->user())->whereNotNull('menu_label')
            ->orderBy('menu_position')->orderBy('id')->get()->keyBy('id');
        $groups = $pages->filter(fn (SitePage $page) => $page->kind === 'collection' && $page->slug !== 'startseite');
        $entries = $groups->isEmpty() ? collect() : DB::table('site_page_entries')
            ->whereIn('collection_id', $groups->keys()->all())
            ->whereIn('entry_id', $pages->where('kind', 'page')->where('slug', '!=', 'startseite')->keys()->all())
            ->orderBy('position')->get();
        $nested = $entries->pluck('entry_id')->flip();
        $toLink = fn (SitePage $page): array => [
            'title' => (string) $page->getAttribute('menu_label'),
            'href' => $page->url(),
        ];

        return $pages->except($nested->keys()->all())->map(function (SitePage $page) use ($entries, $pages, $toLink): array {
            $item = $toLink($page);
            $children = $entries->where('collection_id', $page->id)
                ->map(fn ($entry) => $toLink($pages->get($entry->entry_id)))->values()->all();

            if ($children !== []) {
                $item['children'] = $children;
                if ($page->body || $page->body_html) {
                    array_unshift($item['children'], ['title' => 'Übersicht', 'href' => $page->url()]);
                }
            }

            return $item;
        })->values()->all();
    }
}
