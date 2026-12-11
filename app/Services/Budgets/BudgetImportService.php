<?php

namespace App\Services\Budgets;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Project;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Budgets\Import\BudgetWorkbookReader;
use App\Services\Budgets\Import\Cell;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Importação do orçamento em Excel, em dois passos:
 * 1. prepare(): guarda o arquivo na área privada, lê e devolve a conferência (nada é gravado no banco).
 * 2. confirm(): grava a aba escolhida como nova revisão do orçamento da obra, numa transação.
 * A leitura fica salva em JSON entre os dois passos, para não ler o Excel de novo.
 */
class BudgetImportService
{
    private const DISK = 'local';

    private const DIR = 'budget-imports';

    public function __construct(
        private readonly BudgetWorkbookReader $reader,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array{token: string, result: array} */
    public function prepare(Project $project, UploadedFile $budgetFile, ?UploadedFile $compositionsFile, User $user): array
    {
        $this->prune();
        $token = (string) Str::uuid();
        $dir = $this->dir($project, $token);
        $budgetPath = $budgetFile->storeAs($dir, 'orcamento.'.$budgetFile->getClientOriginalExtension(), self::DISK);
        $compositionsPath = $compositionsFile?->storeAs($dir, 'composicoes.'.$compositionsFile->getClientOriginalExtension(), self::DISK);

        try {
            $result = $this->reader->read(Storage::disk(self::DISK)->path($budgetPath),
                $compositionsPath ? Storage::disk(self::DISK)->path($compositionsPath) : null);
        } finally {
            // O Excel não é mais necessário: só a leitura fica guardada até a confirmação
            Storage::disk(self::DISK)->delete(array_filter([$budgetPath, $compositionsPath]));
        }
        $result['meta'] = [
            'project_id' => $project->id, 'user_id' => $user->id,
            'file_name' => Str::limit($budgetFile->getClientOriginalName(), 250, ''),
            'compositions_file_name' => $compositionsFile ? Str::limit($compositionsFile->getClientOriginalName(), 250, '') : null,
        ];
        $result['links'] = array_map(fn ($b) => $this->linkCount($b, $result['compositions']), $result['budgets']);
        Storage::disk(self::DISK)->put("$dir/leitura.json", json_encode($result, JSON_UNESCAPED_UNICODE));

        return ['token' => $token, 'result' => $result];
    }

    /** Leitura guardada pelo prepare(), só para a mesma obra e o mesmo usuário. */
    public function load(Project $project, string $token, User $user): ?array
    {
        if (! Str::isUuid($token)) {
            return null;
        }
        $path = $this->dir($project, $token).'/leitura.json';
        if (! Storage::disk(self::DISK)->exists($path)) {
            return null;
        }
        $result = json_decode(Storage::disk(self::DISK)->get($path), true);

        return ($result['meta']['project_id'] ?? null) === $project->id && ($result['meta']['user_id'] ?? null) === $user->id ? $result : null;
    }

    public function confirm(Project $project, array $result, int $sheetIndex, string $token, User $user): Budget
    {
        $data = $result['budgets'][$sheetIndex];

        $budget = DB::transaction(function () use ($project, $result, $data, $user) {
            // Trava a obra para duas importações simultâneas não pegarem o mesmo número de revisão
            Project::whereKey($project->id)->lockForUpdate()->first();
            $revision = (int) $project->budgets()->max('revision') + 1;
            $project->budgets()->where('status', 'active')->update(['status' => 'superseded']);

            $budget = $project->budgets()->create([
                'revision' => $revision, 'status' => 'active',
                'file_name' => $result['meta']['file_name'], 'compositions_file_name' => $result['meta']['compositions_file_name'],
                'sheet' => Str::limit($data['sheet'], 100, ''), 'work' => $this->cut($data['work'], 255),
                'location' => $this->cut($data['location'], 255), 'municipality' => $this->cut($data['municipality'], 120),
                'regime' => $data['regime'], 'bdi_percent' => $data['bdi_percent'], 'price_tables' => $data['tables'],
                'budget_date' => $data['budget_date'], 'declared_total' => $data['declared_total'],
                'computed_total' => $data['computed_total'], 'warnings' => [...$data['warnings'], ...$result['warnings']],
                'imported_by' => $user->id,
            ]);

            $ids = [];
            $services = [];
            foreach ($data['items'] as $index => $row) {
                $item = $budget->items()->create([
                    'parent_id' => $row['parent'] !== null ? ($ids[$row['parent']] ?? null) : null,
                    'position' => $index + 1, 'level' => $row['level'], 'number' => $row['number'],
                    'source' => $this->cut($row['source'], 40), 'code' => $this->cut($row['code'], 40),
                    'description' => $row['description'], 'unit' => $this->cut($row['unit'], 20),
                    'quantity' => $row['quantity'], 'unit_cost' => $row['unit_cost'], 'unit_price' => $row['unit_price'],
                    'total' => $row['total'], 'excel_row' => $row['excel_row'],
                ]);
                $ids[$index] = $item->id;
                if ($row['level'] === BudgetItem::SERVICE && $row['number'] !== null) {
                    $services[$row['number']] = $item;
                }
            }

            foreach ($result['compositions'] as $c) {
                $service = $services[$c['number']] ?? null;
                $composition = $budget->compositions()->create([
                    'budget_item_id' => $service?->id, 'number' => $this->cut($c['number'], 30), 'code' => $this->cut($c['code'], 40),
                    'description' => $c['description'], 'unit' => $this->cut($c['unit'], 20), 'source' => $this->cut($c['source'], 40),
                    'unit_cost' => $c['unit_cost'], 'sheet' => Str::limit($c['sheet'], 120, ''), 'excel_row' => $c['excel_row'],
                ]);
                foreach ($c['items'] as $position => $input) {
                    $composition->inputs()->create([
                        'position' => $position + 1, 'category' => $this->cut($input['category'], 60),
                        'source' => $this->cut($input['source'], 40), 'code' => $this->cut($input['code'], 40) ?? '-',
                        'description' => $input['description'], 'unit' => $this->cut($input['unit'], 20),
                        'coefficient' => $input['coefficient'], 'unit_price' => $input['unit_price'], 'total' => $input['total'],
                    ]);
                }
            }

            $this->audit->log('budget.imported', $budget, new: $budget->only(['revision', 'file_name', 'sheet', 'declared_total']), userId: $user->id);

            return $budget;
        });

        Storage::disk(self::DISK)->deleteDirectory($this->dir($project, $token));

        return $budget;
    }

    /** Quantos serviços da aba têm composição com o mesmo número de item. */
    private function linkCount(array $budget, array $compositions): array
    {
        $numbers = array_flip(array_column($compositions, 'number'));
        $services = array_filter($budget['items'], fn ($i) => $i['level'] === BudgetItem::SERVICE);
        $linked = array_filter($services, fn ($s) => $s['number'] !== null && isset($numbers[$s['number']]));

        return ['services' => count($services), 'with_composition' => count($linked)];
    }

    private function dir(Project $project, string $token): string
    {
        return self::DIR.'/'.$project->organization_id.'/'.$token;
    }

    /** Conferências abandonadas há mais de um dia são apagadas. */
    private function prune(): void
    {
        $disk = Storage::disk(self::DISK);
        foreach ($disk->directories(self::DIR) as $org) {
            foreach ($disk->directories($org) as $dir) {
                $files = $disk->files($dir);
                if ($files === [] || $disk->lastModified($files[0]) < now()->subDay()->getTimestamp()) {
                    $disk->deleteDirectory($dir);
                }
            }
        }
    }

    private function cut(?string $value, int $length): ?string
    {
        return $value === null ? null : (Cell::text(mb_substr($value, 0, $length)) ?? null);
    }
}
