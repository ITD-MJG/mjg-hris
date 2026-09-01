<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'emergency_contact' => fake()->name().' ('.fake()->phoneNumber().')',
            'department_id' => Department::factory(),
            'position_id' => Position::factory(),
            'hire_date' => fake()->date(),
            'employment_status' => Employee::STATUS_ACTIVE,
            'manager_id' => null,
            'user_id' => null,
        ];
    }

    public function terminated(): static
    {
        return $this->state(fn () => [
            'employment_status' => Employee::STATUS_TERMINATED,
        ]);
    }

    public function onLeave(): static
    {
        return $this->state(fn () => [
            'employment_status' => Employee::STATUS_ON_LEAVE,
        ]);
    }
}
