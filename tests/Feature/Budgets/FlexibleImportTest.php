<?php

use App\Enums\OrganizationRole;
use App\Models\Budget;
use App\Models\BudgetComposition;
use App\Models\BudgetImportMapping;
use App\Models\BudgetItem;
use App\Models\ReferenceComposition;
use App\Services\Budgets\BudgetImportService;
use App\Services\Budgets\BudgetInputs;
use App\Services\Budgets\Import\EngineerScheduleReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Etapa 9: importador flexível (analítico SINAPI, planilha própria, empreitada), cronograma do engenheiro
// e composição faltante (base pelo código ou descrição, montada à mão, ajustada, restaurada).
// As planilhas de teste (dados fictícios) saem de scripts/gerar_planilhas_teste.py.

beforeEach(fn () => Storage::fake('local'));

function fixtureBudget(string $name): UploadedFile
{
    $copy = tempnam(sys_get_temp_dir(), 'fx').'.xlsx';
    copy(base_path("tests/Fixtures/orcamentos/$name"), $copy);

    return new UploadedFile($copy, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

/** Envia, confirma a aba 0 e devolve o orçamento gravado (já com a empresa atual definida). */
function importFixture($test, $organization, $user, $project, string $name, array $extra = []): Budget
{
    $response = $test->actingAs($user)->post(route('budgets.import.upload', $project), ['budget_file' => fixtureBudget($name), ...$extra]);
    $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $test->post(route('budgets.import.confirm', [$project, $token]), ['sheet' => 0])->assertRedirect();
    actingIn($organization, $user);

    return Budget::with('items.composition.inputs', 'scheduleRows.values')->sole();
}

/** Composição da base: reboco interno = areia + 0,5 h pedreiro + 0,4 h servente. */
function referenceReboco(): ReferenceComposition
{
    $ref = ReferenceComposition::create(['source' => 'SINAPI', 'version' => '2026-10', 'regime' => 'desonerada', 'code' => '87529',
        'description' => 'REBOCO INTERNO EM PAREDES, ARGAMASSA TRAÇO 1:2:8', 'unit' => 'M2', 'cost' => 27.5]);
    $ref->items()->create(['position' => 1, 'kind' => 'INSUMO', 'category' => 'MATERIAL', 'code' => '370', 'description' => 'AREIA MÉDIA', 'unit' => 'M3', 'coefficient' => 0.02, 'unit_price' => 150]);
    $ref->items()->create(['position' => 2, 'kind' => 'INSUMO', 'category' => 'MAO DE OBRA', 'code' => '88309', 'description' => 'PEDREIRO', 'unit' => 'H', 'coefficient' => 0.5, 'unit_price' => 30]);
    $ref->items()->create(['position' => 3, 'kind' => 'INSUMO', 'category' => 'MAO DE OBRA', 'code' => '88316', 'description' => 'SERVENTE', 'unit' => 'H', 'coefficient' => 0.4, 'unit_price' => 20]);
    ReferenceComposition::create(['source' => 'SINAPI', 'version' => '2026-10', 'regime' => 'desonerada', 'code' => '99999',
        'description' => 'ESCAVAÇÃO MECANIZADA DE VALA', 'unit' => 'M3', 'cost' => 10]);

    return $ref;
}

test('PLN-01 orçamento analítico SINAPI: lê os insumos abaixo de cada serviço, fecha o total e o cronograma por mês', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization, ['start_date' => '2027-02-01', 'expected_end_date' => '2027-12-31']);

    $budget = importFixture($this, $organization, $user, $project, 'TESTE_sinapi_analitico.xlsx');
    $services = $budget->items->where('level', BudgetItem::SERVICE)->keyBy('number');
    expect($budget->source_format)->toBe('analytic')->and($budget->declared_total)->toBe('21000.00')
        ->and($budget->computed_total)->toBe('21000.00')->and($budget->regime)->toBe('desonerada')
        ->and($services)->toHaveCount(3)
        ->and($services['1.1']->composition->origin)->toBe('file')
        ->and($services['1.1']->composition->inputs->pluck('category')->all())->toBe(['Material', 'Material', 'Material', 'Mão de Obra', 'Mão de Obra'])
        ->and($services['1.2']->composition->inputs->firstWhere('code', '87292')->category)->toBe('Serviço');

    // Pedreiro: 200 m² × 0,5 + 100 m² × 0,8 = 180 h; servente: 200 × 0,35 + 100 × 0,3 + 300 × 0,1 = 130 h
    $inputs = collect(app(BudgetInputs::class)->forBudget($budget)['inputs'])->keyBy('code');
    expect($inputs['88309']['quantity'])->toBe('180.0000')->and($inputs['88316']['quantity'])->toBe('130.0000');

    // Cronograma do engenheiro: 2 meses (MÊS 1 / MÊS 2), 30 dias, total = orçamento
    expect($budget->schedule_sheet)->toBe('Cronograma')->and($budget->schedule_period_days)->toBe(30)
        ->and($budget->schedule_total)->toBe('21000.00')
        ->and($budget->scheduleRows->pluck('budget_item_id')->all())->toBe($budget->items->where('level', BudgetItem::STAGE)->pluck('id')->values()->all())
        ->and($budget->scheduleRows->first()->values->pluck('value')->all())->toBe(['9000.00', '6000.00']);

    $this->get(route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'engineer']))->assertOk()
        ->assertSee(__('schedule.engineer.title'))->assertSee('PINTURA')->assertSee(__('schedule.engineer.matches'));
});

