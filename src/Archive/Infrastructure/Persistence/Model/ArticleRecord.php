<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $body_html
 * @property string $plain_text
 * @property string $excerpt
 * @property string $normalized_search_text
 * @property string|null $author_signature
 * @property int $sort_order
 * @property Carbon|null $published_at
 * @property array<int, string> $legacy_slugs
 */
final class ArticleRecord extends Model
{
    protected $table = 'archive_articles';

    protected $fillable = [
        'slug',
        'title',
        'body_html',
        'plain_text',
        'excerpt',
        'normalized_search_text',
        'author_signature',
        'sort_order',
        'published_at',
        'legacy_slugs',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'published_at' => 'datetime',
            'legacy_slugs' => 'array',
        ];
    }
}
