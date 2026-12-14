<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApprovalStatus;
use Database\Factories\ApprovalReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @mixin IdeHelperApprovalReview
 */
class ApprovalReview extends Model {
    /** @use HasFactory<ApprovalReviewFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'reviewable_type',
        'reviewable_id',
        'reviewer_id',
        'from_status',
        'to_status',
        'notes',
        'created_at',
    ];

    /** @return MorphTo<Model, $this> */
    public function reviewable(): MorphTo {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo {
        return $this->belongsTo(User::class, 'reviewer_id')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'from_status' => ApprovalStatus::class,
            'to_status' => ApprovalStatus::class,
            'created_at' => 'datetime',
        ];
    }
}