test('PLN-02 planilha própria: indicar as colunas, salvar o mapeamento e o próximo arquivo é lido sozinho', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);

    $response = $this->actingAs($user)->post(route('budgets.import.upload', $project), ['budget_file' => fixtureBudget('TESTE_planilha_propria.xlsx')]);
    $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $this->get(route('budgets.import.review', [$project, $token]))->assertOk()->assertSee(__('budgets.mapping.title'))->assertSee('Limpeza do terreno');

    // Sem descrição e total, recusa
    $this->post(route('budgets.import.mapping', [$project, $token]), ['sheet' => 'Planilha', 'header_row' => 3, 'columns' => ['unit' => 2]])
        ->assertSessionHasErrors(['columns.description', 'columns.total']);

    $this->post(route('budgets.import.mapping', [$project, $token]), [
        'sheet' => 'Planilha', 'header_row' => 3, 'save_as' => 'Construtora Exemplo',
        'columns' => ['number' => 0, 'description' => 1, 'unit' => 2, 'quantity' => 3, 'unit_cost' => 4, 'total' => 5, 'code' => ''],
    ])->assertRedirect(route('budgets.import.review', [$project, $token]));
    $this->get(route('budgets.import.review', [$project, $token]))->assertOk()->assertSee(__('budgets.totals_match'))->assertSee(__('budgets.formats.mapped'));
    $this->post(route('budgets.import.confirm', [$project, $token]), ['sheet' => 0])->assertRedirect();

    actingIn($organization, $user);
    $budget = Budget::with('items')->sole();
    expect($budget->source_format)->toBe('mapped')->and($budget->declared_total)->toBe('7400.00')
        ->and($budget->items->where('level', BudgetItem::STAGE)->pluck('description')->all())->toBe(['SERVIÇOS INICIAIS', 'FUNDAÇÕES'])
        ->and(BudgetImportMapping::sole()->columns)->toEqual(['number' => 0, 'description' => 1, 'unit' => 2, 'quantity' => 3, 'unit_cost' => 4, 'total' => 5]);

    // Mesmo cabeçalho: o mapeamento salvo é aplicado sem perguntar
    $response = $this->post(route('budgets.import.upload', $project), ['budget_file' => fixtureBudget('TESTE_planilha_propria.xlsx')]);
    $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $this->get(route('budgets.import.review', [$project, $token]))->assertOk()
        ->assertSee(__('budgets.import.applied_mapping', ['name' => 'Construtora Exemplo']))->assertDontSee(__('budgets.mapping.title'));
});

