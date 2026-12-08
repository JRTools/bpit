<?php

namespace App\Http\Controllers\Admin;

use App\Accounts\UserAdministration;
use App\Http\Controllers\Controller;
use App\Learning\SitePageEditor;
use App\Models\SitePage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SiteEditorController extends Controller
{
    public function __construct(private SitePageEditor $pages) {}

    public function index(): Response
    {
        return Inertia::render('admin/SitePages', [
            'pages' => SitePage::query()->orderBy('title')->paginate(30),
        ]);
    }

    public function create(): Response
    {
        return $this->editor(new SitePage);
    }

    public function edit(SitePage $page): Response
    {
        return $this->editor($page);
    }

    public function store(Request $request): RedirectResponse
    {
        return to_route('admin.site-pages.edit', $this->pages->save(new SitePage, $request->all()));
    }

    public function update(Request $request, SitePage $page): RedirectResponse
    {
        return to_route('admin.site-pages.edit', $this->pages->save($page, $request->all()));
    }

    public function trainer(Request $request, UserAdministration $accounts): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'enabled' => ['sometimes', 'boolean'],
        ]);
        $user = User::query()->where('email', $data['email'])->first();
        if ($request->isMethod('get')) {
            return response()->json(['found' => $user !== null, 'enabled' => $user?->is_trainer ?? false]);
        }

        if (! $user) {
            throw ValidationException::withMessages(['email' => 'Konto nicht gefunden.']);
        }

        if (! $user->is_admin) {
            $accounts->update($user, ['role' => $request->boolean('enabled') ? 'trainer' : 'member']);
        }

        return to_route('admin.site-pages.index');
    }

    private function editor(SitePage $page): Response
    {
        return Inertia::render('admin/SitePageEditor', [
            'page' => $page->exists ? $page : null,
            'visibilities' => SitePage::VISIBILITIES,
            'entries' => SitePage::query()->where('kind', 'page')->whereKeyNot($page->id ?? 0)
                ->orderBy('title')->get(['id', 'title', 'visibility']),
            'selected' => $this->pages->entries($page),
        ]);
    }
}
