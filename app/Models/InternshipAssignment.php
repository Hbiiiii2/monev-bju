<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InternshipAssignmentStatus;
use App\Support\DateTimeFormat;
use Carbon\CarbonInterface;
use Database\Factories\InternshipAssignmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * @mixin IdeHelperInternshipAssignment
 */
class InternshipAssignment extends Model {
    /** @use HasFactory<InternshipAssignmentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'internship_program_id',
        'pic_user_id',
        'evaluation_period_id',
        'starts_at',
        'ends_at',
        'status',
        'notes',
    ];

    /**
     * @param  Builder<InternshipAssignment>  $query
     * @return Builder<InternshipAssignment>
     */
    public function scopeManagedByMentor(Builder $query, User $user): Builder {
        if ($user->internship_partner_id !== null) {
            return $query->whereHas(
                'program',
                static fn (Builder $program): Builder => $program->where('internship_partner_id', $user->internship_partner_id),
            );
        }

        return $query->where(static function (Builder $q) use ($user): void {
            $q->where('pic_user_id', $user->id)
                ->orWhereHas('members', static function (Builder $m) use ($user): void {
                    $m->where('user_id', $user->id)->where('is_active', true);
                });
        });
    }

    /**
     * @param  Builder<InternshipAssignment>  $query
     * @return Builder<InternshipAssignment>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        if ($user->isStudent()) {
            return $query->whereHas('student', static fn (Builder $q): Builder => $q->where('user_id', $user->id));
        }

        if ($user->isInternshipPic()) {
            return $query->managedByMentor($user);
        }

        if ($user->campus_id !== null) {
            return $query->whereHas('student', static fn (Builder $q): Builder => $q->where('campus_id', $user->campus_id));
        }

        return $query;
    }

    public function hasAssignedReviewer(User $user): bool {
        if (!$user->isInternshipPic()) {
            return false;
        }

        if ($user->internship_partner_id !== null) {
            $this->loadMissing('program');

            return $this->program !== null
                && $this->program->internship_partner_id === $user->internship_partner_id;
        }

        if ($this->pic_user_id === $user->id) {
            return true;
        }

        return $this->members()
            ->active()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function resolveSubmissionPeriod(): ?EvaluationPeriod {
        $this->loadMissing(['evaluationPeriod', 'student']);

        if ($this->evaluationPeriod instanceof EvaluationPeriod) {
            return $this->evaluationPeriod;
        }

        return $this->student?->assignedEvaluationPeriod(onlyOpen: false);
    }

    public function isWithinSubmissionWindow(?CarbonInterface $referenceDate = null): bool {
        if ($this->status !== InternshipAssignmentStatus::Active) {
            return false;
        }

        $today = DateTimeFormat::todayString($referenceDate);
        if ($today < $this->starts_at->toDateString() || $today > $this->ends_at->toDateString()) {
            return false;
        }

        $period = $this->resolveSubmissionPeriod();
        if (!$period instanceof EvaluationPeriod) {
            return false;
        }

        return $period->isWithinSubmissionWindow($referenceDate);
    }

    public function submissionWindowMessage(?CarbonInterface $referenceDate = null): ?string {
        if ($this->status !== InternshipAssignmentStatus::Active) {
            return "Penempatan magang ini berstatus {$this->status->label()} dan tidak dapat diisi.";
        }

        $today = DateTimeFormat::todayString($referenceDate);
        if ($today < $this->starts_at->toDateString()) {
            return 'Periode magang Anda baru dimulai pada ' . DateTimeFormat::displayDate($this->starts_at) . '.';
        }

        if ($today > $this->ends_at->toDateString()) {
            return 'Periode penempatan magang telah berakhir pada ' . DateTimeFormat::displayDate($this->ends_at) . '.';
        }

        $period = $this->resolveSubmissionPeriod();
        if (!$period instanceof EvaluationPeriod) {
            return 'Penempatan magang belum terhubung dengan periode evaluasi beasiswa aktif.';
        }

        return $period->submissionWindowMessage($referenceDate);
    }

    /**
     * @throws ValidationException
     */
    public static function assertAcceptsSubmissions(?self $assignment, string $field = 'internship_assignment_id'): void {
        if (!$assignment instanceof self) {
            throw ValidationException::withMessages([
                $field => 'Penempatan magang tidak ditemukan.',
            ]);
        }

        if (!$assignment->isWithinSubmissionWindow()) {
            throw ValidationException::withMessages([
                $field => $assignment->submissionWindowMessage()
                    ?? 'Periode pengisian magang telah berakhir atau ditutup.',
            ]);
        }
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return BelongsTo<InternshipProgram, $this> */
    public function program(): BelongsTo {
        return $this->belongsTo(InternshipProgram::class, 'internship_program_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function pic(): BelongsTo {
        return $this->belongsTo(User::class, 'pic_user_id')->withTrashed();
    }

    /** @return BelongsTo<EvaluationPeriod, $this> */
    public function evaluationPeriod(): BelongsTo {
        return $this->belongsTo(EvaluationPeriod::class)->withTrashed();
    }

    /** @return HasMany<InternshipAssignmentMember, $this> */
    public function members(): HasMany {
        return $this->hasMany(InternshipAssignmentMember::class)->orderByDesc('is_active')->orderByDesc('id');
    }

    /** @return HasOne<InternshipAssignmentMember, $this> */
    public function activeMentorMember(): HasOne {
        return $this->hasOne(InternshipAssignmentMember::class)
            ->active()
            ->mentors()
            ->latest('id');
    }

    /** @return HasMany<InternshipLog, $this> */
    public function logs(): HasMany {
        return $this->hasMany(InternshipLog::class);
    }

    /** @return HasMany<InternshipMonthlyEvaluation, $this> */
    public function monthlyEvaluations(): HasMany {
        return $this->hasMany(InternshipMonthlyEvaluation::class);
    }

    /** @return HasMany<InternshipTransfer, $this> */
    public function transfers(): HasMany {
        return $this->hasMany(InternshipTransfer::class)->orderByDesc('created_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'status' => InternshipAssignmentStatus::class,
        ];
    }
}
