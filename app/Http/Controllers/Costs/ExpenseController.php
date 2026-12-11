<?php

namespace App\Http\Controllers\Costs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Costs\ExpenseRequest;
use App\Models\Expense;
use App\Models\Project;
use App\Services\Costs\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Lançamento e exclusão de despesas realizadas (RF-111, RN-046). A lista fica na aba Custos da obra. */
class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    public function store(ExpenseRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('view', $project);
        $this->authorize('create', [Expense::class, $project]);
        $this->expenses->create($project, $request->safe()->except('receipt'), $request->user(), $request->file('receipt'));

        return redirect()->route('projects.show', [$project, 'tab' => 'costs'])->with('success', __('costs.expense_saved'));
    }

    public function destroy(Request $request, Project $project, Expense $expense): RedirectResponse
    {
        $this->authorize('update', $expense);
        $this->expenses->delete($expense, $request->user());

        return redirect()->route('projects.show', [$project, 'tab' => 'costs'])->with('success', __('costs.expense_deleted'));
    }
}
