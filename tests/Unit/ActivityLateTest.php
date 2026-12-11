<?php

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Services\Activities\ActivityService;
use Carbon\CarbonImmutable;

// RN-016: atrasada = prazo anterior a hoje e situação diferente de concluída/cancelada

test('RN-016 regra de atraso', function (?string $due, ActivityStatus $status, bool $late) {
    $activity = new Activity(['status' => $status, 'due_date' => $due]);

    expect($activity->isLate(CarbonImmutable::parse('2026-06-15')))->toBe($late);
})->with([
    'vencida em andamento' => ['2026-06-14', ActivityStatus::InProgress, true],
    'vencida não iniciada' => ['2026-05-01', ActivityStatus::NotStarted, true],
    'vence hoje' => ['2026-06-15', ActivityStatus::InProgress, false],
    'no prazo' => ['2026-07-01', ActivityStatus::InProgress, false],
    'vencida concluída' => ['2026-06-01', ActivityStatus::Completed, false],
    'vencida cancelada' => ['2026-06-01', ActivityStatus::Cancelled, false],
    'sem prazo' => [null, ActivityStatus::InProgress, false],
]);

test('RN-014 normalização: concluída força 100% e avanço inicia a atividade', function () {
    expect(ActivityService::normalize(['status' => 'completed', 'progress' => '10']))
        ->toMatchArray(['status' => 'completed', 'progress' => '100'])
        ->and(ActivityService::normalize(['status' => 'not_started', 'progress' => '5']))
        ->toMatchArray(['status' => 'in_progress', 'progress' => '5'])
        ->and(ActivityService::normalize(['status' => 'not_started', 'progress' => '0']))
        ->toMatchArray(['status' => 'not_started']);
});
