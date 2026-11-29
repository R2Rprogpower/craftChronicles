<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $upload_token
 * @property int $user_id
 * @property int $biography_answer_id
 * @property int|null $biography_attachment_id
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property int $total_chunks
 * @property list<int> $received_chunks
 * @property string|null $expected_sha256
 * @property \Illuminate\Support\Carbon $expires_at
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property-read BiographyAnswer $answer
 * @property-read BiographyAttachment|null $attachment
 */
class BiographyUploadSession extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'upload_token', 'user_id', 'biography_answer_id', 'biography_attachment_id',
        'original_name', 'mime_type', 'size', 'total_chunks', 'received_chunks',
        'expected_sha256', 'expires_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'total_chunks' => 'integer',
            'received_chunks' => 'array',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BiographyAnswer, $this> */
    public function answer(): BelongsTo
    {
        return $this->belongsTo(BiographyAnswer::class, 'biography_answer_id');
    }

    /** @return BelongsTo<BiographyAttachment, $this> */
    public function attachment(): BelongsTo
    {
        return $this->belongsTo(BiographyAttachment::class, 'biography_attachment_id');
    }
}
