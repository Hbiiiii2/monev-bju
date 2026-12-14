<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InternshipMemberRole;
use Database\Factories\InternshipAssignmentMemberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperInternshipAssignmentMember
 */
class InternshipAssignmentMember extends Model {
    /** @use HasFactory<InternshipAssignmentMemberFactory> */
    use HasFactory;

    protected $fillable = [
        'internship_assignment_id',
        'user_id',
        'member_role',
        'assigned_from',
        'assigned_until',
        'is_active',
        'assigned_by',
        'notes',
    ];

    /**
     * @param  Builder<InternshipAssignmentMember>  $query
     * @return Builder<InternshipAssignmentMember>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<InternshipAssignmentMember>  $query
     * @return Builder<InternshipAssignmentMember>
     */
    public function scopeMentors(Builder $query): Builder {
        return $query->whereIn('member_role', [
            InternshipMemberRole::Mentor->value,
            InternshipMemberRole::CoMentor->value,
        ]);
    }

    /** @return BelongsTo<InternshipAssignment, $this> */
    public function assignment(): BelongsTo {
        return $this->belongsTo(InternshipAssignment::class, 'internship_assignment_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function assignedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'assigned_by')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'member_role' => InternshipMemberRole::class,
            'assigned_from' => 'date',
            'assigned_until' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
