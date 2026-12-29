<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence\Model;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $letter_name
 * @property string $title
 * @property string $body_html
 * @property string $plain_text
 * @property string $normalized_search_text
 * @property int $sort_order
 * @property array<int, string> $legacy_slugs
 */
final class PoetryLetterRecord extends Model
{
    protected $table = 'archive_poetry_letters';

    protected $fillable = [
        'slug',
        'letter_name',
        'title',
        'body_html',
        'plain_text',
        'normalized_search_text',
        'sort_order',
        'legacy_slugs',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'legacy_slugs' => 'array',
        ];
    }
}
