<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Persistence record for the `inquiries` table. Kept strictly inside Infrastructure.
 *
 * @property string $id
 * @property string $sender_name
 * @property string $sender_email
 * @property string $message
 * @property ?string $ip_hash
 * @property CarbonImmutable $submitted_at
 */
final class InquiryRecord extends Model
{
    protected $table = 'inquiries';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'immutable_datetime',
        ];
    }
}
