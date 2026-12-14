<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\InternshipPartnerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperInternshipPartner
 */
class InternshipPartner extends Model {
    /** @use HasFactory<InternshipPartnerFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'address',
        'contact_email',
        'contact_phone',
        'partner_pic_name',
        'is_active',
    ];

    /**
     * @param  Builder<InternshipPartner>  $query
     * @return Builder<InternshipPartner>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /** @return HasMany<InternshipProgram, $this> */
    public function programs(): HasMany {
        return $this->hasMany(InternshipProgram::class);
    }

    /** @return HasMany<InternshipAssignment, $this> */
    public function assignments(): HasMany {
        return $this->hasMany(InternshipAssignment::class);
    }

    /** @return HasMany<User, $this> */
    public function mentors(): HasMany {
        return $this->hasMany(User::class, 'internship_partner_id')
            ->where('role', UserRole::InternshipPic);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'is_active' => 'boolean',
        ];
    }
}
