<?php

namespace App\Http\Controllers\Budgets;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\Project;
use App\Models\Quotation;
use App\Services\Budgets\BudgetInputs;
use App\Services\Quotations\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Etapa 3: gera uma cotação com os insumos marcados na lista do orçamento da obra. */
class BudgetInputQuotationController extends Controller
{
    public function __invoke(Request $request, Project $project, BudgetInputs $inputs, QuotationService $quotations): RedirectResponse
    {
        $this->authorize('create', [Quotation::class, $project]);
        $this->authorize('view', $project);
        $budget = $project->activeBudget()->firstOrFail();
        $this->authorize('view', $budget);

        $rows = collect($inputs->forBudget($budget)['inputs'])->keyBy('key');
        $data = $request->validate([
            'keys' => ['required', 'array', 'min:1', 'max:300'],
            'keys.*' => ['string', Rule::in($rows->keys()->all())],
            'description' => ['required', 'string', 'max:2000'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $quotation = $quotations->createFromInputs($project, $rows->only($data['keys'])->values()->all(), [
            'description' => $data['description'],
            'quotation_date' => today()->toDateString(),
            'deadline' => $data['deadline'] ?? null,
        ], $request->user());

        return redirect()->route('quotations.show', $quotation)->with('success', __('budgets.tracking.quotation_created', ['code' => $quotation->code]));
    }
}
