<?php

use App\Enums\OrganizationRole;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Services\Budgets\Import\BudgetWorkbookReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Importação do orçamento em Excel (CanteiroPulse, etapa 1): ler, conferir, confirmar, revisões e permissões.

/** Excel pequeno no padrão do escritório: aba ORÇAMENTO (2 etapas, 3 serviços) e aba COMP.UNIT. (1 composição). */
function budgetWorkbook(string $declaredTotal = '1350.00', string $sheet = 'ORÇAMENTO'): UploadedFile
{
    $book = new Spreadsheet;
    $ws = $book->getActiveSheet()->setTitle($sheet);
    $ws->fromArray([
        ['ESTADO DO CEARÁ'], [], ['OBRA:', null, null, null, null, null, null, null, 'BDI UTILIZADO', 1.25], ['PAVIMENTAÇÃO DA RUA A'],
        ['MUNICÍPIO:'], ['MIRAÍMA'], ['DATA BASE:'], ['TABELA SEINFRA 028.1 DESONERADA'], [null, 'DATA REFERÊNCIA TÉCNICA: 10/2023'], [],
        ['ITEM', 'FONTE', 'CÓDIGO', 'DESCRIÇÃO DOS SERVIÇOS', 'UNID.', 'QUANT.', 'PREÇO UNIT. S/ BDI', 'PREÇO UNIT. C/ BDI', 'PREÇO TOTAL (R$)'],
        [1, null, null, 'SERVIÇOS PRELIMINARES', null, null, null, null, 250],
        [1.1, 'SEINFRA', 'C1937', 'PLACAS PADRÃO DE OBRA', 'M2', 2, 100, 125, 250],
        [2, null, null, 'PAVIMENTAÇÃO', null, null, null, null, 1100],
        [2.1, 'SEINFRA', 'C3233', 'REGULARIZAÇÃO DO SUB-LEITO', 'M2', 100, 4, 5, 500],
        [2.2, 'SINAPI', '94267', 'MEIO-FIO', 'M', 40, 12, 15, 600],
        ['TOTAL GERAL DA OBRA C/ BDI (R$)', null, null, null, null, null, null, null, (float) $declaredTotal],
        [], ['MIRAÍMA-CE, SETEMBRO DE 2025'],
    ]);
    $comp = $book->createSheet()->setTitle('COMP.UNIT.');
    $comp->fromArray([
        ['COMPOSIÇÃO DE PREÇO UNITÁRIO'],
        ['1.1. C1937 PLACAS PADRÃO DE OBRA (M2)'],
        ['Material', null, 'FONTE', 'UNID', 'COEFICIENTE', 'PREÇO UNITÁRIO', 'TOTAL'],
        ['I0537', 'CHAPA DE AÇO GALVANIZADA', 'SEINFRA', 'M2', 1.02, 50, 51],
        [null, null, null, null, 'TOTAL Material:', null, 51],
        ['Mão de Obra', null, 'FONTE', 'UNID', 'COEFICIENTE', 'PREÇO UNITÁRIO', 'TOTAL'],
        ['I2543', 'SERVENTE', 'SEINFRA', 'H', 2.5, 19.6, 49],
        [null, null, null, null, 'VALOR:', null, 100],
        ['2.1. C3233 REGULARIZAÇÃO DO SUB-LEITO (M2)'],
        ['Material', null, 'FONTE', 'UNID', 'COEFICIENTE', 'PREÇO UNITÁRIO', 'TOTAL'],
        ['I0100', 'AREIA', 'SEINFRA', 'M3', 0.2, 10.2, 2.04],
        ['Mão de Obra', null, 'FONTE', 'UNID', 'COEFICIENTE', 'PREÇO UNITÁRIO', 'TOTAL'],
        ['I2543', 'SERVENTE', 'SEINFRA', 'H', 0.1, 19.6, 1.96],
        [null, null, null, null, 'VALOR:', null, 4],
        ['2.2. 94267 MEIO-FIO (M)'],
        ['Geral', null, 'FONTE', 'UNID', 'COEFICIENTE', 'PREÇO UNITÁRIO', 'TOTAL'],
        ['I2896', 'TRANSPORTE', 'SEINFRA', 'TXKM', 0.5, 1, 0.5],
        [null, null, null, null, 'VALOR:', null, 12],
    ]);
    $path = tempnam(sys_get_temp_dir(), 'orc').'.xlsx';
    (new Xlsx($book))->save($path);

    return new UploadedFile($path, 'orcamento.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

/** Envia o arquivo e devolve o token da conferência. */
function uploadBudget($test, $user, $project, ?UploadedFile $file = null): string
{
    $response = $test->actingAs($user)->post(route('budgets.import.upload', $project), ['budget_file' => $file ?? budgetWorkbook()]);
    $response->assertRedirect();

    return basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
}

beforeEach(fn () => Storage::fake('local'));

test('IMP-01 enviar o Excel mostra a conferência e não grava nada no banco', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);

    $token = uploadBudget($this, $user, $project);
    $this->get(route('budgets.import.review', [$project, $token]))->assertOk()
        ->assertSee('ORÇAMENTO')->assertSee('PAVIMENTAÇÃO DA RUA A')->assertSee(__('budgets.totals_match'));

    expect(Budget::withoutGlobalScopes()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toHaveCount(1); // só a leitura em JSON; o Excel já foi apagado
});

test('IMP-02 confirmar grava a estrutura, os totais e as composições ligadas aos serviços', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $token = uploadBudget($this, $user, $project);

    $this->post(route('budgets.import.confirm', [$project, $token]), ['sheet' => 0])
        ->assertRedirect(route('projects.show', [$project, 'tab' => 'budget']));

    actingIn($organization, $user);
    $budget = Budget::with('items.composition.inputs')->sole();
    $items = $budget->items;
    expect($budget->revision)->toBe(1)
        ->and($budget->declared_total)->toBe('1350.00')->and($budget->computed_total)->toBe('1350.00')
        ->and($budget->bdi_percent)->toBe('25.0000')->and($budget->regime)->toBe('desonerada')
        ->and($budget->budget_date->format('Y-m'))->toBe('2025-09')
        ->and($items->where('level', BudgetItem::STAGE)->pluck('description')->all())->toBe(['SERVIÇOS PRELIMINARES', 'PAVIMENTAÇÃO'])
        ->and($items->where('level', BudgetItem::SERVICE))->toHaveCount(3);

    $curb = $items->firstWhere('number', '2.2');
    expect($curb->parent_id)->toBe($items->firstWhere('number', '2')->id)
        ->and($curb->quantity)->toBe('40.0000')->and($curb->total)->toBe('600.00');

    $sign = $items->firstWhere('number', '1.1');
    expect($sign->composition->unit_cost)->toBe('100.0000')
        ->and($sign->composition->inputs->pluck('category')->all())->toBe(['Material', 'Mão de Obra'])
        ->and($sign->composition->inputs->last()->coefficient)->toBe('2.5000000');

    $this->get(route('projects.show', [$project, 'tab' => 'budget']))->assertOk()->assertSee('REGULARIZAÇÃO DO SUB-LEITO')->assertSee('SERVENTE');
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('IMP-03 reimportar cria a revisão 2 e a 1 fica guardada como substituída', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $this->post(route('budgets.import.confirm', [$project, uploadBudget($this, $user, $project)]), ['sheet' => 0]);
    $this->post(route('budgets.import.confirm', [$project, uploadBudget($this, $user, $project)]), ['sheet' => 0]);

    $budgets = Budget::withoutGlobalScopes()->orderBy('revision')->get();
    expect($budgets->pluck('revision')->all())->toBe([1, 2])
        ->and($budgets->pluck('status')->all())->toBe(['superseded', 'active']);
});

test('IMP-04 soma dos serviços diferente do TOTAL GERAL gera aviso na conferência', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $token = uploadBudget($this, $user, $project, budgetWorkbook('9999.00'));

    $this->get(route('budgets.import.review', [$project, $token]))->assertOk()->assertSee(__('budgets.totals_differ'));
});

