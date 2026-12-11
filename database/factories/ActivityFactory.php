<?php

namespace Database\Factories;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Activity> */
class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            // Mesma empresa da obra (a FK composta exige)
            'organization_id' => fn (array $attributes) => Project::withoutGlobalScopes()->find($attributes['project_id'])->organization_id,
            'name' => fake()->randomElement(['Fundação', 'Alvenaria', 'Instalações elétricas', 'Cobertura', 'Revestimento', 'Pintura']),
            'stage' => fake()->randomElement(['Estrutura', 'Vedação', 'Acabamento']),
            'start_date' => now()->subDays(20),
            'due_date' => now()->addDays(20),
            'progress' => '0',
            'status' => ActivityStatus::NotStarted,
        ];
    }

    /** RN-016: prazo vencido e não concluída. */
    public function late(): static
    {
        return $this->state(['due_date' => now()->subDays(5), 'status' => ActivityStatus::InProgress, 'progress' => '40']);
    }
}
