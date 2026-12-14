<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int $year
 * @property \App\Enums\AcademicSemester $semester
 * @property \Carbon\CarbonImmutable $starts_at
 * @property \Carbon\CarbonImmutable $ends_at
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AcademicRecord> $academicRecords
 * @property-read int|null $academic_records_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EvaluationPeriod> $evaluationPeriods
 * @property-read int|null $evaluation_periods_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod active()
 * @method static \Database\Factories\AcademicPeriodFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereEndsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereSemester($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereStartsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod whereYear($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicPeriod withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperAcademicPeriod {}
}

namespace App\Models{
/**
 * Read-only academic record synced from SIAKAD or controlled import.
 *
 * @property int $id
 * @property int $student_id
 * @property int $academic_period_id
 * @property int $integration_source_id
 * @property int|null $sync_log_id
 * @property numeric $ips
 * @property numeric $ipk
 * @property int|null $semester_credits
 * @property int|null $total_credits
 * @property \App\Enums\AcademicRecordStatus $academic_status
 * @property string|null $source_reference
 * @property int $version
 * @property bool $is_current
 * @property \Carbon\CarbonImmutable $synced_at
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\AcademicPeriod|null $academicPeriod
 * @property-read \App\Models\IntegrationSource $integrationSource
 * @property-read \App\Models\Student|null $student
 * @property-read \App\Models\SyncLog|null $syncLog
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord current()
 * @method static \Database\Factories\AcademicRecordFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereAcademicPeriodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereAcademicStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereIntegrationSourceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereIpk($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereIps($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereIsCurrent($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereSemesterCredits($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereSourceReference($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereStudentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereSyncLogId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereSyncedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereTotalCredits($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AcademicRecord whereVersion($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperAcademicRecord {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int $position
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property numeric $points
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel active()
 * @method static \Database\Factories\AchievementLevelFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel wherePoints($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementLevel whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperAchievementLevel {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int $position
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property numeric $points
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType active()
 * @method static \Database\Factories\AchievementTypeFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType wherePoints($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AchievementType whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperAchievementType {}
}

namespace App\Models{
/**
 * Append-only audit entry. Rows are never updated, so there is no `updated_at`.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $event
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string $description
 * @property \Carbon\CarbonImmutable $created_at
 * @property int|null $campus_id
 * @property array<array-key, mixed>|null $metadata
 * @property-read \App\Models\Campus|null $campus
 * @property-read \App\Models\User|null $user
 * @method static \Database\Factories\ActivityLogFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereCampusId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereEvent($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereMetadata($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereSubjectId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereSubjectType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ActivityLog whereUserId($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperActivityLog {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $reviewable_type
 * @property int $reviewable_id
 * @property int $reviewer_id
 * @property \App\Enums\ApprovalStatus $from_status
 * @property \App\Enums\ApprovalStatus $to_status
 * @property string|null $notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property-read \Illuminate\Database\Eloquent\Model $reviewable
 * @property-read \App\Models\User|null $reviewer
 * @method static \Database\Factories\ApprovalReviewFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview whereFromStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview whereReviewableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview whereReviewableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview whereReviewerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ApprovalReview whereToStatus($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperApprovalReview {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $address
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Student> $students
 * @property-read int|null $students_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $users
 * @property-read int|null $users_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus active()
 * @method static \Database\Factories\CampusFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Campus withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperCampus {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $campus_id
 * @property \App\Enums\CampusEventType $event_type
 * @property string $name
 * @property \Carbon\CarbonImmutable $started_at
 * @property \Carbon\CarbonImmutable|null $ended_at
 * @property string $location
 * @property string|null $organizer
 * @property string|null $description
 * @property bool $is_active
 * @property int|null $created_by
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \App\Models\Campus|null $campus
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ContributionActivity> $contributionActivities
 * @property-read int|null $contribution_activities_count
 * @property-read \App\Models\User|null $creator
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent active()
 * @method static \Database\Factories\CampusEventFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent forCampus(?int $campusId)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereCampusId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereEndedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereEventType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereLocation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereOrganizer($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CampusEvent withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperCampusEvent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $contribution_activity_id
 * @property int|null $achievement_level_id
 * @property int|null $achievement_type_id
 * @property string|null $field_of_achievement
 * @property \Carbon\CarbonImmutable|null $award_date
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\ContributionActivity|null $activity
 * @property-read \App\Models\AchievementLevel|null $level
 * @property-read \App\Models\AchievementType|null $type
 * @method static \Database\Factories\ContributionAchievementFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement whereAchievementLevelId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement whereAchievementTypeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement whereAwardDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement whereContributionActivityId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement whereFieldOfAchievement($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionAchievement whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperContributionAchievement {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $student_id
 * @property int $evaluation_period_id
 * @property int $contribution_category_id
 * @property string $title
 * @property string|null $description
 * @property \Carbon\CarbonImmutable $activity_date
 * @property string|null $role_in_activity
 * @property string|null $organizer
 * @property string|null $evidence_url
 * @property \App\Enums\ApprovalStatus $status
 * @property \Carbon\CarbonImmutable|null $submitted_at
 * @property int|null $reviewed_by
 * @property \Carbon\CarbonImmutable|null $reviewed_at
 * @property string|null $reviewer_notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property \Carbon\CarbonImmutable|null $started_at
 * @property \Carbon\CarbonImmutable|null $ended_at
 * @property \Carbon\CarbonImmutable|null $membership_ended_at
 * @property string|null $location
 * @property string|null $jobdesk
 * @property string|null $output_result
 * @property string|null $platform
 * @property string|null $competition_rank
 * @property int|null $organization_chair_user_id
 * @property int|null $organization_id
 * @property string|null $claim_fingerprint
 * @property int|null $campus_event_id
 * @property string|null $decree_number
 * @property-read \App\Models\ContributionAchievement|null $achievement
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EvidenceAttachment> $attachments
 * @property-read int|null $attachments_count
 * @property-read \App\Models\CampusEvent|null $campusEvent
 * @property-read \App\Models\ContributionCategory|null $category
 * @property-read \App\Models\EvaluationPeriod|null $evaluationPeriod
 * @property-read \App\Models\Organization|null $organization
 * @property-read \App\Models\User|null $organizationChair
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\OrganizationPortfolioEvent> $portfolioEvents
 * @property-read int|null $portfolio_events_count
 * @property-read \App\Models\User|null $reviewer
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ApprovalReview> $reviews
 * @property-read int|null $reviews_count
 * @property-read \App\Models\Student|null $student
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity approved()
 * @method static \Database\Factories\ContributionActivityFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereActivityDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereCampusEventId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereClaimFingerprint($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereCompetitionRank($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereContributionCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereDecreeNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereEndedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereEvaluationPeriodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereEvidenceUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereJobdesk($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereLocation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereMembershipEndedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereOrganizationChairUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereOrganizationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereOrganizer($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereOutputResult($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity wherePlatform($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereReviewedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereReviewedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereReviewerNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereRoleInActivity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereStudentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereSubmittedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionActivity withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperContributionActivity {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool $is_achievement
 * @property int $position
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property \App\Enums\ContributionFormType|null $form_type
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ContributionActivity> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ContributionTarget> $targets
 * @property-read int|null $targets_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory active()
 * @method static \Database\Factories\ContributionCategoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory forSection(string $section)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereFormType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereIsAchievement($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionCategory withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperContributionCategory {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $evaluation_period_id
 * @property int $contribution_category_id
 * @property int $target_value
 * @property string $unit
 * @property bool $is_mandatory
 * @property string|null $notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \App\Models\ContributionCategory|null $category
 * @property-read \App\Models\EvaluationPeriod|null $evaluationPeriod
 * @method static \Database\Factories\ContributionTargetFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereContributionCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereEvaluationPeriodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereIsMandatory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereTargetValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContributionTarget withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperContributionTarget {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $academic_period_id
 * @property int $scholarship_id
 * @property string $name
 * @property \Carbon\CarbonImmutable $starts_at
 * @property \Carbon\CarbonImmutable $ends_at
 * @property \App\Enums\EvaluationPeriodStatus $status
 * @property numeric|null $min_gpa
 * @property numeric|null $min_ips
 * @property bool $require_all_contribution_categories
 * @property \App\Enums\InternshipAggregationMethod $internship_aggregation_method
 * @property numeric $academic_weight
 * @property numeric $contribution_weight
 * @property numeric $internship_weight
 * @property numeric $achievement_bonus_points
 * @property numeric $achievement_bonus_cap
 * @property int $policy_version
 * @property string|null $policy_notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \App\Models\AcademicPeriod|null $academicPeriod
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ContributionActivity> $contributionActivities
 * @property-read int|null $contribution_activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ContributionTarget> $contributionTargets
 * @property-read int|null $contribution_targets_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipAssignment> $internshipAssignments
 * @property-read int|null $internship_assignments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PerformanceSummary> $performanceSummaries
 * @property-read int|null $performance_summaries_count
 * @property-read \App\Models\Scholarship|null $scholarship
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod acceptingSubmissions(?\Carbon\CarbonInterface $referenceDate = null)
 * @method static \Database\Factories\EvaluationPeriodFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod open()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereAcademicPeriodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereAcademicWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereAchievementBonusCap($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereAchievementBonusPoints($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereContributionWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereEndsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereInternshipAggregationMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereInternshipWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereMinGpa($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereMinIps($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod wherePolicyNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod wherePolicyVersion($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereRequireAllContributionCategories($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereScholarshipId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereStartsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvaluationPeriod withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperEvaluationPeriod {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $attachable_type
 * @property int $attachable_id
 * @property string $file_path
 * @property string $file_name
 * @property string|null $mime_type
 * @property int $file_size
 * @property int $position
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Model $attachable
 * @method static \Database\Factories\EvidenceAttachmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereAttachableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereAttachableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereFileName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereFileSize($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereMimeType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EvidenceAttachment whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperEvidenceAttachment {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property \App\Enums\IntegrationDriver $driver
 * @property array<array-key, mixed>|null $config
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $last_synced_at
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AcademicRecord> $academicRecords
 * @property-read int|null $academic_records_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SyncLog> $syncLogs
 * @property-read int|null $sync_logs_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource active()
 * @method static \Database\Factories\IntegrationSourceFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereConfig($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereDriver($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereLastSyncedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|IntegrationSource whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperIntegrationSource {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $student_id
 * @property int $internship_program_id
 * @property int $pic_user_id
 * @property int $evaluation_period_id
 * @property \Carbon\CarbonImmutable $starts_at
 * @property \Carbon\CarbonImmutable $ends_at
 * @property \App\Enums\InternshipAssignmentStatus $status
 * @property string|null $notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \App\Models\InternshipAssignmentMember|null $activeMentorMember
 * @property-read \App\Models\EvaluationPeriod|null $evaluationPeriod
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipLog> $logs
 * @property-read int|null $logs_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipAssignmentMember> $members
 * @property-read int|null $members_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipMonthlyEvaluation> $monthlyEvaluations
 * @property-read int|null $monthly_evaluations_count
 * @property-read \App\Models\User|null $pic
 * @property-read \App\Models\InternshipProgram|null $program
 * @property-read \App\Models\Student|null $student
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipTransfer> $transfers
 * @property-read int|null $transfers_count
 * @method static \Database\Factories\InternshipAssignmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment managedByMentor(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereEndsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereEvaluationPeriodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereInternshipProgramId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment wherePicUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereStartsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereStudentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignment withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipAssignment {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $internship_assignment_id
 * @property int $user_id
 * @property \App\Enums\InternshipMemberRole $member_role
 * @property \Carbon\CarbonImmutable $assigned_from
 * @property \Carbon\CarbonImmutable|null $assigned_until
 * @property bool $is_active
 * @property int|null $assigned_by
 * @property string|null $notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\User|null $assignedBy
 * @property-read \App\Models\InternshipAssignment|null $assignment
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember active()
 * @method static \Database\Factories\InternshipAssignmentMemberFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember mentors()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereAssignedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereAssignedFrom($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereAssignedUntil($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereInternshipAssignmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereMemberRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipAssignmentMember whereUserId($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipAssignmentMember {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $internship_monthly_evaluation_id
 * @property int $amended_by
 * @property numeric $previous_total_score
 * @property numeric $new_total_score
 * @property array<array-key, mixed> $previous_details_snapshot
 * @property array<array-key, mixed> $new_details_snapshot
 * @property string $reason
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\User|null $amendedBy
 * @property-read \App\Models\InternshipMonthlyEvaluation|null $evaluation
 * @method static \Database\Factories\InternshipEvaluationAmendmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment whereAmendedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment whereInternshipMonthlyEvaluationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment whereNewDetailsSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment whereNewTotalScore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment wherePreviousDetailsSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment wherePreviousTotalScore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationAmendment whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipEvaluationAmendment {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property numeric $weight
 * @property int $position
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion active()
 * @method static \Database\Factories\InternshipEvaluationCriterionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion whereWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationCriterion withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipEvaluationCriterion {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $internship_monthly_evaluation_id
 * @property int $internship_evaluation_criterion_id
 * @property numeric $score
 * @property numeric $weight_snapshot
 * @property numeric $weighted_score
 * @property string|null $notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\InternshipEvaluationCriterion|null $criterion
 * @property-read \App\Models\InternshipMonthlyEvaluation|null $monthlyEvaluation
 * @method static \Database\Factories\InternshipEvaluationDetailFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereInternshipEvaluationCriterionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereInternshipMonthlyEvaluationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereScore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereWeightSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipEvaluationDetail whereWeightedScore($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipEvaluationDetail {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $internship_assignment_id
 * @property \Carbon\CarbonImmutable $activity_date
 * @property string $title
 * @property string $work_description
 * @property string|null $evidence_url
 * @property \App\Enums\ApprovalStatus $status
 * @property \Carbon\CarbonImmutable|null $submitted_at
 * @property int|null $reviewed_by
 * @property \Carbon\CarbonImmutable|null $reviewed_at
 * @property string|null $reviewer_notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property \Carbon\CarbonImmutable|null $started_at
 * @property \Carbon\CarbonImmutable|null $ended_at
 * @property-read \App\Models\InternshipAssignment|null $assignment
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EvidenceAttachment> $attachments
 * @property-read int|null $attachments_count
 * @property-read \App\Models\User|null $reviewer
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ApprovalReview> $reviews
 * @property-read int|null $reviews_count
 * @method static \Database\Factories\InternshipLogFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereActivityDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereEndedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereEvidenceUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereInternshipAssignmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereReviewedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereReviewedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereReviewerNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereSubmittedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog whereWorkDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipLog withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipLog {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $internship_assignment_id
 * @property int $evaluator_id
 * @property string $evaluation_month
 * @property numeric|null $total_score
 * @property string|null $narrative_notes
 * @property \App\Enums\MonthlyEvaluationStatus $status
 * @property array<array-key, mixed>|null $criteria_snapshot
 * @property \Carbon\CarbonImmutable|null $finalized_at
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipEvaluationAmendment> $amendments
 * @property-read int|null $amendments_count
 * @property-read \App\Models\InternshipAssignment|null $assignment
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipEvaluationDetail> $details
 * @property-read int|null $details_count
 * @property-read \App\Models\User|null $evaluator
 * @method static \Database\Factories\InternshipMonthlyEvaluationFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation finalized()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereCriteriaSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereEvaluationMonth($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereEvaluatorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereFinalizedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereInternshipAssignmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereNarrativeNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereTotalScore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipMonthlyEvaluation withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipMonthlyEvaluation {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string|null $address
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property string|null $partner_pic_name
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipAssignment> $assignments
 * @property-read int|null $assignments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $mentors
 * @property-read int|null $mentors_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipProgram> $programs
 * @property-read int|null $programs_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner active()
 * @method static \Database\Factories\InternshipPartnerFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereContactEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereContactPhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner wherePartnerPicName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipPartner withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipPartner {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $internship_partner_id
 * @property int|null $evaluation_period_id
 * @property string $name
 * @property \Carbon\CarbonImmutable $starts_at
 * @property \Carbon\CarbonImmutable $ends_at
 * @property \App\Enums\InternshipProgramStatus $status
 * @property string|null $description
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipAssignment> $assignments
 * @property-read int|null $assignments_count
 * @property-read \App\Models\EvaluationPeriod|null $evaluationPeriod
 * @property-read \App\Models\InternshipPartner|null $partner
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram active()
 * @method static \Database\Factories\InternshipProgramFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereEndsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereEvaluationPeriodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereInternshipPartnerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereStartsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipProgram withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipProgram {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $internship_assignment_id
 * @property int $student_id
 * @property int|null $from_internship_program_id
 * @property int|null $to_internship_program_id
 * @property int|null $from_mentor_user_id
 * @property int|null $to_mentor_user_id
 * @property \Carbon\CarbonImmutable $effective_date
 * @property string $reason
 * @property \App\Enums\InternshipTransferStatus $status
 * @property int $requested_by
 * @property int|null $decided_by
 * @property \Carbon\CarbonImmutable|null $decided_at
 * @property string|null $decision_notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\InternshipAssignment|null $assignment
 * @property-read \App\Models\User|null $decidedBy
 * @property-read \App\Models\User|null $fromMentor
 * @property-read \App\Models\InternshipProgram|null $fromProgram
 * @property-read \App\Models\User|null $requestedBy
 * @property-read \App\Models\Student|null $student
 * @property-read \App\Models\User|null $toMentor
 * @property-read \App\Models\InternshipProgram|null $toProgram
 * @method static \Database\Factories\InternshipTransferFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer pending()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereDecidedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereDecidedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereDecisionNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereEffectiveDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereFromInternshipProgramId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereFromMentorUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereInternshipAssignmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereRequestedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereStudentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereToInternshipProgramId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereToMentorUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternshipTransfer whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperInternshipTransfer {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $campus_id
 * @property int|null $chair_user_id
 * @property string $code
 * @property string $name
 * @property \App\Enums\OrganizationType $type
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \App\Models\OrganizationAppointment|null $activeChairAppointment
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\OrganizationAppointment> $appointments
 * @property-read int|null $appointments_count
 * @property-read \App\Models\Campus|null $campus
 * @property-read \App\Models\User|null $chair
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ContributionActivity> $contributionActivities
 * @property-read int|null $contribution_activities_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization active()
 * @method static \Database\Factories\OrganizationFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereCampusId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereChairUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Organization withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperOrganization {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $organization_id
 * @property int $user_id
 * @property string $position_title
 * @property \Carbon\CarbonImmutable $valid_from
 * @property \Carbon\CarbonImmutable|null $valid_until
 * @property bool $is_active
 * @property int|null $appointed_by
 * @property string|null $notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\User|null $appointedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\OrganizationPortfolioEvent> $decidedEvents
 * @property-read int|null $decided_events_count
 * @property-read \App\Models\Organization|null $organization
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment active()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment activeAt(\Carbon\CarbonInterface $date)
 * @method static \Database\Factories\OrganizationAppointmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereAppointedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereOrganizationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment wherePositionTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereValidFrom($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationAppointment whereValidUntil($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperOrganizationAppointment {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $contribution_activity_id
 * @property string $event_name
 * @property \Carbon\CarbonImmutable $event_at
 * @property string $location
 * @property string $event_role
 * @property string $event_jobdesk
 * @property string $event_description
 * @property string|null $evidence_url
 * @property \App\Enums\ChairApprovalStatus $chair_approval_status
 * @property int|null $chair_decided_by
 * @property \Carbon\CarbonImmutable|null $chair_decided_at
 * @property string|null $chair_notes
 * @property int $position
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property int|null $organization_appointment_id
 * @property-read \App\Models\OrganizationAppointment|null $appointment
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EvidenceAttachment> $attachments
 * @property-read int|null $attachments_count
 * @property-read \App\Models\ContributionActivity|null $contributionActivity
 * @property-read \App\Models\User|null $decidedBy
 * @method static \Database\Factories\OrganizationPortfolioEventFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent forChair(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereChairApprovalStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereChairDecidedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereChairDecidedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereChairNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereContributionActivityId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereEventAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereEventDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereEventJobdesk($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereEventName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereEventRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereEvidenceUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereLocation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereOrganizationAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrganizationPortfolioEvent whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperOrganizationPortfolioEvent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $student_id
 * @property int $evaluation_period_id
 * @property numeric|null $academic_score
 * @property numeric|null $contribution_score
 * @property numeric|null $internship_score
 * @property numeric $achievement_bonus
 * @property numeric|null $total_score
 * @property \App\Enums\ComplianceStatus $compliance_status
 * @property array<array-key, mixed>|null $compliance_details
 * @property array<array-key, mixed>|null $missing_data
 * @property bool $is_finalized
 * @property array<array-key, mixed>|null $policy_snapshot
 * @property int|null $finalized_by
 * @property \Carbon\CarbonImmutable|null $finalized_at
 * @property string|null $evaluator_notes
 * @property string|null $scholarship_decision_note
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \App\Enums\ScholarshipDecision $scholarship_decision
 * @property int|null $decision_by
 * @property \Carbon\CarbonImmutable|null $decision_at
 * @property \App\Enums\AcademicReviewStatus $academic_review_status
 * @property int|null $academic_reviewed_by
 * @property \Carbon\CarbonImmutable|null $academic_reviewed_at
 * @property string|null $academic_review_notes
 * @property \App\Enums\EvaluationReadinessStatus $readiness_status
 * @property \App\Enums\EvaluationRecommendation|null $recommendation
 * @property array<array-key, mixed>|null $recommendation_reasons
 * @property array<array-key, mixed>|null $domain_scores
 * @property \Carbon\CarbonImmutable|null $decision_effective_date
 * @property \Carbon\CarbonImmutable|null $administrative_executed_at
 * @property int|null $administrative_executed_by
 * @property-read \App\Models\User|null $academicReviewedByUser
 * @property-read \App\Models\User|null $administrativeExecutedByUser
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ScholarshipAppeal> $appeals
 * @property-read int|null $appeals_count
 * @property-read \App\Models\User|null $decisionByUser
 * @property-read \App\Models\EvaluationPeriod|null $evaluationPeriod
 * @property-read \App\Models\User|null $finalizedByUser
 * @property-read \App\Models\Student|null $student
 * @method static \Database\Factories\PerformanceSummaryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereAcademicReviewNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereAcademicReviewStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereAcademicReviewedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereAcademicReviewedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereAcademicScore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereAchievementBonus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereAdministrativeExecutedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereAdministrativeExecutedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereComplianceDetails($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereComplianceStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereContributionScore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereDecisionAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereDecisionBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereDecisionEffectiveDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereDomainScores($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereEvaluationPeriodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereEvaluatorNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereFinalizedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereFinalizedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereInternshipScore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereIsFinalized($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereMissingData($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary wherePolicySnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereReadinessStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereRecommendation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereRecommendationReasons($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereScholarshipDecision($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereScholarshipDecisionNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereStudentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereTotalScore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PerformanceSummary whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperPerformanceSummary {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property numeric $min_gpa
 * @property numeric|null $min_ips
 * @property int $min_contributions
 * @property bool $require_internship
 * @property bool $require_achievement
 * @property int $min_achievements
 * @property numeric $academic_weight
 * @property numeric $contribution_weight
 * @property numeric $internship_weight
 * @property numeric $achievement_bonus_points
 * @property numeric $achievement_bonus_cap
 * @property int $coverage_percentage
 * @property int $min_digital_contents
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EvaluationPeriod> $evaluationPeriods
 * @property-read int|null $evaluation_periods_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ScholarshipRecipient> $recipients
 * @property-read int|null $recipients_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship active()
 * @method static \Database\Factories\ScholarshipFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereAcademicWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereAchievementBonusCap($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereAchievementBonusPoints($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereContributionWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereCoveragePercentage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereInternshipWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereMinAchievements($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereMinContributions($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereMinDigitalContents($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereMinGpa($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereMinIps($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereRequireAchievement($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereRequireInternship($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Scholarship withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperScholarship {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $performance_summary_id
 * @property int $student_id
 * @property int $submitted_by
 * @property string $reason
 * @property \App\Enums\AppealStatus $status
 * @property int|null $reviewed_by
 * @property \Carbon\CarbonImmutable|null $reviewed_at
 * @property string|null $resolution_notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EvidenceAttachment> $attachments
 * @property-read int|null $attachments_count
 * @property-read \App\Models\PerformanceSummary $performanceSummary
 * @property-read \App\Models\User|null $reviewedBy
 * @property-read \App\Models\Student|null $student
 * @property-read \App\Models\User|null $submittedBy
 * @method static \Database\Factories\ScholarshipAppealFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal open()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal wherePerformanceSummaryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereResolutionNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereReviewedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereReviewedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereStudentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereSubmittedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipAppeal whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperScholarshipAppeal {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $student_id
 * @property int $scholarship_id
 * @property \Carbon\CarbonImmutable $started_at
 * @property \Carbon\CarbonImmutable|null $ended_at
 * @property \App\Enums\RecipientStatus $status
 * @property string|null $notes
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \App\Models\Scholarship|null $scholarship
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ScholarshipStatusHistory> $statusHistories
 * @property-read int|null $status_histories_count
 * @property-read \App\Models\Student|null $student
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient active()
 * @method static \Database\Factories\ScholarshipRecipientFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereEndedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereScholarshipId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereStudentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipRecipient withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperScholarshipRecipient {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $scholarship_recipient_id
 * @property \App\Enums\RecipientStatus|null $from_status
 * @property \App\Enums\RecipientStatus $to_status
 * @property string|null $reason
 * @property \Carbon\CarbonImmutable|null $effective_date
 * @property int|null $performance_summary_id
 * @property int|null $actor_id
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\User|null $actor
 * @property-read \App\Models\PerformanceSummary|null $performanceSummary
 * @property-read \App\Models\ScholarshipRecipient|null $recipient
 * @method static \Database\Factories\ScholarshipStatusHistoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereActorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereEffectiveDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereFromStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory wherePerformanceSummaryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereScholarshipRecipientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereToStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScholarshipStatusHistory whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperScholarshipStatusHistory {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property int $campus_id
 * @property string $nim
 * @property string $study_program
 * @property int $entry_year
 * @property \App\Enums\StudentStatus $status
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AcademicRecord> $academicRecords
 * @property-read int|null $academic_records_count
 * @property-read \App\Models\Campus|null $campus
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ContributionActivity> $contributionActivities
 * @property-read int|null $contribution_activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipAssignment> $internshipAssignments
 * @property-read int|null $internship_assignments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipLog> $internshipLogs
 * @property-read int|null $internship_logs_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipTransfer> $internshipTransfers
 * @property-read int|null $internship_transfers_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PerformanceSummary> $performanceSummaries
 * @property-read int|null $performance_summaries_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ScholarshipRecipient> $scholarshipRecipients
 * @property-read int|null $scholarship_recipients_count
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student active()
 * @method static \Database\Factories\StudentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student forUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereCampusId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereEntryYear($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereNim($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereStudyProgram($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Student withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperStudent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $integration_source_id
 * @property int|null $academic_period_id
 * @property int|null $triggered_by
 * @property \App\Enums\SyncStatus $status
 * @property int $records_processed
 * @property int $records_succeeded
 * @property int $records_failed
 * @property string|null $error_summary
 * @property array<array-key, mixed>|null $details
 * @property \Carbon\CarbonImmutable $started_at
 * @property \Carbon\CarbonImmutable|null $finished_at
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property-read \App\Models\AcademicPeriod|null $academicPeriod
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AcademicRecord> $academicRecords
 * @property-read int|null $academic_records_count
 * @property-read \App\Models\IntegrationSource $integrationSource
 * @property-read \App\Models\User|null $triggeredByUser
 * @method static \Database\Factories\SyncLogFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereAcademicPeriodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereDetails($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereErrorSummary($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereFinishedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereIntegrationSourceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereRecordsFailed($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereRecordsProcessed($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereRecordsSucceeded($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SyncLog whereTriggeredBy($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperSyncLog {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property \Carbon\CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property \App\Enums\UserRole $role
 * @property string $dark_mode
 * @property string|null $profile_photo_path
 * @property string|null $remember_token
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property string|null $two_factor_confirmed_at
 * @property int|null $campus_id
 * @property bool $is_active
 * @property int|null $internship_partner_id
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\OrganizationAppointment> $activeOrganizationAppointments
 * @property-read int|null $active_organization_appointments_count
 * @property-read string|null $avatar
 * @property-read \App\Models\Campus|null $campus
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Organization> $chairedOrganizations
 * @property-read int|null $chaired_organizations_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipAssignmentMember> $internshipAssignmentMembers
 * @property-read int|null $internship_assignment_members_count
 * @property-read \App\Models\InternshipPartner|null $internshipPartner
 * @property-read \Illuminate\Notifications\DatabaseNotificationCollection<int, \Illuminate\Notifications\DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\OrganizationAppointment> $organizationAppointments
 * @property-read int|null $organization_appointments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Passkeys\Passkey> $passkeys
 * @property-read int|null $passkeys_count
 * @property-read \App\Models\Student|null $student
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InternshipAssignment> $supervisedAssignments
 * @property-read int|null $supervised_assignments_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCampusId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereDarkMode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereInternshipPartnerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereProfilePhotoPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereTwoFactorConfirmedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereTwoFactorRecoveryCodes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereTwoFactorSecret($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperUser {}
}

