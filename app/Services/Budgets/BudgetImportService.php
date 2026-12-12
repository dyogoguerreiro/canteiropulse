<?php

namespace App\Services\Budgets;

use App\Models\Budget;
use App\Models\BudgetImportMapping;
use App\Models\BudgetItem;
use App\Models\BudgetScheduleValue;
use App\Models\Project;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Budgets\Import\BudgetWorkbookReader;
use App\Services\Budgets\Import\Cell;
use App\Services\Budgets\Import\EngineerScheduleReader;
use App\Support\Decimal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Importação do orçamento em Excel, em dois passos:
 * 1. prepare(): guarda o arquivo na área privada, lê e devolve a conferência (nada é gravado no banco).
 * 2. confirm(): grava a aba escolhida como nova revisão do orçamento da obra, numa transação.
 * A leitura fica salva em JSON entre os dois passos, para não ler o Excel de novo.
 *
 * Etapa 9: se nenhuma aba for reconhecida, tenta os mapeamentos salvos da empresa; se nenhum servir, guarda as abas
 * (abas.json) para o usuário indicar as colunas (applyMapping). O cronograma do engenheiro vai junto com a revisão.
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
    public function prepare(Project $project, UploadedFile $budgetFile, ?UploadedFile $compositionsFile, User $user, string $kind = 'budget'): array
    {
        $this->prune();
        $token = (string) Str::uuid();
        $dir = $this->dir($project, $token);
        $budgetPath = $budgetFile->storeAs($dir, 'orcamento.'.$budgetFile->getClientOriginalExtension(), self::DISK);
        $compositionsPath = $compositionsFile?->storeAs($dir, 'composicoes.'.$compositionsFile->getClientOriginalExtension(), self::DISK);

        try {
            $sheets = $this->reader->loadSheets(Storage::disk(self::DISK)->path($budgetPath),
                $compositionsPath ? Storage::disk(self::DISK)->path($compositionsPath) : null);
        } finally {
            // O Excel não é mais necessário: só a leitura fica guardada até a confirmação
            Storage::disk(self::DISK)->delete(array_filter([$budgetPath, $compositionsPath]));
        }
        $result = [...$this->reader->readSheets($sheets), 'applied_mapping' => null, 'previews' => []];
        if ($result['budgets'] === []) {
            [$result, $mapped] = $this->trySavedMappings($sheets, $result);
            if (! $mapped) {
                // Guarda as abas e a prévia para o passo "indicar as colunas"
                $result['previews'] = $this->reader->previews($sheets);
                Storage::disk(self::DISK)->put("$dir/abas.json", json_encode($sheets, JSON_UNESCAPED_UNICODE));
            }
        }
        $result['meta'] = [
            'project_id' => $project->id, 'user_id' => $user->id, 'kind' => $kind === 'labor_contract' ? 'labor_contract' : 'budget',
            'file_name' => Str::limit($budgetFile->getClientOriginalName(), 250, ''),
            'compositions_file_name' => $compositionsFile ? Str::limit($compositionsFile->getClientOriginalName(), 250, '') : null,
        ];
        $this->save($project, $token, $result);

        return ['token' => $token, 'result' => $result];
    }

    /**
     * Planilha própria: lê a aba com as colunas indicadas e, se pedido, salva o mapeamento para a empresa.
     *
     * @param  array{sheet: string, header_row: int, columns: array<string, int>}  $mapping
     */
    public function applyMapping(Project $project, string $token, array $result, array $mapping, ?string $saveAs, User $user): array
    {
        $path = $this->dir($project, $token).'/abas.json';
        $sheets = Storage::disk(self::DISK)->exists($path) ? json_decode(Storage::disk(self::DISK)->get($path), true) : null;
        if (! is_array($sheets) || ! isset($sheets[$mapping['sheet']])) {
            return $result;
        }
        $read = $this->reader->readSheets($sheets, $mapping);
        $result = [...$result, ...$read, 'applied_mapping' => null];
        if ($read['budgets'] !== [] && $saveAs !== null && $saveAs !== '') {
            BudgetImportMapping::create([
                'name' => $saveAs, 'columns' => $mapping['columns'], 'created_by' => $user->id,
                'header' => $this->reader->headerTexts($sheets[$mapping['sheet']], $mapping['header_row']),
            ]);
            $result['applied_mapping'] = $saveAs;
        }
        $this->save($project, $token, $result);

        return $result;
    }

    /** @return array{0: array, 1: bool} leitura (com o mapeamento salvo aplicado, se algum serviu) e se serviu */
    private function trySavedMappings(array $sheets, array $result): array
    {
        foreach (BudgetImportMapping::orderBy('name')->get() as $saved) {
            foreach ($sheets as $name => $rows) {
                $row = $this->reader->findSavedHeader($rows, $saved->header);
                if ($row === null) {
                    continue;
                }
                $read = $this->reader->readSheets($sheets, ['sheet' => (string) $name, 'header_row' => $row, 'columns' => $saved->columns]);
                if ($read['budgets'] !== []) {
                    return [[...$result, ...$read, 'applied_mapping' => $saved->name], true];
                }
            }
        }

        return [$result, false];
    }

    /** Recalcula o que a conferência mostra (composições ligadas e cronograma de cada aba) e grava a leitura. */
    private function save(Project $project, string $token, array &$result): void
    {
        $result['links'] = array_map(fn ($b) => $this->linkCount($b, $result['compositions']), $result['budgets']);
        $result['schedule_for'] = array_map(fn ($b) => $this->scheduleFor($b, $result['schedules']), $result['budgets']);
        // A conferência só lê: o cronograma de cada aba confere com o total dela?
        $result['schedule_matches'] = array_map(fn ($b, $i) => $i !== null && Decimal::near($result['schedules'][$i]['total'], $b['declared_total'] ?? '0', EngineerScheduleReader::TOLERANCE),
            $result['budgets'], $result['schedule_for']);
        Storage::disk(self::DISK)->put($this->dir($project, $token).'/leitura.json', json_encode($result, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Cronograma do engenheiro que acompanha a aba do orçamento: o do mesmo regime (CRONO_CD com ORC_CD),
     * senão o de total igual ao do orçamento, senão o único que houver.
     */
    private function scheduleFor(array $budget, array $schedules): ?int
    {
        $regime = BudgetWorkbookReader::regimeByName($budget['sheet']);
        foreach ($schedules as $i => $schedule) {
            if ($regime !== null && BudgetWorkbookReader::regimeByName($schedule['sheet']) === $regime) {
                return $i;
            }
        }
        foreach ($schedules as $i => $schedule) {
            if (Decimal::near($schedule['total'], $budget['declared_total'] ?? '0', EngineerScheduleReader::TOLERANCE)) {
                return $i;
            }
        }

        return count($schedules) === 1 ? 0 : null;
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
        $schedule = isset($result['schedule_for'][$sheetIndex]) ? $result['schedules'][$result['schedule_for'][$sheetIndex]] : null;
        $warnings = [...$data['warnings'], ...$result['warnings'], ...($schedule['warnings'] ?? [])];
        if ($schedule !== null && ! ($result['schedule_matches'][$sheetIndex] ?? false)) {
            $warnings[] = __('budgets.import.schedule_total_mismatch', ['sheet' => $schedule['sheet']]);
        }

        $budget = DB::transaction(function () use ($project, $result, $data, $schedule, $warnings, $user) {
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
                'computed_total' => $data['computed_total'], 'warnings' => $warnings,
                'imported_by' => $user->id, 'source_format' => $data['format'] ?? 'office', 'kind' => $result['meta']['kind'] ?? 'budget',
                'schedule_sheet' => $schedule ? Str::limit($schedule['sheet'], 100, '') : null,
                'schedule_period_days' => $schedule['period_days'] ?? null, 'schedule_total' => $schedule['total'] ?? null,
            ]);

            $ids = [];
            $services = [];
            $stages = [];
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
                } elseif ($row['level'] === BudgetItem::STAGE) {
                    $stages[$row['number'] ?? ''] ??= $item;
                    $stages['#'.Cell::norm($row['description'])] ??= $item;
                }
            }

            $linked = [];
            foreach ([...$result['compositions'], ...($data['compositions'] ?? [])] as $c) {
                // Só a primeira composição com o número do serviço fica ligada a ele (uma ativa por serviço)
                $service = isset($linked[$c['number']]) ? null : ($services[$c['number']] ?? null);
                $linked[$c['number']] = true;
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

            foreach ($schedule['rows'] ?? [] as $position => $row) {
                $stage = $stages[$row['number']] ?? $stages['#'.Cell::norm($row['description'])] ?? null;
                $line = $budget->scheduleRows()->create([
                    'budget_item_id' => $stage?->id, 'position' => $position + 1, 'number' => $this->cut($row['number'], 30),
                    'description' => $row['description'], 'total' => $row['total'],
                ]);
                // Uma inserção por etapa (todos os períodos de uma vez)
                BudgetScheduleValue::insert(array_map(fn ($v) => [...$v, 'organization_id' => $budget->organization_id, 'budget_schedule_row_id' => $line->id], $row['values']));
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
        $numbers = array_flip(array_column([...$compositions, ...($budget['compositions'] ?? [])], 'number'));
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
