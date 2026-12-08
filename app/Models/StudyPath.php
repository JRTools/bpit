<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string|null $track
 * @property bool $published
 * @property array $sections
 */
class StudyPath extends Model
{
    protected function casts(): array
    {
        return ['sections' => 'array', 'published' => 'boolean'];
    }

    public function scopeAvailableTo(Builder $query, User $user): void
    {
        $query->where('published', true)
            ->where(fn (Builder $paths) => $paths->whereNull('track')->orWhere('track', $user->specialization));
    }
}
