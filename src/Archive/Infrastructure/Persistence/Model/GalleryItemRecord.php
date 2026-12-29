<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence\Model;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $collection
 * @property string $slug
 * @property string $label
 * @property string $image_path
 * @property string $webp_path
 * @property int $sort_order
 */
final class GalleryItemRecord extends Model
{
    protected $table = 'archive_gallery_items';

    protected $fillable = [
        'collection',
        'slug',
        'label',
        'image_path',
        'webp_path',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
}