test('PLN-03 contrato de empreitada: total fecha e o tipo fica gravado; a composição vem da base por descrição parecida', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $reference = referenceReboco();

    $budget = importFixture($this, $organization, $user, $project, 'TESTE_empreitada.xlsx', ['labor_contract' => '1']);
    expect($budget->kind)->toBe('labor_contract')->and($budget->declared_total)->toBe('12330.00')
        ->and($budget->compositions)->toHaveCount(0);

    $reboco = $budget->items->firstWhere('number', '1.2');
    $this->get(route('budgets.compositions.index', $project))->assertOk()->assertSee(__('budgets.compositions.labor_contract_note'))
        ->assertSee(__('budgets.compositions.origins.none'));
    $this->get(route('budgets.compositions.edit', [$project, $reboco]))->assertOk()
        ->assertSee('REBOCO INTERNO EM PAREDES')->assertDontSee('ESCAVAÇÃO MECANIZADA');

    $this->post(route('budgets.compositions.reference', [$project, $reboco]), ['reference_composition_id' => $reference->id])->assertRedirect();
    $composition = $reboco->fresh()->composition;
    expect($composition->origin)->toBe('reference')->and($composition->reference_composition_id)->toBe($reference->id)
        ->and($composition->unit_cost)->toBe('26.0000') // 0,02 × 150 + 0,5 × 30 + 0,4 × 20
        ->and($composition->inputs->pluck('category')->all())->toBe(['MATERIAL', 'MAO DE OBRA', 'MAO DE OBRA']);

    // Horas de pedreiro do reboco: 360 m² × 0,5 = 180 h
    $inputs = collect(app(BudgetInputs::class)->forBudget($budget->fresh())['inputs'])->keyBy('code');
    expect($inputs['88309']['quantity'])->toBe('180.0000');
});

test('PLN-04 montar à mão, ajustar e voltar à original, guardando a origem', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $budget = importFixture($this, $organization, $user, $project, 'TESTE_empreitada.xlsx');
    $service = $budget->items->firstWhere('number', '2.1');

    // Montada à mão (vírgula decimal aceita; linha em branco ignorada)
    $this->put(route('budgets.compositions.save', [$project, $service]), ['lines' => [
        ['category' => 'material', 'code' => 'CIM', 'description' => 'Cimento', 'unit' => 'kg', 'coefficient' => '8,5', 'unit_price' => '0,80'],
        ['category' => 'labor', 'code' => '', 'description' => 'Pedreiro', 'unit' => 'H', 'coefficient' => '0,6', 'unit_price' => '30'],
        ['category' => 'material', 'description' => '', 'coefficient' => ''],
    ]])->assertRedirect();
    $manual = $service->fresh()->composition;
    expect($manual->origin)->toBe('manual')->and($manual->unit_cost)->toBe('24.8000')
        ->and($manual->inputs->pluck('category')->all())->toBe(['Material', 'Mão de Obra'])
        ->and($manual->inputs->last()->code)->toBe('-');

    // Salvar de novo altera a mesma (continua manual)
    $this->put(route('budgets.compositions.save', [$project, $service]), ['lines' => [
        ['category' => 'labor', 'description' => 'Pedreiro', 'unit' => 'H', 'coefficient' => '0.7', 'unit_price' => '30'],
    ]]);
    expect(BudgetComposition::where('budget_item_id', $service->id)->count())->toBe(1)
        ->and($service->fresh()->composition->unit_cost)->toBe('21.0000');

    // Coeficiente zero é recusado
    $this->put(route('budgets.compositions.save', [$project, $service]), ['lines' => [
        ['category' => 'labor', 'description' => 'Pedreiro', 'coefficient' => '0'],
    ]])->assertSessionHasErrors('lines.0.coefficient');

    $this->delete(route('budgets.compositions.restore', [$project, $service]))->assertRedirect();
    expect($service->fresh()->composition)->toBeNull()->and(BudgetComposition::count())->toBe(0);
});

test('PLN-05 ajustar a composição do arquivo cria uma adaptada; restaurar reativa a do arquivo', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $budget = importFixture($this, $organization, $user, $project, 'TESTE_sinapi_analitico.xlsx');
    $service = $budget->items->firstWhere('number', '2.1');
    $file = $service->composition;

    $this->put(route('budgets.compositions.save', [$project, $service]), ['lines' => [
        ['category' => 'material', 'description' => 'TINTA LÁTEX ACRÍLICA', 'unit' => 'L', 'coefficient' => '0.35', 'unit_price' => '20'],
        ['category' => 'labor', 'description' => 'PINTOR', 'unit' => 'H', 'coefficient' => '0.2', 'unit_price' => '32'],
    ]])->assertRedirect();
    $adapted = $service->fresh()->composition;
    expect($adapted->origin)->toBe('adapted')->and($adapted->based_on_id)->toBe($file->id)
        ->and($file->fresh()->active)->toBeFalse();
    $this->get(route('budgets.compositions.edit', [$project, $service]))->assertOk()
        ->assertSee(__('budgets.compositions.origins.adapted'))->assertSee(__('budgets.compositions.restore'));

    $this->delete(route('budgets.compositions.restore', [$project, $service]))->assertRedirect();
    expect($service->fresh()->composition->id)->toBe($file->id)->and(BudgetComposition::where('origin', 'adapted')->count())->toBe(0);
});

