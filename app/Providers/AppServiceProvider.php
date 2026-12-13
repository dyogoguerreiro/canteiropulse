<?php

namespace App\Providers;

use App\Listeners\AuthEventSubscriber;
use App\Models;
use App\Services\Organizations\CurrentOrganization;
use App\Support\RowLevelSecurity;
use App\View\Composers\AppLayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Uma instância por requisição (não vaza a empresa entre requisições)
        $this->app->scoped(CurrentOrganization::class);
    }

    public function boot(): void
    {
        // RLS em toda tabela nova ao fim de cada migrate (API REST do Supabase não lê nada)
        Event::listen(MigrationsEnded::class, fn () => RowLevelSecurity::enableAll());

        // Senha forte (OWASP A07). "uncompromised" consulta a base Have I Been Pwned enviando só
        // os 5 primeiros caracteres do hash; fica desligado nos testes para não depender da internet.
        Password::defaults(function () {
            $rule = Password::min(10)->letters()->mixedCase()->numbers();

            return $this->app->runningUnitTests() ? $rule : $rule->uncompromised();
        });

        // Limite de tentativas em cadastro, recuperação de senha e reenvio de e-mail (OWASP A07)
        RateLimiter::for('auth-forms', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        // Em desenvolvimento, avisa sobre consultas N+1 e atributos inexistentes (RNF-002)
        Model::shouldBeStrict(! $this->app->isProduction());

        // Impede "migrate:fresh" e similares no banco de produção
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Nomes curtos e fixos nas tabelas polimórficas (anexos, auditoria): não expõem a classe
        // e impedem que um tipo qualquer seja aceito
        Relation::enforceMorphMap([
            'user' => Models\User::class,
            'organization' => Models\Organization::class,
            'project' => Models\Project::class,
            'activity' => Models\Activity::class,
            'activity_update' => Models\ActivityUpdate::class,
            'issue' => Models\Issue::class,
            'attachment' => Models\Attachment::class,
            // Fase 4: catálogo, fornecedores, cotações e despesas
            'material' => Models\Material::class,
            'service' => Models\Service::class,
            'supplier' => Models\Supplier::class,
            'quotation' => Models\Quotation::class,
            'supplier_proposal' => Models\SupplierProposal::class,
            'expense' => Models\Expense::class,
            // CanteiroPulse: orçamento importado
            'budget' => Models\Budget::class,
            'schedule_baseline' => Models\ScheduleBaseline::class,
            'measurement' => Models\Measurement::class,
            'daily_log' => Models\DailyLog::class,
        ]);
        Paginator::useBootstrapFive();

        Event::subscribe(AuthEventSubscriber::class);

        View::composer('components.layouts.app', AppLayoutComposer::class);
    }
}
