<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChairApprovalStatus;
use Database\Factories\OrganizationPortfolioEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @mixin IdeHelperOrganizationPortfolioEvent
 */
class OrganizationPortfolioEvent extends Model {
    /** @use HasFactory<OrganizationPortfolioEventFactory> */
    use HasFactory;

    protected $fillable = [
        'contribution_activity_id',
        'event_name',
        'event_at',
        'location',
        'event_role',
        'event_jobdesk',
        'event_description',
        'evidence_url',
        'chair_approval_status',
        'chair_decided_by',
        'organization_appointment_id',
        'chair_decided_at',
        'chair_notes',
        'position',
    ];

    /**
     * @param  Builder<OrganizationPortfolioEvent>  $query
     * @return Builder<OrganizationPortfolioEvent>
     */
    public function scopeForChair(Builder $query, User $user): Builder {
        return $query->whereHas('contributionActivity', static function (Builder $q) use ($user): void {
            $q->whereHas('organization', static function (Builder $org) use ($user): void {
                $org->whereHas('appointments', static function (Builder $appt) use ($user): void {
                    $appt->where('user_id', $user->id)->activeAt(now());
                })->orWhere(static function (Builder $legacy) use ($user): void {
                    $legacy->where('chair_user_id', $user->id)
                        ->whereDoesntHave('appointments');
                });
            })->orWhere(static function (Builder $legacyAct) use ($user): void {
                $legacyAct->whereNull('organization_id')
                    ->where('organization_chair_user_id', $user->id);
            });
        });
    }

    /** @return BelongsTo<ContributionActivity, $this> */
    public function contributionActivity(): BelongsTo {
        return $this->belongsTo(ContributionActivity::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'chair_decided_by')->withTrashed();
    }

    /** @return BelongsTo<OrganizationAppointment, $this> */
    public function appointment(): BelongsTo {
        return $this->belongsTo(OrganizationAppointment::class, 'organization_appointment_id');
    }

    /** @return MorphMany<EvidenceAttachment, $this> */
    public function attachments(): MorphMany {
        return $this->morphMany(EvidenceAttachment::class, 'attachable')
            ->orderBy('position')
            ->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'event_at' => 'datetime',
            'chair_approval_status' => ChairApprovalStatus::class,
            'chair_decided_at' => 'datetime',
            'position' => 'integer',
        ];
    }
}