test('SEG-PLN técnico só vê as composições; outra empresa não acha o serviço; mapeamento de outro usuário expira', function () {
    [$organization, $manager] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $budget = importFixture($this, $organization, $manager, $project, 'TESTE_sinapi_analitico.xlsx');
    $service = $budget->items->firstWhere('number', '1.1');
    $tech = memberOf($organization, OrganizationRole::TechnicalLead);
    addToTeam($project, $tech);

    $this->actingAs($tech)->get(route('budgets.compositions.edit', [$project, $service]))->assertOk()->assertDontSee(__('budgets.compositions.save'));
    $this->actingAs($tech)->delete(route('budgets.compositions.restore', [$project, $service]))->assertForbidden();
    $this->actingAs($tech)->put(route('budgets.compositions.save', [$project, $service]), ['lines' => []])->assertForbidden();

    [$other, $outsider] = organizationWithUser(OrganizationRole::Admin);
    $otherProject = projectFor($other);
    $this->actingAs($outsider)->get(route('budgets.compositions.edit', [$otherProject, $service]))->assertNotFound();

    // Serviço de outra obra da mesma empresa: 404
    $second = projectFor($organization);
    $this->actingAs($manager)->get(route('budgets.compositions.edit', [$second, $service]))->assertNotFound();

    $response = $this->actingAs($manager)->post(route('budgets.import.upload', $project), ['budget_file' => fixtureBudget('TESTE_planilha_propria.xlsx')]);
    $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $admin = memberOf($organization, OrganizationRole::Admin);
    $this->actingAs($admin)->post(route('budgets.import.mapping', [$project, $token]), ['sheet' => 'Planilha', 'header_row' => 3, 'columns' => ['description' => 1, 'total' => 5]])
        ->assertRedirect(route('budgets.import.create', $project));
    expect(BudgetImportMapping::withoutGlobalScopes()->count())->toBe(0);
});

test('PLN-06 orçamentos-modelo reais: o cronograma do engenheiro acompanha a aba certa e confere com o total', function (string $file, string $sheet, string $schedule, string $total, int $periods, bool $warns) {
    $dir = env('CANTEIROPULSE_EXEMPLOS', 'C:/ObraControl/ObraControl/CanteiroPulse/exemplos-orcamento');
    if (! is_file("$dir/$file")) {
        $this->markTestSkipped('Arquivos de exemplo não encontrados em '.$dir);
    }
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $copy = tempnam(sys_get_temp_dir(), 'real').'.'.pathinfo($file, PATHINFO_EXTENSION);
    copy("$dir/$file", $copy);
    $response = $this->actingAs($user)->post(route('budgets.import.upload', $project), ['budget_file' => new UploadedFile($copy, $file, null, null, true)]);
    $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $index = array_search($sheet, array_column(app(BudgetImportService::class)->load($project, $token, $user)['budgets'], 'sheet'), true);
    $this->post(route('budgets.import.confirm', [$project, $token]), ['sheet' => $index])->assertRedirect();

    actingIn($organization, $user);
    $budget = Budget::with('scheduleRows.values')->sole();
    expect($budget->schedule_sheet)->toBe($schedule)->and($budget->schedule_total)->toBe($total)
        ->and($budget->scheduleRows->flatMap->values->max('period'))->toBe($periods)
        ->and(collect($budget->warnings)->contains(fn ($w) => str_contains($w, __('budgets.import.schedule'))
            || str_contains($w, 'ADMINISTRA')))->toBe($warns);
})->with([
    'pedra tosca desonerada' => ['PAV_PEDRA_TOSCA__ORC.DESONERADA.xlsm', 'ORÇAMENTO', 'CRONOGRAMA', '1005731.64', 4, false],
    'pedra tosca onerada (administração com diferença no Excel)' => ['PAV_PEDRA_TOSCA__ORC.ONERADA.xlsm', 'ORÇAMENTO', 'CRONOGRAMA', '1018637.89', 4, true],
    'asfalto, aba sem desoneração' => ['PAV_ASFALTICA__PAV.ASFALTICA_ORC.xlsx', 'ORC_SD', 'CRONO_SD', '1987823.33', 5, false],
]);

