<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $contextual_hub
 * @property string $body_html
 * @property string $plain_text
 * @property string $excerpt
 * @property string $normalized_search_text
 * @property Carbon|null $published_at
 * @property array<int, string> $legacy_slugs
 */
final class EditorialEssayRecord extends Model
{
    protected $table = 'archive_editorial_essays';

    protected $fillable = [
        'slug',
        'title',
        'contextual_hub',
        'body_html',
        'plain_text',
        'excerpt',
        'normalized_search_text',
        'published_at',
        'legacy_slugs',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'legacy_slugs' => 'array',
        ];
    }
}
