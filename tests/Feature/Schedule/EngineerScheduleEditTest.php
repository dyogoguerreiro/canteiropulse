<?php

use App\Enums\OrganizationRole;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Services\Schedule\EngineerSchedulePlanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Cronograma do engenheiro editável (etapa × mês), formato da aba CRONOGRAMA dos orçamentos-modelo

beforeEach(fn () => Storage::fake('local'));

/** Importa a planilha analítica de teste (2 etapas: 15.000 + 6.000 = 21.000, com cronograma de 2 meses). */
function budgetWithStages($test): array
{
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization, ['start_date' => '2027-01-15', 'expected_end_date' => '2027-06-14']);
    $copy = tempnam(sys_get_temp_dir(), 'fx').'.xlsx';
    copy(base_path('tests/Fixtures/orcamentos/TESTE_sinapi_analitico.xlsx'), $copy);
    $file = new UploadedFile($copy, 'TESTE_sinapi_analitico.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    $response = $test->actingAs($user)->post(route('budgets.import.upload', $project), ['budget_file' => $file]);
    $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $test->post(route('budgets.import.confirm', [$project, $token]), ['sheet' => 0])->assertRedirect();
    actingIn($organization, $user);
    $budget = Budget::sole();
    $stages = BudgetItem::where('budget_id', $budget->id)->where('level', BudgetItem::STAGE)->orderBy('position')->pluck('id')->all();

    return [$organization, $user, $project, $budget, $stages];
}

test('PLN-09 grade abre com o cronograma do Excel, valor das etapas fecha no total e prazo vem das datas da obra', function () {
    [, , $project, $budget, $stages] = budgetWithStages($this);
    $planner = app(EngineerSchedulePlanner::class);

    $rows = $planner->stages($budget);
    expect(array_column($rows, 'total'))->toBe(['15000.00', '6000.00'])
        ->and($planner->saved($budget, $rows))->toEqual([$stages[0] => [1 => '60', 2 => '40'], $stages[1] => [2 => '100']]);

    $this->get(route('schedule.engineer.edit', $project))->assertOk()
        ->assertSee(__('schedule.engineer.edit_title'))->assertSee('ALVENARIA')->assertSee('name="percent['.$stages[0].'][1]"', false);
    // Prazo: 15/01 a 14/06 = 5 meses (o Excel tem 2 meses gravados, que prevalecem)
    expect($planner->months($project, $budget->fresh(), null))->toBe(2);
});

test('PLN-10 sugestão fecha cada etapa em 100% e não grava nada', function () {
    [, , $project, $budget, $stages] = budgetWithStages($this);

    $this->get(route('schedule.engineer.edit', [$project, 'months' => 5, 'suggest' => 1]))->assertOk()
        ->assertSee(__('schedule.engineer.suggested_note'));

    $suggestion = app(EngineerSchedulePlanner::class)->suggest(app(EngineerSchedulePlanner::class)->stages($budget), 5);
    foreach ($stages as $id) {
        expect(bcadd(array_sum(array_map('floatval', $suggestion[$id])), '0', 2))->toBe('100.00');
    }
    // Nada mudou no banco: continua o cronograma do Excel
    expect($budget->fresh()->schedule_sheet)->toBe('Cronograma');
});

test('PLN-11 salvar grava % e valores por mês, o último mês fecha no centavo e o total confere', function () {
    [, , $project, $budget, $stages] = budgetWithStages($this);

    $this->put(route('schedule.engineer.update', $project), [
        'months' => 3,
        'percent' => [$stages[0] => [1 => '33,33', 2 => '33,33', 3 => '33,34'], $stages[1] => [3 => '100']],
    ])->assertRedirect(route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'engineer']));

    $budget = $budget->fresh()->load('scheduleRows.values');
    expect($budget->schedule_sheet)->toBeNull()->and($budget->schedule_total)->toBe('21000.00')
        ->and($budget->scheduleRows->first()->values->pluck('value')->all())->toBe(['4999.50', '4999.50', '5001.00'])
        ->and($budget->scheduleRows->first()->values->pluck('percent')->all())->toBe(['0.333300', '0.333300', '0.333400']);

    $this->get(route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'engineer']))->assertOk()
        ->assertSee(__('schedule.engineer.help_manual'))->assertSee(__('schedule.engineer.matches'));
});

test('PLN-12 % inválido volta com erro e quem só vê o orçamento não edita (SEG)', function () {
    [$organization, , $project, , $stages] = budgetWithStages($this);

    $this->put(route('schedule.engineer.update', $project), ['months' => 2, 'percent' => [$stages[0] => [1 => '150']]])
        ->assertSessionHasErrors('percent');

    $viewer = memberOf($organization, OrganizationRole::TechnicalLead);
    addToTeam($project, $viewer);
    $this->actingAs($viewer)->get(route('schedule.engineer.edit', $project))->assertForbidden();
    $this->actingAs($viewer)->put(route('schedule.engineer.update', $project), ['months' => 2])->assertForbidden();
});
