# CanteiroPulse — guia para o Claude Code

SaaS web multiempresa de **planejamento e controle de obras** (cronograma, Gantt, curva S, medições, diário de obra, cotações).
Nasceu como cópia do ObraControl (TCC) em 11/12/2026; a pasta do ObraControl foi apagada em 12/12/2026. Pastas mantidas: `C:\dev\canteiropulse` (código), `C:\ObraControl\ObraControl\{CanteiroPulse,OrçaCore,StudioEng}` (documentos; o atualizador SINAPI/calccode fica em `OrçaCore\ATUALIZADOR SINAPI`). Explicar decisões de forma didática, em pt-BR, com caminhos completos.

## Decisões do produto (usuário, 11/12/2026)
- **Não MONTA orçamento: IMPORTA o orçamento pronto em Excel** (SEINFRA, SINAPI, próprio) e o destrincha: EAP (grupos = etapas, itens = serviços) → composições (do Excel ou da base SEINFRA/SINAPI) → insumos (qtd serviço × coeficiente) → lista consolidada para COTAR → cronograma. Montar orçamento é do **OrçaCore**.
- Orçamento importado é só leitura; mudança = reimportar como revisão.
- O módulo de MONTAR orçamento herdado do ObraControl foi retirado (etapa 0b); as tabelas do orçamento importado serão novas.
- Fluxo completo: `docs/ESTUDO_CanteiroPulse_v1.md`, seção 4.1.
- Linha de balanço: fica para depois do núcleo de planejamento.
- **Nada publicado na web** até o usuário criar a conta e o e-mail novos do programa. Custo zero (sem API, IA ou hospedagem paga).
- Estudo de referência (SeObra e concorrentes) e ordem das etapas: `docs/ESTUDO_CanteiroPulse_v1.md`.

## Decisões do produto (usuário, 12/12/2026 — etapas 9 em diante)
- **O planejamento é da obra como um todo:** etapa → serviço. **Não** separar por ambiente/local (bloco, pavimento, cômodo).
- Empreitada sem horas: horas estimadas pela produtividade da composição SEINFRA/SINAPI equivalente (o engenheiro pode trocar).
- Produção do diário: o mestre lança e o engenheiro aprova; só o aprovado entra no avanço e na produtividade.
- Calendário (corrigido pelo usuário em 12/12/2026): cronograma em **dias corridos e meses** (prazo de 12 meses a partir de dezembro termina em dezembro do ano seguinte). A produção é medida mês a mês contra a meta do cronograma; a produtividade real usa só os **dias efetivamente trabalhados** (diário), porque feriados, chuva e paradas não contam.
- O cronograma físico-financeiro que vem no Excel do orçamento (aba CRONOGRAMA/CRONO_*, etapa × períodos de 30 dias) é o **cronograma do engenheiro responsável**, a referência do previsto × realizado.

## Decisões do produto (usuário, 12/12/2026 — Fase 1 do ecossistema, prompt em docs/PROMPT_Fase1_ecossistema.md)
- Contas do programa: **GitHub e Supabase já criadas** (o usuário faz o login; Claude não cria contas). Publicação liberada ao fim da Fase 1.
- Hospedagem: **Render (plano gratuito, Docker) + Supabase gratuito** (PostgreSQL e arquivos). Sem cartão, sem plano pago.
- Região: **Supabase em São Paulo** (decisão do usuário, ciente da latência); Render em Virginia (EUA leste, sem região no Brasil). Compensar com poucas consultas por página (eager loading, cache) e medir o tempo das páginas após o deploy; se ficar lento, a alternativa é o Oracle Cloud sempre grátis em São Paulo (pede cartão só para verificar).
- IA: **vínculo com o Claude pela assinatura do próprio usuário**, sem API paga: o CanteiroPulse expõe um **servidor MCP remoto com OAuth** (ferramentas só de leitura e sugestão, respeitando as permissões do usuário). Cada usuário conecta como conector personalizado no claude.ai / Claude Desktop / Claude Code. A assinatura não pode ser usada como API dentro do servidor. A IA nunca aprova, altera orçamento/cronograma nem mexe em dinheiro sem ação humana.
- Continua valendo: planejamento da obra como um todo (sem localização/frentes por ambiente).

