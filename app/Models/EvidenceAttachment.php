<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EvidenceAttachmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @mixin IdeHelperEvidenceAttachment
 */
class EvidenceAttachment extends Model {
    /** @use HasFactory<EvidenceAttachmentFactory> */
    use HasFactory;

    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'position',
    ];

    /** @return MorphTo<Model, $this> */
    public function attachable(): MorphTo {
        return $this->morphTo();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'file_size' => 'integer',
            'position' => 'integer',
        ];
    }
}
