<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $kind
 * @property int $visibility
 * @property string|null $body
 * @property string|null $body_html
 * @property bool $published
 */
class SitePage extends Model
{
    public const VISIBILITIES = [0 => 'public', 1 => 'member', 2 => 'trainer', 3 => 'admin'];

    protected function casts(): array
    {
        return ['visibility' => 'integer', 'published' => 'boolean'];
    }

    /** @param Builder<SitePage> $query */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        $level = match (true) {
            $user === null => 0,
            $user->is_admin === true => 3,
            $user->is_trainer === true => 2,
            default => 1,
        };

        $query->where('site_pages.published', true)->where('site_pages.visibility', '<=', $level);
    }

    public function url(): string
    {
        return $this->slug === 'startseite' ? '/' : '/info/'.$this->slug;
    }
}
