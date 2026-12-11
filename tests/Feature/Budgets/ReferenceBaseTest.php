<?php

use App\Models\Budget;
use App\Models\BudgetComposition;
use App\Models\ReferenceComposition;
use App\Services\Budgets\BudgetInputs;
use App\Services\Reference\ReferenceImporter;
use Illuminate\Support\Facades\Storage;

// Base de referência SEINFRA/SINAPI (CanteiroPulse, etapa 2b): importar o CSV e destrinchar o que falta.

beforeEach(fn () => Storage::fake('local'));

/** CSV mínimo: C3233 (regularização) = 0,5 h de servente + 2 × C9998 (auxiliar); C9998 = 1,5 m³ de areia. */
function referenceCsv(): string
{
    $dir = sys_get_temp_dir().'/ref-'.Str::random(8);
    mkdir($dir);
    file_put_contents("$dir/compositions.csv", "source,version,regime,code,description,unit,cost\n"
        ."SEINFRA,028.1,desonerada,C3233,REGULARIZAÇÃO DO SUB-LEITO,M2,40.4\n"
        ."SEINFRA,028.1,desonerada,C9998,AUXILIAR DE AREIA,M3,15.3\n"
        ."SEINFRA,028,onerada,C3233,REGULARIZAÇÃO (ONERADA),M2,99\n");
    file_put_contents("$dir/items.csv", "source,version,regime,composition,position,kind,category,code,description,unit,coefficient,unit_price\n"
        ."SEINFRA,028.1,desonerada,C3233,1,INSUMO,MAO DE OBRA,I2543,SERVENTE,H,0.5,19.6\n"
        ."SEINFRA,028.1,desonerada,C3233,2,COMPOSICAO,SERVIÇOS,C9998,AUXILIAR DE AREIA,M3,2,15.3\n"
        ."SEINFRA,028.1,desonerada,C9998,1,INSUMO,MATERIAIS,I0100,AREIA,M3,1.5,10.2\n"
        ."SEINFRA,028,onerada,C3233,1,INSUMO,MAO DE OBRA,I2543,SERVENTE,H,9,19.6\n");

    return $dir;
}

test('REF-01 importa o CSV da base; importar de novo substitui a mesma versão sem duplicar', function () {
    $dir = referenceCsv();
    expect(app(ReferenceImporter::class)->import($dir))->toBe(['compositions' => 3, 'items' => 4]);
    app(ReferenceImporter::class)->import($dir);
    expect(ReferenceComposition::count())->toBe(3)
        ->and(ReferenceComposition::where(['code' => 'C3233', 'regime' => 'desonerada'])->sole()->items)->toHaveCount(2);
});

test('REF-02 serviço sem composição no arquivo é destrinchado pela base, abrindo a auxiliar, na versão e regime do orçamento', function () {
    app(ReferenceImporter::class)->import(referenceCsv());
    [$organization, $user, $project] = projectWithBudget();
    $budget = Budget::with('items')->sole();
    // Tira a composição do serviço 2.1 (C3233, 100 m²) como se o arquivo viesse sem ela
    BudgetComposition::where('budget_item_id', $budget->items->firstWhere('number', '2.1')->id)->delete();

    $r = app(BudgetInputs::class)->forBudget($budget->fresh());
    $byCode = collect($r['inputs'])->keyBy('code');
    // Servente: 2 × 2,5 (1.1) + 100 × 0,5 (base, regime desonerado 028.1) = 55 h; areia: 100 × 2 × 1,5 = 300 m³
    expect($r['via_reference'])->toBe(['2.1'])->and($r['without_composition'])->toBeEmpty()
        ->and($byCode['I2543']['quantity'])->toBe('55.0000')
        ->and($byCode['I0100']['quantity'])->toBe('300.0000')->and($byCode['I0100']['type'])->toBe('material')
        ->and($byCode->has('C9998'))->toBeFalse();

    $this->get(route('projects.show', [$project, 'tab' => 'budget', 'view' => 'inputs']))->assertOk()
        ->assertSee(__('budgets.inputs_view.via_reference', ['items' => '2.1']));
});
