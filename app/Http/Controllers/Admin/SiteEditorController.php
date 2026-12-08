<?php

namespace App\Http\Controllers\Admin;

use App\Accounts\UserAdministration;
use App\Http\Controllers\Controller;
use App\Learning\RichText;
use App\Models\SitePage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SiteEditorController extends Controller
{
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
        return $this->save($request, new SitePage);
    }

    public function update(Request $request, SitePage $page): RedirectResponse
    {
        return $this->save($request, $page);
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
            throw \Illuminate\Validation\ValidationException::withMessages(['email' => 'Konto nicht gefunden.']);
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
            'selected' => $page->exists ? DB::table('site_page_entries')->where('collection_id', $page->id)
                ->orderBy('position')->pluck('entry_id') : [],
        ]);
    }

    private function save(Request $request, SitePage $page): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:100', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', Rule::unique('site_pages')->ignore($page->id)],
            'kind' => ['required', Rule::in(['page', 'collection'])],
            'visibility' => ['required', 'integer', Rule::in(array_keys(SitePage::VISIBILITIES))],
            'body' => ['nullable', 'string', 'max:25000'],
            'body_html' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'published' => ['required', 'boolean'],
            'menu_label' => ['nullable', 'string', 'max:120'],
            'menu_position' => ['required', 'integer', 'between:0,65535'],
            'entries' => ['present', 'array', 'list', 'max:100'],
            'entries.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        if (array_key_exists('body_html', $data)) {
            $data['body_html'] = RichText::clean($data['body_html']);
        } elseif (array_key_exists('body', $data) && $data['body'] !== $page->body) {
            $data['body_html'] = null;
        }

        DB::transaction(function () use ($data, $page): void {
            $entries = $data['entries'];
            unset($data['entries']);
            if ($page->exists) {
                $page = SitePage::query()->lockForUpdate()->findOrFail($page->id);
            }
            if ($data['kind'] === 'collection') {
                $eligible = SitePage::query()->where('kind', 'page')->whereKey($entries)
                    ->whereKeyNot($page->id ?? 0)->lockForUpdate()->pluck('id');
                if ($eligible->count() !== count($entries)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['entries' => 'Eine Sammelseite kann nur andere Inhaltsseiten enthalten.']);
                }
                if ($page->exists && DB::table('site_page_entries')->where('entry_id', $page->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['kind' => 'Entferne zuerst die Verknüpfungen zu bestehenden Sammelseiten.']);
                }
            }

            $page->forceFill($data)->save();
            DB::table('site_page_entries')->where('collection_id', $page->id)->delete();
            if ($page->kind === 'collection' && $entries !== []) {
                DB::table('site_page_entries')->insert(array_map(fn ($entry, $index) => [
                    'collection_id' => $page->id, 'entry_id' => $entry, 'position' => $index,
                ], $entries, array_keys($entries)));
            }
        });

        return to_route('admin.site-pages.edit', $page->id);
    }
}
