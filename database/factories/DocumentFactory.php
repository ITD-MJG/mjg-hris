<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'title' => fake()->sentence(3),
            'type' => fake()->randomElement(array_keys(Document::TYPES)),
            'tags' => fake()->randomElements(['contract', 'onboarding', 'payroll', 'id', 'renewal'], fake()->numberBetween(1, 3)),
        ];
    }

    /**
     * Attach a current version head.
     */
    public function withVersion(): static
    {
        return $this->afterCreating(function (Document $document) {
            $version = DocumentVersion::factory()->create(['document_id' => $document->id]);
            $document->update(['current_version_id' => $version->id]);
        });
    }
}
