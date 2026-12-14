<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CampusFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperCampus
 */
class Campus extends Model {
    /** @use HasFactory<CampusFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'address',
        'is_active',
    ];

    /**
     * @param  Builder<Campus>  $query
     * @return Builder<Campus>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Student, $this> */
    public function students(): HasMany {
        return $this->hasMany(Student::class);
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
