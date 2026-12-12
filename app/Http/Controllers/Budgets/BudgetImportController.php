<?php

namespace App\Http\Controllers\Budgets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Budgets\BudgetImportRequest;
use App\Http\Requests\Budgets\BudgetMappingRequest;
use App\Models\Budget;
use App\Models\Project;
use App\Services\Budgets\BudgetImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;

/**
 * Importar o orçamento em Excel para a obra: enviar → (indicar as colunas, se for planilha própria) → conferir → confirmar.
 * Nada vai para o banco antes da confirmação, fora o mapeamento de colunas que o usuário pedir para salvar.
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
            ['token' => $token] = $this->imports->prepare($project, $request->file('budget_file'), $request->file('compositions_file'),
                $request->user(), $request->boolean('labor_contract') ? 'labor_contract' : 'budget');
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

    /** Etapa 9: planilha própria — o usuário indica a aba, a linha do cabeçalho e a coluna de cada campo. */
    public function mapping(BudgetMappingRequest $request, Project $project, string $token): RedirectResponse
    {
        $result = $this->imports->load($project, $token, $request->user());
        if ($result === null || ($result['previews'] ?? []) === []) {
            return redirect()->route('budgets.import.create', $project)->with('error', __('budgets.import.expired'));
        }
        if (! isset($result['previews'][$request->validated('sheet')])) {
            return back()->withErrors(['sheet' => __('budgets.mapping.failed')])->withInput();
        }
        $result = $this->imports->applyMapping($project, $token, $result, $request->mapping(), $request->validated('save_as'), $request->user());

        return redirect()->route('budgets.import.review', [$project, $token])
            ->with($result['budgets'] === [] ? 'error' : 'success', __($result['budgets'] === [] ? 'budgets.mapping.failed' : 'budgets.mapping.applied'));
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
