<x-layouts.app :title="__('app.nav.reports')">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('reports.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ __('app.nav.reports') }}</h1>
            <div class="oc-page-header__meta">{{ __('reports.intro') }}</div>
        </div>
        {{-- CA-044: exporta exatamente o que está na tela, com os mesmos filtros --}}
        <a href="{{ route('reports.pdf', array_filter(['type' => $type, ...$filters])) }}" class="btn btn-primary">
            <i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i>{{ __('reports.export_pdf') }}
        </a>
    </div>

    {{-- Tipo de relatório: um por requisito (RF-127 a RF-132) --}}
    <nav aria-label="{{ __('reports.types_label') }}" class="mb-3">
        <ul class="nav nav-pills oc-tabs">
            @foreach ($types as $t)
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => $t === $type]) href="{{ route('reports.index', array_filter(['type' => $t, ...$filters])) }}" @if ($t === $type) aria-current="page" @endif>
                        {{ __('reports.types.'.$t) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- CA-043 / RF-133: filtros por obra e período --}}
    <x-filters :action="route('reports.index')">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="col-12 col-md-4">
            <label for="project_id" class="form-label small">{{ Str::ucfirst(__('reports.fields.project_id')) }}</label>
            <select id="project_id" name="project_id" class="form-select @error('project_id') is-invalid @enderror">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected($filters['project_id'] === $p->id)>{{ $p->code }} – {{ $p->name }}</option>@endforeach
            </select>
            @error('project_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-2">
            <label for="from" class="form-label small">{{ Str::ucfirst(__('reports.fields.from')) }}</label>
            <input type="date" id="from" name="from" value="{{ $filters['from'] }}" class="form-control @error('from') is-invalid @enderror">
            @error('from')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-2">
            <label for="to" class="form-label small">{{ Str::ucfirst(__('reports.fields.to')) }}</label>
            <input type="date" id="to" name="to" value="{{ $filters['to'] }}" class="form-control @error('to') is-invalid @enderror">
            @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </x-filters>

    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-1">{{ __('reports.types.'.$type) }}</h2>
                    <div class="small text-body-secondary">{{ __('reports.period_by.'.$type) }}</div>
                </div>
                <dl class="d-flex flex-wrap gap-4 mb-0 small">
                    @foreach ($report['summary'] as [$label, $value])
                        <div><dt class="text-body-secondary fw-normal">{{ $label }}</dt><dd class="fw-bold mb-0">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </div>

            @php($nowrap = ['code', 'project', 'date', 'start', 'end', 'due', 'created'])
            @if ($report['rows'] === [])
                <x-empty-state icon="bi-file-earmark-bar-graph" :title="__('reports.empty_title')" :text="__('reports.empty_text')" />
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                @foreach ($report['columns'] as $col)
                                    <th scope="col" @class(['text-end' => $col['numeric']])>{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['rows'] as $row)
                                <tr>
                                    @foreach ($report['columns'] as $col)
                                        <td @class(['text-end' => $col['numeric'], 'text-nowrap' => $col['numeric'] || in_array($col['key'], $nowrap, true)])>{{ $row[$col['key']] }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($report['truncated'])
                    <p class="small text-body-secondary mt-3 mb-0">{{ __('reports.truncated', ['limit' => App\Services\Reports\ReportService::LIMIT]) }}</p>
                @endif
            @endif
        </div>
    </div>
</x-layouts.app>
