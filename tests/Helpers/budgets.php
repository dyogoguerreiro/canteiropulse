<?php

// Ajudantes dos testes do orçamento importado (CanteiroPulse).

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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


/** Obra com o orçamento sintético importado; devolve [organização, usuário, obra, chaves por código]. */
function projectWithBudget(App\Enums\OrganizationRole $role = App\Enums\OrganizationRole::Manager): array
{
    [$organization, $user] = organizationWithUser($role);
    $project = projectFor($organization);
    test()->post(route('budgets.import.confirm', [$project, uploadBudget(test(), $user, $project)]), ['sheet' => 0]);
    actingIn($organization, $user);
    $keys = collect(app(App\Services\Budgets\BudgetInputs::class)->forBudget(App\Models\Budget::sole())['inputs'])->pluck('key', 'code');

    return [$organization, $user, $project, $keys];
}


/** Obra com A (R$ 3.100, janeiro inteiro) e B (R$ 2.000, 22/01 a 10/02): R$ 100 por dia em cada uma. */
function projectWithTwoActivities(): array
{
    [$organization, $user] = organizationWithUser(App\Enums\OrganizationRole::Manager);
    $project = projectFor($organization, ['start_date' => '2027-01-01', 'expected_end_date' => '2027-12-31']);
    actingIn($organization, $user);
    $service = app(App\Services\Activities\ActivityService::class);
    $a = $service->create($project, ['name' => 'A', 'start_date' => '2027-01-01', 'due_date' => '2027-01-31', 'planned_value' => '3100.00', 'status' => 'not_started', 'progress' => '0'], $user);
    $b = $service->create($project, ['name' => 'B', 'start_date' => '2027-01-22', 'due_date' => '2027-02-10', 'planned_value' => '2000.00', 'status' => 'not_started', 'progress' => '0'], $user);

    return [$organization, $user, $project, $a, $b];
}

