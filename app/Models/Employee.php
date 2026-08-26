<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'full_name',
    'email',
    'phone',
    'emergency_contact',
    'photo_path',
    'department',
    'position',
    'manager_id',
    'hire_date',
    'employment_status',
    'user_id',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ON_LEAVE = 'on-leave';

    public const STATUS_TERMINATED = 'terminated';

    public const EMPLOYEE_EDITABLE_FIELDS = [
        'email',
        'phone',
        'emergency_contact',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Employee::class, 'manager_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('employment_status', '!=', self::STATUS_TERMINATED);
    }

    /**
     * Human-readable employment status label.
     */
    public function statusLabel(): Attribute
    {
        return Attribute::get(fn () => ucfirst(str_replace('-', ' ', $this->employment_status)));
    }
}
