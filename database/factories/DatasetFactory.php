<?php

namespace Database\Factories;

use App\Models\Dataset;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Dataset> */
class DatasetFactory extends Factory
{
    protected $model = Dataset::class;

    public function import(): static
    {
        return $this->state(fn (): array => ['origin' => 'import']);
    }

    public function fromFeedback(): static
    {
        return $this->state(fn (): array => ['origin' => 'feedback']);
    }

    public function verifiedBy(User $admin): static
    {
        return $this->state(fn (): array => ['verified_by' => $admin->getKey()]);
    }

    public function definition(): array
    {
        return [
            'text' => fake('id_ID')->unique()->paragraphs(3, true),
            'label' => fake()->randomElement(['valid', 'hoax', 'meragukan']),
            'source' => fake('id_ID')->company(),
            'origin' => 'manual',
            'feedback_id' => null,
            'submission_id' => null,
            'verified_by' => null,
        ];
    }
}
