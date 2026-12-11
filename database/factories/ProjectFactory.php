<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Organization;
use App\Models\Project;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-6 months', '+1 month');

        return [
            'organization_id' => fn () => app(CurrentOrganization::class)->id() ?? Organization::factory(),
            'code' => 'OB-'.fake()->unique()->numerify('####'),
            'name' => 'Residencial '.fake()->lastName(),
            'client_name' => fake()->name(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'state' => fake()->stateAbbr(),
            'start_date' => $start,
            'expected_end_date' => (clone $start)->modify('+'.fake()->numberBetween(3, 18).' months'),
            'estimated_value' => fake()->numberBetween(80000, 3000000).'.00',
            'status' => ProjectStatus::InProgress,
        ];
    }

    public function forOrganization(Organization $organization): static
    {
        return $this->state(['organization_id' => $organization->id]);
    }
}
