<?php

namespace Database\Factories;

use App\Models\ContractDraft;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractDraft>
 */
class ContractDraftFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Fixed dates so the derived end_date matches the reference drafts:
        // 14 September 2026 -> 13 March 2027 for a 6-month term.
        $start = now()->setDate(2026, 9, 14)->startOfDay();

        return [
            'nomor' => sprintf(
                '%03d/PKWT/MJG/IX/2026',
                fake()->unique()->numberBetween(1, 999),
            ),
            'full_name' => fake()->name(),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-40 years', '-20 years'),
            'gender' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'address' => fake()->address(),
            'ktp_number' => (string) fake()->numerify('################'),
            'position_name' => fake()->jobTitle(),
            'department_name' => fake()->randomElement([
                'Marketing Public Health',
                'Human Capital & General Affairs',
                'Finance',
            ]),
            'work_pattern' => ContractDraft::WORK_PATTERN_5_DAY,
            'duration_months' => 6,
            'start_date' => $start,
            'end_date' => $start->copy()->addMonthsNoOverflow(6)->subDay(),
            'status' => ContractDraft::STATUS_DRAFT,
        ];
    }

    /**
     * The 6-day (Monday - Saturday) work pattern.
     */
    public function sixDayWeek(): static
    {
        return $this->state(fn () => [
            'work_pattern' => ContractDraft::WORK_PATTERN_6_DAY,
        ]);
    }

    /**
     * The 5-day (Monday - Friday) work pattern.
     */
    public function fiveDayWeek(): static
    {
        return $this->state(fn () => [
            'work_pattern' => ContractDraft::WORK_PATTERN_5_DAY,
        ]);
    }

    /**
     * A draft that has already been rendered to a PKWT file.
     */
    public function generated(): static
    {
        return $this->state(fn () => [
            'status' => ContractDraft::STATUS_GENERATED,
        ]);
    }
}