test('PLN-07 planilha própria com subtotal por etapa e sem coluna de item: lê tudo e vale o último total; nome já usado é recusado', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $book = new Spreadsheet;
    $book->getActiveSheet()->setTitle('Obra')->fromArray([
        ['Serviço', 'Un', 'Qtde', 'Valor'],
        ['Mobilização', 'vb', 1, 500],                       // serviço antes de qualquer etapa
        ['FUNDAÇÃO'],
        ['Escavação', 'm3', 10, 300],
        ['Concreto', 'm3', 2, 1400],
        ['Subtotal fundação', null, null, 1700],
        ['ESTRUTURA'],
        ['Pilares', 'm3', 3, 2400],
        ['TOTAL', null, null, 4600],
    ]);
    $path = tempnam(sys_get_temp_dir(), 'own').'.xlsx';
    (new Xlsx($book))->save($path);
    $file = new UploadedFile($path, 'obra.xlsx', null, null, true);

    $response = $this->actingAs($user)->post(route('budgets.import.upload', $project), ['budget_file' => $file]);
    $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $columns = ['description' => 0, 'unit' => 1, 'quantity' => 2, 'total' => 3];
    // Nome já usado por outro usuário da empresa: recusado (não sobrescreve)
    actingIn($organization, $user);
    BudgetImportMapping::create(['name' => 'Do colega', 'header' => ['X'], 'columns' => ['description' => 0, 'total' => 1], 'created_by' => memberOf($organization, OrganizationRole::Admin)->id]);
    $this->post(route('budgets.import.mapping', [$project, $token]), ['sheet' => 'Obra', 'header_row' => 1, 'columns' => $columns, 'save_as' => 'Do colega'])
        ->assertSessionHasErrors('save_as');
    $this->post(route('budgets.import.mapping', [$project, $token]), ['sheet' => 'Obra', 'header_row' => 1, 'columns' => $columns, 'save_as' => 'Obra simples']);
    $result = app(BudgetImportService::class)->load($project, $token, $user);
    $items = collect($result['budgets'][0]['items']);
    expect($items->where('level', 1)->pluck('description')->all())->toBe(['FUNDAÇÃO', 'ESTRUTURA'])
        ->and($items->where('level', 3)->pluck('number')->all())->toBe(['0.1', '1.1', '1.2', '2.1'])
        ->and($result['budgets'][0]['declared_total'])->toBe('4600.00')
        ->and($result['budgets'][0]['computed_total'])->toBe('4600.00')
        ->and(BudgetImportMapping::where('name', 'Do colega')->sole()->columns)->toEqual(['description' => 0, 'total' => 1])
        ->and(BudgetImportMapping::withoutGlobalScopes()->count())->toBe(2);
});

test('PLN-08 cronograma com o valor antes do % e % escrito em pontos (25 = 25%)', function () {
    $rows = [
        ['ITEM', 'DESCRIÇÃO', '%', 'VALOR (R$)', '30 DIAS', null, '60 DIAS'],
        [null, null, null, null, 'VALOR (R$)', '%', 'VALOR (R$)', '%'],
        [1, 'ETAPA ÚNICA', 100, 1000, 250, 25, 750, 75],
        ['TOTAL GERAL', null, null, 1000],
    ];
    $schedule = app(EngineerScheduleReader::class)->read('CRONO', $rows);
    expect($schedule['rows'][0]['values'])->toBe([
        ['period' => 1, 'percent' => '0.25', 'value' => '250.00'],
        ['period' => 2, 'percent' => '0.75', 'value' => '750.00'],
    ])->and($schedule['total'])->toBe('1000.00')->and($schedule['period_days'])->toBe(30);
});
