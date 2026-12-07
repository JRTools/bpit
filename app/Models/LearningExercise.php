<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string|null $track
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
            'content' => 'array',
        ];
    }

    /** @return array<string, mixed> */
    public function learnerContent(): array
    {
        return [...$this->content, 'track' => $this->track];
    }
}
