<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence\Model;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $full_name
 * @property string $hero_title
 * @property string $hero_subtitle
 * @property string $birth_date
 * @property string $social_status
 * @property array<int, string> $biography_paragraphs
 * @property string $portrait_fallback_path
 * @property string $portrait_webp_path
 * @property string $portrait_alt
 * @property array<int, string> $curated_quotes
 * @property array<int, array{label: string, value: int, icon: string}> $career_stats
 */
final class AuthorProfileRecord extends Model
{
    public const PRIMARY_KEY = 'primary';

    protected $table = 'archive_author_profiles';

    protected $fillable = [
        'key',
        'full_name',
        'hero_title',
        'hero_subtitle',
        'birth_date',
        'social_status',
        'biography_paragraphs',
        'portrait_fallback_path',
        'portrait_webp_path',
        'portrait_alt',
        'curated_quotes',
        'career_stats',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'biography_paragraphs' => 'array',
            'curated_quotes' => 'array',
            'career_stats' => 'array',
        ];
    }
}