test('IMP-05 arquivo que não é Excel é recusado', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);

    $this->actingAs($user)->post(route('budgets.import.upload', $project), ['budget_file' => UploadedFile::fake()->create('orcamento.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('budget_file');
    $this->actingAs($user)->post(route('budgets.import.upload', $project), ['budget_file' => UploadedFile::fake()->createWithContent('orcamento.xlsx', 'não é um zip')])
        ->assertSessionHasErrors('budget_file');
    expect(Budget::withoutGlobalScopes()->count())->toBe(0);
});

test('SEG-IMP permissões: técnico só vê, colaborador não vê, outra empresa e outro usuário não usam a conferência', function () {
    [$organization, $manager] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $token = uploadBudget($this, $manager, $project);
    $tech = memberOf($organization, OrganizationRole::TechnicalLead);
    $worker = memberOf($organization, OrganizationRole::Collaborator);
    [$other, $stranger] = organizationWithUser(OrganizationRole::Admin);

    $this->actingAs($tech)->get(route('budgets.import.create', $project))->assertForbidden();
    $this->actingAs($tech)->post(route('budgets.import.confirm', [$project, $token]), ['sheet' => 0])->assertForbidden();
    $this->actingAs($worker)->get(route('projects.show', [$project, 'tab' => 'budget']))->assertForbidden();
    $this->actingAs($stranger)->get(route('budgets.import.review', [$project, $token]))->assertNotFound();

    // Outro gestor da mesma empresa não confirma a conferência de quem enviou
    $otherManager = memberOf($organization, OrganizationRole::Manager);
    $this->actingAs($otherManager)->post(route('budgets.import.confirm', [$project, $token]), ['sheet' => 0])
        ->assertRedirect(route('budgets.import.create', $project));
    expect(Budget::withoutGlobalScopes()->count())->toBe(0);

    $this->actingAs($manager)->post(route('budgets.import.confirm', [$project, $token]), ['sheet' => 0]);
    $this->actingAs($tech)->get(route('projects.show', [$project, 'tab' => 'budget']))->assertOk()->assertSee('MEIO-FIO');
});

test('IMP-06 os orçamentos-modelo reais do escritório: total lido igual ao TOTAL GERAL', function (string $file, ?string $compositions, string $total) {
    $dir = env('CANTEIROPULSE_EXEMPLOS', 'C:/ObraControl/ObraControl/CanteiroPulse/exemplos-orcamento');
    if (! is_file("$dir/$file")) {
        $this->markTestSkipped('Arquivos de exemplo não encontrados em '.$dir);
    }
    $result = app(BudgetWorkbookReader::class)->read("$dir/$file", $compositions ? "$dir/$compositions" : null);

    expect($result['budgets'][0]['computed_total'])->toBe($total)
        ->and($result['budgets'][0]['declared_total'])->toBe($total);
})->with([
    'pedra tosca desonerada' => ['PAV_PEDRA_TOSCA__ORC.DESONERADA.xlsm', null, '1005731.64'],
    'pedra tosca onerada' => ['PAV_PEDRA_TOSCA__ORC.ONERADA.xlsm', null, '1018633.55'],
    'asfalto (com composições)' => ['PAV_ASFALTICA__PAV.ASFALTICA_ORC.xlsx', 'PAV_ASFALTICA__PAV.ASFALTICA_ORC_COMP.UNIT.xlsx', '1987790.39'],
    'intertravado desonerado' => ['PAV_INTERTRAVADO__PAV.INT.RUAS_ORC_DES.xlsx', null, '2188496.09'],
    'intertravado onerado' => ['PAV_INTERTRAVADO__PAV.INT.RUAS_ORC_N_DES.xlsx', 'PAV_INTERTRAVADO__PAV.INT.RUAS_N_DES_COMP.UNI.xlsx', '2031481.41'],
]);

test('INS-01 destrincha os serviços em insumos, soma os iguais e fecha com o custo direto do orçamento', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $this->post(route('budgets.import.confirm', [$project, uploadBudget($this, $user, $project)]), ['sheet' => 0]);

    actingIn($organization, $user);
    $r = app(App\Services\Budgets\BudgetInputs::class)->forBudget(Budget::sole());
    $byCode = collect($r['inputs'])->keyBy('code');

    // Servente: 2 m² × 2,5 h (placa) + 100 m² × 0,1 h (regularização) = 15 h, numa linha só
    expect($byCode['I2543']['quantity'])->toBe('15.0000')
        ->and($byCode['I2543']['type'])->toBe('labor')
        ->and($byCode['I2543']['services'])->toHaveCount(2)
        ->and($byCode['I2543']['total'])->toBe('294.00')
        ->and($byCode['I0537']['quantity'])->toBe('2.0400')
        // Meio-fio: a composição (transporte) não fecha, então o serviço entra inteiro: 40 m × R$ 12,00
        ->and($byCode['94267']['whole_service'])->toBeTrue()
        ->and($byCode['94267']['type'])->toBe('service')
        ->and($byCode['94267']['total'])->toBe('480.00')
        ->and($r['direct_cost_inputs'])->toBe('1080.00')
        ->and($r['direct_cost_budget'])->toBe('1080.00')
        ->and($r['without_composition'])->toBeEmpty();

    $this->get(route('projects.show', [$project, 'tab' => 'budget', 'view' => 'inputs']))->assertOk()
        ->assertSee('SERVENTE')->assertSee(__('budgets.inputs_view.whole_service'));
});

test('INS-02 serviço sem composição no arquivo aparece na lista de pendentes da destrinchagem', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $file = budgetWorkbook();
    $book = PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
    $book->removeSheetByIndex(1);                                   // sem a aba de composições
    (new Xlsx($book))->save($file->getPathname());
    $this->post(route('budgets.import.confirm', [$project, uploadBudget($this, $user, $project, $file)]), ['sheet' => 0]);

    actingIn($organization, $user);
    $r = app(App\Services\Budgets\BudgetInputs::class)->forBudget(Budget::sole());
    expect($r['inputs'])->toBeEmpty()->and(collect($r['without_composition'])->pluck('number')->all())->toBe(['1.1', '2.1', '2.2']);
});
