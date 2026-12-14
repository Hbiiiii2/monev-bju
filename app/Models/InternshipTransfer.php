<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InternshipTransferStatus;
use Database\Factories\InternshipTransferFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperInternshipTransfer
 */
class InternshipTransfer extends Model {
    /** @use HasFactory<InternshipTransferFactory> */
    use HasFactory;

    protected $fillable = [
        'internship_assignment_id',
        'student_id',
        'from_internship_program_id',
        'to_internship_program_id',
        'from_mentor_user_id',
        'to_mentor_user_id',
        'effective_date',
        'reason',
        'status',
        'requested_by',
        'decided_by',
        'decided_at',
        'decision_notes',
    ];

    /**
     * @param  Builder<InternshipTransfer>  $query
     * @return Builder<InternshipTransfer>
     */
    public function scopePending(Builder $query): Builder {
        return $query->where('status', InternshipTransferStatus::Pending);
    }

    /**
     * @param  Builder<InternshipTransfer>  $query
     * @return Builder<InternshipTransfer>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        if ($user->isStudent()) {
            return $query->whereHas('student', static fn (Builder $q): Builder => $q->where('user_id', $user->id));
        }

        if ($user->isInternshipPic()) {
            return $query->where(static function (Builder $q) use ($user): void {
                $q->where('from_mentor_user_id', $user->id)
                    ->orWhere('to_mentor_user_id', $user->id)
                    ->orWhereHas('assignment', static fn (Builder $a): Builder => $a->managedByMentor($user));
            });
        }

        if ($user->campus_id !== null) {
            return $query->whereHas('student', static fn (Builder $q): Builder => $q->where('campus_id', $user->campus_id));
        }

        return $query;
    }

    /** @return BelongsTo<InternshipAssignment, $this> */
    public function assignment(): BelongsTo {
        return $this->belongsTo(InternshipAssignment::class, 'internship_assignment_id')->withTrashed();
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return BelongsTo<InternshipProgram, $this> */
    public function fromProgram(): BelongsTo {
        return $this->belongsTo(InternshipProgram::class, 'from_internship_program_id')->withTrashed();
    }

    /** @return BelongsTo<InternshipProgram, $this> */
    public function toProgram(): BelongsTo {
        return $this->belongsTo(InternshipProgram::class, 'to_internship_program_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function fromMentor(): BelongsTo {
        return $this->belongsTo(User::class, 'from_mentor_user_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function toMentor(): BelongsTo {
        return $this->belongsTo(User::class, 'to_mentor_user_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function requestedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'requested_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'decided_by')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'effective_date' => 'date',
            'status' => InternshipTransferStatus::class,
            'decided_at' => 'datetime',
        ];
    }
}
