{{-- Etapa 9: planilha própria — o usuário indica a aba, a linha do cabeçalho e a coluna de cada campo --}}
@php
    $width = min(App\Services\Budgets\Import\WorkbookLoader::MAX_COLUMNS, max(array_map(fn ($rows) => max(array_map(fn ($r) => count($r['cells']), $rows)), $result['previews'])));
    $letters = array_map(fn ($i) => PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1), range(0, max(0, $width - 1)));
    $sheetNames = array_map('strval', array_keys($result['previews']));
@endphp
<div class="card"><div class="card-body p-4">
    <h2 class="h6 fw-bold mb-1">{{ __('budgets.mapping.title') }}</h2>
    <p class="small text-body-secondary">{{ __('budgets.mapping.help') }}</p>
    <form method="POST" action="{{ route('budgets.import.mapping', [$project, $token]) }}" novalidate>
        @csrf
        <div class="row g-3">
            <div class="col-sm-8 col-lg-5">
                <label for="map_sheet" class="form-label fw-medium">{{ __('budgets.mapping.sheet') }}</label>
                <select id="map_sheet" name="sheet" @class(['form-select', 'is-invalid' => $errors->has('sheet')])>
                    @foreach ($sheetNames as $name)<option value="{{ $name }}" @selected(old('sheet') === $name)>{{ $name }}</option>@endforeach
                </select>
                @error('sheet')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-4 col-lg-2">
                <label for="map_header_row" class="form-label fw-medium">{{ __('budgets.mapping.header_row') }}</label>
                <input type="number" id="map_header_row" name="header_row" min="1" max="{{ App\Services\Budgets\Import\WorkbookLoader::MAX_ROWS }}" value="{{ old('header_row', 1) }}" @class(['form-control', 'is-invalid' => $errors->has('header_row')])>
                @error('header_row')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="row g-3 mt-1">
            @foreach (App\Services\Budgets\Import\BudgetWorkbookReader::FIELDS as $field)
                <div class="col-6 col-md-4 col-xl-3">
                    <label for="map_{{ $field }}" class="form-label small fw-medium">{{ __('budgets.mapping.columns.'.$field) }} @if (in_array($field, ['description', 'total']))<span class="text-danger" aria-hidden="true">*</span>@endif</label>
                    <select id="map_{{ $field }}" name="columns[{{ $field }}]" @class(['form-select form-select-sm', 'is-invalid' => $errors->has('columns.'.$field)])>
                        <option value="">{{ __('budgets.mapping.none') }}</option>
                        @foreach ($letters as $i => $letter)<option value="{{ $i }}" @selected((string) old('columns.'.$field) === (string) $i)>{{ $letter }}</option>@endforeach
                    </select>
                    @error('columns.'.$field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label for="map_save_as" class="form-label fw-medium">{{ __('budgets.mapping.save_as') }}</label>
                <input type="text" id="map_save_as" name="save_as" maxlength="80" value="{{ old('save_as') }}" class="form-control" aria-describedby="map_save_as_help">
                <div id="map_save_as_help" class="form-text">{{ __('budgets.mapping.save_as_help') }}</div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-table me-1" aria-hidden="true"></i>{{ __('budgets.mapping.submit') }}</button>
    </form>

    @foreach ($result['previews'] as $name => $rows)
        <details class="mt-3" @if ($loop->first) open @endif>
            <summary class="small">{{ __('budgets.mapping.preview', ['sheet' => $name]) }}</summary>
            <div class="table-responsive mt-2">
                <table class="table oc-table table-sm small">
                    <thead><tr><th scope="col">{{ __('budgets.mapping.row') }}</th>@foreach ($letters as $letter)<th scope="col">{{ $letter }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($rows as $line)
                            <tr><th scope="row">{{ $line['row'] }}</th>@foreach ($letters as $i => $letter)<td class="text-nowrap">{{ $line['cells'][$i] ?? '' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endforeach
</div></div>
