<?php

namespace App\Models;

use Database\Factories\ContractDraftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A PKWT prepared for a candidate who is not (yet) an employee.
 *
 * This is the staging record between "HR wants to hire someone" and "that
 * person exists in the HRIS". It owns the party details, the contract terms,
 * and the generated file, and is linked to a real Employee only once the
 * candidate is onboarded.
 */
#[Fillable([
    'nomor',
    'full_name',
    'birth_place',
    'birth_date',
    'gender',
    'address',
    'ktp_number',
    'position_name',
    'department_name',
    'work_pattern',
    'duration_months',
    'start_date',
    'end_date',
    'status',
    'template_version',
    'document_id',
    'employee_id',
])]
class ContractDraft extends Model
{
    /** @use HasFactory<ContractDraftFactory> */
    use HasFactory;

    public const WORK_PATTERN_5_DAY = '5_day';

    public const WORK_PATTERN_6_DAY = '6_day';

    /**
     * Work patterns select which Pasal 4 variant survives rendering. The
     * wording itself lives in the .docx template, not here.
     */
    public const WORK_PATTERNS = [
        self::WORK_PATTERN_5_DAY => '5 days (Monday - Friday)',
        self::WORK_PATTERN_6_DAY => '6 days (Monday - Saturday)',
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_GENERATED = 'generated';

    public const STATUS_ONBOARDED = 'onboarded';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_GENERATED => 'Generated',
        self::STATUS_ONBOARDED => 'Onboarded',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'duration_months' => 'integer',
        ];
    }

    /**
     * The generated PKWT file. Null until the draft has been rendered.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * The employee this candidate became. Null until onboarded.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * A draft may be rendered once its party details and terms are complete.
     * The generator is a pure function of these fields, so an incomplete
     * record would otherwise produce a signed contract with a blank NIK or
     * address.
     */
    public function isReadyToGenerate(): bool
    {
        return filled($this->nomor)
            && filled($this->full_name)
            && filled($this->birth_place)
            && filled($this->birth_date)
            && filled($this->gender)
            && filled($this->address)
            && filled($this->ktp_number)
            && filled($this->position_name)
            && filled($this->department_name)
            && filled($this->work_pattern)
            && filled($this->duration_months)
            && filled($this->start_date)
            && filled($this->end_date);
    }
}
