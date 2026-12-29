<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence\Model;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $type
 * @property string $title
 * @property string $cover_path
 * @property string $cover_webp_path
 * @property int $cover_width
 * @property int $cover_height
 * @property bool $is_landscape_cover
 * @property string $pdf_path
 * @property int $pdf_size_bytes
 * @property string|null $legacy_pdf_path
 * @property int $sort_order
 */
final class PublicationRecord extends Model
{
    protected $table = 'archive_publications';

    protected $fillable = [
        'slug',
        'type',
        'title',
        'cover_path',
        'cover_webp_path',
        'cover_width',
        'cover_height',
        'is_landscape_cover',
        'pdf_path',
        'pdf_size_bytes',
        'legacy_pdf_path',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cover_width' => 'integer',
            'cover_height' => 'integer',
            'is_landscape_cover' => 'boolean',
            'pdf_size_bytes' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
