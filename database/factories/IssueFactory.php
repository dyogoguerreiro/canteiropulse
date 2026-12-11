<?php

namespace Database\Factories;

use App\Enums\IssuePriority;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Issue> */
class IssueFactory extends Factory
{
    protected $model = Issue::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'organization_id' => fn (array $attributes) => Project::withoutGlobalScopes()->find($attributes['project_id'])->organization_id,
            'title' => fake()->randomElement(['Infiltração na laje', 'Trinca na parede', 'Falta de material', 'Desnível no piso']),
            'description' => fake()->sentence(12),
            'location' => 'Bloco '.fake()->randomLetter(),
            'priority' => IssuePriority::Medium,
            'created_by' => User::factory(),
        ];
    }
}