## Fontes da verdade
1. `docs/ESTUDO_CanteiroPulse_v1.md` (seções 5 e 8: módulos e etapas).
2. `docs/ERS-001.md` (cópia local, herdada do ObraControl) para os módulos herdados (RF/RN/CA continuam valendo para eles).

## Stack
- PHP 8.3+, Laravel 13 (monolito modular MVC), PostgreSQL 16+ (local: 18).
- Blade + Bootstrap 5.3 (Sass) + Bootstrap Icons + JS puro + Chart.js, build com Vite. **Sem Tailwind, sem Alpine, sem SPA e sem CDN** (por causa do CSP com nonce).
- spatie/laravel-permission (modo teams, 1 time = 1 organização), barryvdh/laravel-dompdf, Pest, Playwright para capturas e testes de responsividade.

## Regras de arquitetura
- Pastas por módulo em cada camada: Controllers/, Requests/, Models/, Policies/, Services/, Enums/, Observers/, views/<modulo>/.
- Fluxo: Rota → Middleware (auth + SetCurrentOrganization + SetLocale) → Form Request → Policy → Controller fino → Service → Model → View.
- Multiempresa: `organization_id` em toda tabela da empresa, trait `BelongsToOrganization` (Global Scope), Policies, scoped route binding, **FK compostas (organization_id, id)**.
- Dinheiro `numeric(14,2)`, quantidade `numeric(14,4)`, cálculos com **bcmath** (nunca float).
- Previsto (budget_items) × cotado (proposal_items da proposta selecionada) × realizado (expenses): tabelas separadas (RN-046).
- Anexos em `storage/app/private`: JPG/PNG/WEBP/PDF até 10 MB, nome UUID, MIME real conferido, EXIF removido, entregues por rota com Policy.
- Soft delete ou desativação nos cadastros com histórico; `audit_logs` sem senhas e com CPF/CNPJ mascarado.
- Migrations seguem o **Apêndice E** do TCC. Toda mudança de campo vai para a seção "Mudanças no dicionário de dados", abaixo.
- Dados de exemplo só via seeders, nunca fixos nas telas.
- Comentários em pt-BR, curtos, citando o requisito (`// RN-032`). `$fillable` explícito. `{!! !!}` proibido, salvo exceção justificada.

