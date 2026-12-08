<?php

namespace App\Learning;

use App\Models\SitePage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class SitePageEditor
{
    /** @return list<int> */
    public function entries(SitePage $page): array
    {
        return $page->exists ? DB::table('site_page_entries')->where('collection_id', $page->id)
            ->orderBy('position')->pluck('entry_id')->map(fn ($id) => (int) $id)->all() : [];
    }

    public function save(SitePage $page, array $input): SitePage
    {
        $data = Validator::validate($input, [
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

        return DB::transaction(function () use ($data, $page): SitePage {
            $entries = $data['entries'];
            unset($data['entries']);
            if ($page->exists) {
                $page = SitePage::query()->lockForUpdate()->findOrFail($page->id);
            }
            if (array_key_exists('body_html', $data)) {
                $data['body_html'] = RichText::clean($data['body_html']);
            } elseif (array_key_exists('body', $data) && $data['body'] !== $page->body) {
                $data['body_html'] = null;
            }

            if ($data['kind'] === 'collection') {
                $eligible = SitePage::query()->where('kind', 'page')->whereKey($entries)
                    ->whereKeyNot($page->id ?? 0)->lockForUpdate()->pluck('id');
                if ($eligible->count() !== count($entries)) {
                    throw ValidationException::withMessages(['entries' => 'Eine Sammelseite kann nur andere Inhaltsseiten enthalten.']);
                }
                if ($page->exists && DB::table('site_page_entries')->where('entry_id', $page->id)->exists()) {
                    throw ValidationException::withMessages(['kind' => 'Entferne zuerst die Verknüpfungen zu bestehenden Sammelseiten.']);
                }
            }

            $page->forceFill($data)->save();
            DB::table('site_page_entries')->where('collection_id', $page->id)->delete();
            if ($page->kind === 'collection' && $entries !== []) {
                DB::table('site_page_entries')->insert(array_map(fn ($entry, $index) => [
                    'collection_id' => $page->id, 'entry_id' => $entry, 'position' => $index,
                ], $entries, array_keys($entries)));
            }

            return $page;
        });
    }
}
