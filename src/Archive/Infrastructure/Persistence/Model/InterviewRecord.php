<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence\Model;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $youtube_id
 * @property string $title
 * @property string $description
 * @property int|null $start_seconds
 * @property int $sort_order
 */
final class InterviewRecord extends Model
{
    protected $table = 'archive_interviews';

    protected $fillable = [
        'youtube_id',
        'title',
        'description',
        'start_seconds',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_seconds' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