## Interface
- Tema escuro padrão (fundo #0B1220, cartões #111A2E, bordas #1E2A44, destaque azul #4F7CFF, laranja #F59E0B com moderação, verde = em dia, vermelho = atrasado). Raio de 12 a 16 px. Fonte Inter local. Tema claro opcional via `data-bs-theme`.
- Menu (ordem da ERS 10.2): Dashboard, Obras, Atividades e serviços, Pendências, Materiais e serviços, Fornecedores, Cotações, Orçamentos, Relatórios, Usuários e equipe, Configurações.
- Cabeçalho: recolher menu, título da área, seletor da obra ativa, sino com contador, avatar, seletor de empresa e de idioma.
- Página da obra com abas em pílula: Visão geral, Atividades, Pendências, Materiais, Cotações, Orçamento, Relatórios. Cartões KPI com sparkline Chart.js de dados reais.
- Responsivo: menu offcanvas no celular, cartões em 1 coluna, tabelas com rolagem horizontal.
- **Antes de construir todas as telas: layout base + Dashboard, capturas e aprovação do usuário.**

## Idiomas (RF-145)
pt_BR (padrão), en, es. Arquivos `lang/<locale>/<modulo>.php` + `lang/*.json`. Nenhum texto fixo nas views. Prioridade: `users.locale` > `organizations.settings.locale` > padrão. Middleware `SetLocale`. Datas e números seguem o idioma; a moeda é configuração da empresa (padrão BRL). Teste que confere se todas as chaves existem em en e es.

## Forma de trabalhar
- Etapas 0 a 7 do estudo (seção 8). **Ao fim de cada fase: parar, mostrar resumo e esperar o usuário escrever "continuar".**
- Em cada fase: `php artisan test` + `npm run build` verdes; `/security-review`, `/code-review`, `/simplify`; `composer audit` e `npm audit`; commits pequenos em pt-BR (`feat(cotacoes): ...`).
- Nomes dos testes com os códigos da ERS e das etapas (CA-007, SEG-01...). **Nunca inventar resultado de teste.** Saídas reais em `docs/resultados/`, capturas em `docs/capturas/`.
- Nada de pagamentos, assinaturas, IA ou integrações antes do MVP (deixar a arquitetura pronta para planos).

## Skills → quando usar neste projeto
| Skill | Uso |
| --- | --- |
| `security-review` | Fim de toda fase; depois de mexer em auth, permissões, uploads e consultas |
| `code-review` | Fim de toda fase (cálculos de cotação/BDI, isolamento entre empresas) |
| `simplify` | Depois do code-review |
| `diagnosing-bugs` | Teste falhando sem causa óbvia ou lentidão |
| `theme-factory` | Fase 2: tokens do tema escuro e do claro |
| `dataviz` | Antes de qualquer gráfico, sparkline ou KPI |
| `lighthouse-95` | Fase 5: login, dashboard, página da obra com nota 95+ |
| `run` | Subir o sistema e conferir cada mudança no navegador |
| `xlsx` / `pdf` | Exportar quadros de teste e conferir PDFs dos relatórios |
| `criar-software`, `criar-sites`, `ciberseguranca`, `trabalhar-dados` | Apoio geral (automáticas) |
| `economia-tokens` | Sempre |
Todas as skills citadas no prompt estão disponíveis (conferido em 09/12/2026).

## Ambiente (Windows 11 Pro)
- Instalados: Node 26.13.1 / npm 11.20.0, Git 2.56.1, Python 3.14.8 (com python-docx), PostgreSQL 18 (serviço `postgresql-x64-18` rodando, bin fora do PATH: `C:\Program Files\PostgreSQL\18\bin`).
- PHP 8.4.28 NTS (zip oficial de windows.php.net) em `C:\dev\tools\php`, `php.ini` com pdo_pgsql, pgsql, intl, bcmath, gd, zip, fileinfo, mbstring, openssl, exif, sodium e curl. Composer 2.11.4 em `C:\dev\tools\composer`. Os dois e o bin do PostgreSQL estão no PATH do usuário (nos shells desta sessão, prefixar `$env:Path`).
- Laravel 13.46, Pest 4.7, spatie/laravel-permission 8.6, barryvdh/laravel-dompdf 3.1.
- Banco: usuário `canteiropulse` (não é superusuário), bancos `canteiropulse` (dev) e `canteiropulse_test` (testes, `phpunit.xml`). Senha só no `.env`; script de criação em `database/sql/criar_banco.sql` (fora do Git). Admin: `psql -U postgres -h localhost -w` (pgpass do usuário). Testes sem `--parallel` (o usuário do banco não cria bancos).

## Andamento
| Etapa | Situação |
| --- | --- |
| 0 — Cópia e nome novo | Concluída em 11/12/2026: pasta, nome, banco, Git novos; 227 testes verdes |
| 0b — Retirar orçamento | Concluída em 11/12/2026: sem módulo de orçamento; aba da obra "Custos" (cotado × realizado + despesas); permissão `expenses.*`; relatório de despesas no lugar do de orçamentos; papel `estimator` exibido como "Comprador". 215 testes, 769 asserções; navegadores sem problemas |
| 1 — Importar orçamento do Excel + EAP | Concluída em 11/12/2026: leitor `app/Services/Budgets/Import/` (porte do calccode), enviar → conferir → confirmar, revisões, aba "Orçamento" da obra com EAP e composições. Os 5 orçamentos-modelo reais conferem com o TOTAL GERAL (teste IMP-06, pula se a pasta de exemplos não existir). 226 testes, 829 asserções |
| 2 — Destrinchar composições + lista de insumos | Concluída em 11/12/2026. 2a: `BudgetInputs` (qtd serviço × coeficiente, iguais somados, composição que não fecha entra inteira, % fora). 2b: base SEINFRA/SINAPI em `reference_compositions` (CSV de `scripts/exportar_base_referencia.py` → `php artisan canteiropulse:reference-import`; SINAPI só CE); destrincha serviço sem composição no arquivo e abre composições auxiliares (até 5 níveis), na versão/regime do orçamento ou a mais recente. Asfalto: R$ 1.598.183,00 × R$ 1.598.133,36; intertravado DES: 13 de 16 serviços pela base |
| 3 — Cotar por insumo (previsto × cotado × realizado) | Concluída em 11/12/2026: marcar insumos → gerar cotação (itens criados no catálogo, `quotation_items.budget_input_key`); `InputTracking` mostra cotado aprovado e diferença sobre a referência; despesa pode apontar o insumo (`expenses.budget_input_key`) |
| 4 — Cronograma, dependências, Gantt (duração pelas horas de MO) | Concluída em 11/12/2026: `ScheduleBuilder` (serviço → atividade com valor e duração = horas MO ÷ equipe × h/dia; sequência por etapa), `activity_dependencies` (término→início + folga, sem ciclo), recálculo de datas, aba "Cronograma" com Gantt em SVG |
| 5 — Linha de base, físico-financeiro, curva S | Concluída em 11/12/2026: `schedule_baselines`, `PhysicalFinancial` (valor espalhado por dia, séries base/previsto/executado/medido), curva S em SVG e tabela mês a mês |
| 6 — Medições e boletim PDF | Concluída em 11/12/2026: `measurements`/`measurement_items` (% acumulado, 1 rascunho por obra, período sem sobreposição), aprovar leva o avanço às atividades, boletim PDF. Permissão `measurements.*` |
| 7 — Diário de obra PWA offline | Concluída em 11/12/2026: `daily_logs` (1 por obra/dia, `client_uuid`), fotos, PDF, `public/manifest.webmanifest` + `public/sw.js`; sem internet a fila fica no localStorage e é enviada ao voltar. Permissão `daily_logs.*` |
| 8 — Site, cadastro (local), relatório do cliente, alertas | Concluída em 11/12/2026: página de apresentação em `/` (visitante), relatório ao cliente em PDF, `canteiropulse:site-alerts` (07:05). Nada publicado na web. 248 testes |
| 9 — Importador flexível + cronograma do engenheiro | Concluída em 12/12/2026: formatos office, analítico (insumos abaixo do serviço) e planilha própria (colunas indicadas, mapeamento salvo por empresa); empreitada (`budgets.kind`); cronograma físico-financeiro do Excel (`budget_schedule_*`, visão "Cronograma do engenheiro"); composições com origem (arquivo, base pelo código/descrição via pg_trgm, manual, ajustada) e tela Composições. Planilhas de teste em `tests/Fixtures/orcamentos` (`scripts/gerar_planilhas_teste.py`) |


## Decisões técnicas da Fase 2 (não óbvias)
- Autenticação escrita à mão (controllers em `app/Http/Controllers/Auth`), sem Breeze, que usa Tailwind, e sem Fortify, para o código ficar legível na banca.
- `withEvents(discover: false)`: listeners registrados à mão no AppServiceProvider (a descoberta automática registraria o `AuthEventSubscriber` em dobro).
- O layout é um componente anônimo (`<x-layouts.app>`) e recebe os dados pelo `AppLayoutComposer`.
- CSP com nonce: **sem `style=""` nem `onclick` no HTML**. Larguras dinâmicas usam `data-width` (definido via JS em `resources/js/app.js`).
- `Model::shouldBeStrict()` fora da produção: nos testes, use modelos recarregados do banco (`->fresh()`, como faz o helper `organizationWithUser()` em `tests/Pest.php`).
- Sem empresa escolhida na sessão, o sistema abre a primeira empresa ativa em ordem alfabética.
- Traduções do framework (validação, senhas) vêm do pacote dev `laravel-lang/common`. As nossas ficam em `lang/<locale>/{app,auth_pages,dashboard,profile,enums}.php`.
- No Windows, **não editar texto pelo PowerShell 5**: ele estraga o UTF-8. Usar Edit/Write ou o Bash.
- `/security-review`, `/code-review` e `/simplify` só funcionam com a sessão aberta em `C:\dev\canteiropulse`. Na Fase 2, a revisão foi manual (ver docs/SEGURANCA.md).
- Capturas: `node scripts/capturas.mjs`, com `php artisan serve` rodando e o banco semeado (`migrate:fresh --seed`). Usuários demo: `*@demo.canteiropulse.test`, senha `Demo@Obra2026`.

## Decisões técnicas da Fase 3 (não óbvias)
- Regras de negócio nos Services (`app/Services/<Modulo>`); violação vira `BusinessRuleException`, mostrada como aviso de erro (`bootstrap/app.php`).
- Filtro global (`BelongsToOrganization`): sem empresa atual, a consulta não devolve nada (`whereRaw('1 = 0')`). Nos testes, fora de requisições, use `withoutGlobalScopes()` ou `assertDatabaseHas`. Helpers: `projectFor()`, `addToTeam()`, `memberOf()` em `tests/Pest.php`.
- Morph map fixo (`project`, `issue`, `activity_update`...) no AppServiceProvider: `auditable_type`/`attachable_type` guardam esses nomes curtos.
- Visibilidade do colaborador: obras da equipe; atividades e pendências atribuídas a ele; pendências que registrou, enquanto continuar na equipe (scope `visibleTo` + Policy com a mesma regra).
- Anexos: o arquivo é lido uma vez; o tipo vem de `finfo->buffer`; imagens são regravadas com GD (remove EXIF/GPS).
- `fields` das traduções ficam em minúscula (entram no meio das mensagens de validação); nas telas, usar `Str::ucfirst()`. Os componentes `x-form.*` já fazem isso.
- O seletor "obra ativa" do cabeçalho lista as obras visíveis; em testes de listagem, conferir `viewData()` em vez de `assertDontSee`.
- Seeder `DemoProjectsSeeder` usa os próprios Services e cria a segunda empresa "Engenharia Litoral ME" (`admin@outra.canteiropulse.test`) para demonstrar o isolamento.
- No Bash desta máquina, `\\` dentro de heredoc/sed chega alterado: para editar código PHP com namespaces, usar Edit/Write.

## Decisões técnicas da Fase 4 (não óbvias)
- Cálculos em `app/Support/Decimal.php` (bcmath, escala 6, arredondamento final com `bcround` meio-para-longe-do-zero). Totais de proposta e orçamento sempre recalculados no servidor (`ProposalCalculator`, `BudgetCalculator`).
- Números digitados: o último separador (`,` ou `.`) é o decimal (`NormalizesDecimals`), para aceitar `1.234,56` (pt/es) e `1,234.56` (en).
- Parâmetro de rota do catálogo é `{catalogItem}` + `{kind}` (material|service), resolvido por `Route::bind`; `{item}` fica para itens de cotação/orçamento.
- Proposta revisada = nova linha com `revision + 1`; as anteriores viram `superseded` (a selecionada é mantida). A comparação só considera propostas válidas e com preço em todos os itens (RN-032).
- Escolha da proposta: justificativa obrigatória se não for a menor (RN-034); trava a cotação com `lockForUpdate` e confere o status de novo dentro da transação (evita duas escolhas simultâneas).
- Orçamento: só rascunho é editável; revisar copia a última versão aprovada para `version + 1`; aprovar uma versão marca as outras aprovadas do mesmo código como `superseded`.
- Previsto × cotado × realizado (RN-046) vem de `CostComparison`, sem tabela própria. Despesa só se vincula a item de orçamento aprovado da mesma obra.
- Códigos `COT-2026-0001`/`ORC-2026-0001` por `CodeGenerator` (trava a linha da empresa para não repetir número).
- Unidades do sistema (`organization_id` NULL) são visíveis a todas as empresas; nomes só em pt-BR (limitação conhecida).
- `composer` não está no PATH do Bash: rodar `composer audit` pelo PowerShell.

## Mudanças no dicionário de dados (Apêndice E)
- 11/12/2026 (etapa 1): novas tabelas do orçamento IMPORTADO `budgets` (revisão, status active/superseded, cabeçalho, totais, avisos), `budget_items` (EAP: level 1 etapa, 2 subetapa, 3 serviço; parent_id), `budget_compositions` e `budget_composition_items` (insumos com coeficiente). Permissão `budgets.*` voltou (gerente edita; técnico e comprador veem).
- 11/12/2026 (etapa 0b): retiradas as tabelas `budgets`, `budget_stages`, `budget_items` e a coluna `expenses.budget_item_id`. A migration `..._create_budgets_tables.php` virou `..._create_expenses_table.php` (projeto ainda sem banco publicado).
- `users.locale` varchar(10) NULL: idioma preferido (RF-145).
- `audit_logs.organization_id` passa a aceitar NULL (falha de login acontece antes de haver empresa) e ganha `user_agent` varchar(255).
- `organization_users` ganha `created_at`/`updated_at`.
- Fase 3 — responsáveis (`projects.technical_manager_id`, `activities.responsible_id`, `issues.responsible_id`) e `project_members.user_id` usam FK composta `(organization_id, user_id)` → `organization_users`, e não só `users` (RN-008, RN-011).
- `projects`, `activities` e `issues` ganham UNIQUE `(organization_id, id)`, alvo das FKs compostas das tabelas filhas.
- `project_members` ganha `created_at`/`updated_at`.
- `activity_updates` ganha `organization_id` (com FK composta para a atividade) e só `created_at` (histórico não é editado).
- `issues` ganha `title` varchar(150) NOT NULL e `created_by` (FK users); `location` varchar(150) e `category` varchar(60).
- Nova tabela `issue_updates` (organization_id, issue_id, user_id, status_before NULL, status_after, comment, created_at): histórico das pendências (RN-022, CA-020).
- `issue_attachments` não foi criada: a tabela polimórfica `attachments` atende obras, pendências e atualizações de atividade.
- Fase 4 — `units.organization_id` passa a aceitar NULL (unidade do sistema); 15 unidades padrão inseridas por migration; UNIQUE por `COALESCE(organization_id,0)` + `lower(symbol)`.
- `materials`/`services`: UNIQUE `(organization_id, code)`, CHECK `reference_price >= 0`. `price_histories` ganha `organization_id` e `new_price` (guarda preço anterior e novo).
- `suppliers` ganha `city`, `state` e `notes`; `document` guarda só dígitos, UNIQUE `(organization_id, document)`. `category_supplier` ganha `organization_id` (FKs compostas).
- `quotations` ganha `deadline` e `created_by`; `selected_proposal_id` com FK composta `(id, selected_proposal_id)` → `supplier_proposals(quotation_id, id)`.
- `quotation_items` ganha `organization_id`, `position`, `description` e `unit` copiados do catálogo; UNIQUE `(quotation_id, itemable_type, itemable_id)`.
- `supplier_proposals` ganha `revision` (UNIQUE quotation+supplier+revision), `items_total`, `notes`, `created_by` e status `received/selected/superseded`.
- `budgets` ganha `direct_cost`, `parent_budget_id`, `approved_by`, `approved_at`, `created_by` e status `draft/approved/superseded`; UNIQUE `(organization_id, code, version)`.
- `budget_items` ganha `itemable_type`/`itemable_id` opcionais (vínculo com o catálogo).
- `expenses` ganha `document_number` e `created_by`; o comprovante usa a tabela polimórfica `attachments` em vez de `attachment_id`.
- Fase 5 — `notifications` (tabela padrão do Laravel) ganha `organization_id` (FK organizations, cascade) e o índice `(notifiable_type, notifiable_id, organization_id, read_at)`: o sino e a lista mostram só os avisos da empresa atual.
- 11/12/2026 (etapas 2b a 8): `quotation_items.budget_input_key` e `expenses.budget_input_key`; em `activities`: `budget_item_id`, `wbs`, `position`, `duration_days`, `planned_value`, `labor_hours`, `crew_size`; tabelas novas `activity_dependencies`, `schedule_baselines`, `measurements`, `measurement_items`, `daily_logs`, `reference_compositions`, `reference_composition_items` (estas duas sem empresa: base pública).
- 12/12/2026 (etapa 9): extensão `pg_trgm`; `reference_compositions.search_text` (gerada: descrição minúscula sem acento) + índice GIN trigram. `budgets` ganha `source_format` (office/analytic/mapped), `kind` (budget/labor_contract), `schedule_sheet`, `schedule_period_days`, `schedule_total`. Tabelas novas `budget_schedule_rows` (etapa do cronograma do engenheiro, FK composta para budgets e budget_items) e `budget_schedule_values` (period, percent numeric(9,6), value numeric(14,2)). `budget_compositions` ganha `origin` (file/reference/manual/adapted), `active` (UNIQUE parcial: uma ativa por serviço), `reference_composition_id`, `based_on_id` (FK composta, ON DELETE SET NULL só da coluna) e `created_by`; `sheet` e `excel_row` passam a aceitar NULL. Tabela nova `budget_import_mappings` (organization_id, name UNIQUE por empresa, header jsonb, columns jsonb, created_by).
