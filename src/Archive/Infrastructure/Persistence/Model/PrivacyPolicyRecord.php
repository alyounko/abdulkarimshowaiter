<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence\Model;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $title
 * @property string $subtitle
 * @property string $description
 * @property string $body_html
 * @property string $plain_text
 */
final class PrivacyPolicyRecord extends Model
{
    public const PRIMARY_KEY = 'primary';

    protected $table = 'archive_privacy_policies';

    protected $fillable = [
        'key',
        'title',
        'subtitle',
        'description',
        'body_html',
        'plain_text',
    ];
}
