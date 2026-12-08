<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string|null $track
 * @property int|null $exam_section
 * @property int $position
 * @property bool $published
 * @property array<string, mixed> $content
 */
class LearningExercise extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'exam_section' => 'integer',
            'content' => 'array',
        ];
    }

    public function scopeVisibleForTrack(Builder $query, ?string $track): void
    {
        $query->where('published', true)->whereNotNull('exam_section')
            ->where(fn (Builder $exercises) => $exercises->whereNull('track')->orWhere('track', $track));
    }

    /** @return array<string, mixed> */
    public function learnerContent(): array
    {
        return [...$this->content, 'track' => $this->track, 'exam_section' => $this->exam_section];
    }
}
