<?php

namespace App\Http\Controllers\Budgets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Budgets\BudgetImportRequest;
use App\Models\Budget;
use App\Models\Project;
use App\Services\Budgets\BudgetImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;

/**
 * Importar o orçamento em Excel para a obra: enviar → conferir → confirmar.
 * Nada vai para o banco antes da confirmação.
 */
class BudgetImportController extends Controller
{
    public function __construct(private readonly BudgetImportService $imports) {}

    public function create(Project $project): View
    {
        $this->authorize('import', [Budget::class, $project]);

        return view('budgets.import', ['project' => $project, 'result' => null, 'token' => null]);
    }

    public function upload(BudgetImportRequest $request, Project $project): RedirectResponse
    {
        try {
            ['token' => $token] = $this->imports->prepare($project, $request->file('budget_file'), $request->file('compositions_file'), $request->user());
        } catch (SpreadsheetException|\ValueError $e) {
            report($e);

            return back()->withErrors(['budget_file' => __('budgets.import.unreadable')]);
        }

        return redirect()->route('budgets.import.review', [$project, $token]);
    }

    public function review(Request $request, Project $project, string $token): View|RedirectResponse
    {
        $this->authorize('import', [Budget::class, $project]);
        $result = $this->imports->load($project, $token, $request->user());
        if ($result === null) {
            return redirect()->route('budgets.import.create', $project)->with('error', __('budgets.import.expired'));
        }

        return view('budgets.import', ['project' => $project, 'result' => $result, 'token' => $token]);
    }

    public function confirm(Request $request, Project $project, string $token): RedirectResponse
    {
        $this->authorize('import', [Budget::class, $project]);
        $result = $this->imports->load($project, $token, $request->user());
        if ($result === null || $result['budgets'] === []) {
            return redirect()->route('budgets.import.create', $project)->with('error', __('budgets.import.expired'));
        }
        $data = $request->validate(['sheet' => ['required', 'integer', Rule::in(array_keys($result['budgets']))]]);

        $budget = $this->imports->confirm($project, $result, (int) $data['sheet'], $token, $request->user());

        return redirect()->route('projects.show', [$project, 'tab' => 'budget'])
            ->with('success', __('budgets.import.done', ['revision' => $budget->revision]));
    }
}
