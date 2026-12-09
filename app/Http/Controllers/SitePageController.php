<?php

namespace App\Http\Controllers;

use App\Models\SitePage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SitePageController extends Controller
{
    public function home(Request $request): Response
    {
        $page = SitePage::query()->visibleTo($request->user())->where('slug', 'startseite')->first();

        if ($page) {
            return $this->render($request, $page);
        }

        $overview = SitePage::query()->visibleTo($request->user())
            ->where('slug', 'startseiten-ueberblick')->where('kind', 'page')->first();

        return Inertia::render('Welcome', [
            'overview' => $overview?->only(['title', 'body', 'body_html']),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $page = SitePage::query()->visibleTo($request->user())->where('slug', $slug)->firstOrFail();

        return $this->render($request, $page);
    }

    private function render(Request $request, SitePage $page): Response
    {
        $entries = $page->kind === 'collection'
            ? SitePage::query()->visibleTo($request->user())
                ->join('site_page_entries as entry', 'entry.entry_id', '=', 'site_pages.id')
                ->where('entry.collection_id', $page->id)->where('site_pages.kind', 'page')
                ->orderBy('entry.position')->get(['site_pages.title', 'site_pages.body', 'site_pages.body_html'])
            : [];

        return Inertia::render('site/Content', [
            'page' => $page->only(['title', 'body', 'body_html']),
            'entries' => $entries,
        ]);
    }
}
