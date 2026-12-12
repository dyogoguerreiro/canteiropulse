<?php

namespace App\Http\Controllers\Budgets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Budgets\CompositionLinesRequest;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Project;
use App\Models\ReferenceComposition;
use App\Services\Budgets\CompositionService;
use App\Services\Reference\ReferenceBase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Composições dos serviços (etapa 9): ver a origem de cada uma, buscar na base pelo código ou pela descrição,
 * montar à mão, ajustar ou voltar à do arquivo. Ver: budgets.view; mudar: quem importa o orçamento.
 */
class CompositionController extends Controller
{
    public function __construct(
        private readonly CompositionService $compositions,
        private readonly ReferenceBase $reference,
    ) {}

    public function index(Project $project): View
    {
        $this->authorize('viewAny', [Budget::class, $project]);
        $budget = $project->activeBudget()->firstOrFail();

        return view('budgets.compositions', [
            'project' => $project, 'budget' => $budget, 'statuses' => $this->compositions->statuses($budget),
            'canEdit' => request()->user()->can('import', [Budget::class, $project]),
        ]);
    }

    public function edit(Request $request, Project $project, BudgetItem $budgetItem): View
    {
        $this->authorize('viewAny', [Budget::class, $project]);
        $service = $this->compositions->serviceOf($project, $budgetItem);
        $service->load('composition.inputs', 'composition.basedOn');
        $request->validate(['q' => ['nullable', 'string', 'max:200']]);
        $search = mb_substr(trim($request->string('q', $service->description)->toString()), 0, 200);
        $byCode = $this->reference->find($service->source, $service->code, $service->budget);

        return view('budgets.composition', [
            'project' => $project, 'service' => $service, 'search' => $search, 'baseEmpty' => ! $this->reference->available(),
            'byCode' => $byCode?->items->isNotEmpty() ? $byCode : null,
            'candidates' => $this->reference->search($search, $service->budget, $service->unit),
            'hasFileComposition' => $service->budget->compositions()->where('budget_item_id', $service->id)->where('origin', 'file')->exists(),
            'canEdit' => $request->user()->can('import', [Budget::class, $project]),
        ]);
    }

    public function useReference(Request $request, Project $project, BudgetItem $budgetItem): RedirectResponse
    {
        $this->authorize('import', [Budget::class, $project]);
        $service = $this->compositions->serviceOf($project, $budgetItem);
        $data = $request->validate(['reference_composition_id' => ['required', 'integer', Rule::exists('reference_compositions', 'id')]]);
        $this->compositions->useReference($service, ReferenceComposition::findOrFail($data['reference_composition_id']), $request->user());

        return redirect()->route('budgets.compositions.edit', [$project, $service])->with('success', __('budgets.compositions.reference_used'));
    }

    public function saveLines(CompositionLinesRequest $request, Project $project, BudgetItem $budgetItem): RedirectResponse
    {
        $service = $this->compositions->serviceOf($project, $budgetItem);
        $this->compositions->saveLines($service, $request->lines(), $request->user());

        return redirect()->route('budgets.compositions.edit', [$project, $service])->with('success', __('budgets.compositions.saved'));
    }

    public function restore(Request $request, Project $project, BudgetItem $budgetItem): RedirectResponse
    {
        $this->authorize('import', [Budget::class, $project]);
        $service = $this->compositions->serviceOf($project, $budgetItem);
        $this->compositions->restore($service, $request->user());

        return redirect()->route('budgets.compositions.edit', [$project, $service])->with('success', __('budgets.compositions.restored'));
    }
}
