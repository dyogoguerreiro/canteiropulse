# Diagnóstico técnico e plano — Fase 1 do CanteiroPulse

Data: 12/12/2026. Base: código em `C:\dev\canteiropulse` (commit `208c30f`), pedido em `docs/PROMPT_Fase1_ecossistema.md`.

## 1. Situação atual (o que já funciona)

| Item | Situação |
|---|---|
| Stack | Laravel 13 / PHP 8.4, PostgreSQL 18, Blade + Bootstrap 5 + JS puro, Vite, Pest, Playwright |
| Tamanho | 129 rotas, 36 modelos, 22 áreas de controller, 20 de services; 259 testes / 1130 asserções verdes |
| Multiempresa | `organization_id` + Global Scope + Policies + FKs compostas; teste de isolamento; segunda empresa demo |
| Segurança | Autenticação própria (login, cadastro, verificação de e-mail, recuperação de senha), rate limit, CSP com nonce, auditoria com dados mascarados, anexos privados com MIME real e EXIF removido, bcmath |
| Idiomas | pt_BR, en, es (teste confere as chaves) |
| Testes de ponta a ponta | Playwright para capturas e responsividade |

### Os 26 módulos pedidos × o que existe

Legenda: ✅ pronto · 🟡 parcial · ❌ não existe.

| # | Módulo | Hoje | Lacuna principal |
|---|---|---|---|
| 1 | Dashboard geral | 🟡 | Tem KPIs e sparklines; faltam custo comprometido/saldo, obras críticas, filtros (período, responsável, status), custos por etapa/categoria, desempenho por obra |
| 2 | Empresas e usuários | 🟡 | 5 papéis (admin, gerente, técnico, comprador, colaborador); faltam proprietário, engenheiro, arquiteto, mestre, almoxarife, financeiro, fiscal e permissões configuráveis por empresa |
| 3 | Clientes | ❌ | Cliente é texto dentro da obra; falta cadastro de clientes |
| 4 | Obras | 🟡 | Faltam contratante/contratada, engenheiro, fiscal, conclusão real, valor contratado, tipo, área, nº de unidades, documentos por tipo |
| 5 | Orçamento importado | ✅ | XLSX (3 formatos + mapeamento), revisões, composições com origem. Faltam CSV e importação estruturada (JSON do OrçaCore); PDF fica como limitação documentada |
| 6 | Planejamento físico | 🟡 | Gantt SVG, dependências T→I, linha de base; faltam prazo em meses, caminho crítico, folgas, marcos, reprogramação e comparação base × atual, Gantt com arrastar |
| 7 | Planejamento financeiro | 🟡 | Físico-financeiro e curva S existem; falta desembolso previsto (compras/contratos no tempo) |
| 8 | Cronograma físico-financeiro | ✅ | Interno + cronograma do engenheiro (etapa 9) |
| 9 | Materiais | 🟡 | Lista consolidada de insumos e cotação; faltam necessidade por semana/mês, perdas, estoque, recebido/consumido, data de compra, alertas |
| 10 | Mão de obra | 🟡 | Horas de MO por serviço (composição); faltam funções, salários/encargos, equipes, histograma, previsto × realizado |
| 11 | Equipamentos | ❌ | Só aparece como insumo; falta necessidade no tempo e controle |
| 12 | Cotações e fornecedores | ✅ | Comparativo, justificativa, PDF; faltam frete, impostos, condições de pagamento, local de entrega, marca, nota de confiabilidade |
| 13 | Compras e suprimentos | ❌ | Não há solicitação, pedido, recebimento, nota fiscal, estoque, transferência |
| 14 | Diário de obra | 🟡 | PWA offline com fotos e PDF; faltam produção por serviço, fluxo rascunho → revisão → aprovado, visitas, interrupções |
| 15 | Controle de produção | ❌ | Avanço só por medição; falta produtividade real × planejada |
| 16 | Medições | ✅ | % acumulado, aprovação, boletim PDF; faltam por contrato/empresa executora e memória de cálculo |
| 17 | Relatórios fotográficos | 🟡 | Fotos em diário e anexos; falta galeria por obra/atividade, comparação e PDF fotográfico |
| 18 | Controle de custos | 🟡 | Previsto × cotado × realizado; faltam comprometido, contas a pagar/pagas, saldo |
| 19 | Contratos | ❌ | — |
| 20 | Equipes | 🟡 | Membros da obra; faltam equipes/terceirizadas |
| 21 | Ocorrências | ✅ | Pendências com histórico e anexos |
| 22 | Qualidade | ❌ | — |
| 23 | Segurança do trabalho | ❌ | — |
| 24 | Relatórios gerenciais | 🟡 | Relatórios de obra/despesas e relatório ao cliente; faltam gerenciais consolidados |
| 25 | IA | ❌ | Decidido: servidor MCP remoto (OAuth) para o Claude do usuário |
| 26 | Configurações e auditoria | ✅ | Configurações, logo, papéis, trilha de auditoria; falta retenção/exclusão LGPD |
| — | Busca global, central de ajuda, tema claro | 🟡 | Tema claro existe; faltam busca global e ajuda |

## 2. Problemas e riscos encontrados

1. **Publicação ainda não preparada:** sem Dockerfile, sem configuração de produção, sem `git remote` (GitHub) e sem e-mail de saída (SMTP).
2. **Arquivos no disco local:** o Render gratuito apaga o disco a cada deploy ou reinício. Anexos, fotos e planilhas precisam ir para um armazenamento externo: o Supabase Storage, que é compatível com S3.
3. **Tarefas agendadas e filas:** o Render gratuito não tem worker nem cron. Alertas diários e e-mails precisam rodar na própria requisição, ou num agendador externo gratuito (GitHub Actions chamando uma rota protegida).
4. **Supabase expõe o schema `public` pela API REST:** qualquer tabela sem RLS fica legível com a chave pública do projeto. Todas as tabelas precisam ter **RLS ligada**, sem política para `anon`/`authenticated`, e o Laravel deve entrar com um papel próprio.
5. **RLS de verdade (isolamento no banco):** hoje o isolamento fica na aplicação. Plano: papel `canteiropulse_app` sem BYPASSRLS, `set_config('app.organization_id', …)` por requisição e políticas `organization_id = current_setting(...)` nas tabelas da empresa. É a segunda camada de proteção.
6. **Conexão:** a conexão direta do Supabase é IPv6. No Render, usar o pooler (Supavisor) no modo sessão, porta 5432. O modo transação, porta 6543, não aceita `set_config` por requisição sem cuidados.
7. **Calendário:** decisão final do usuário: o cronograma continua em dias corridos, com prazo em meses. A produção é conferida mês a mês contra a meta, e a produtividade real conta só os dias trabalhados, lidos do diário (etapas 10 e 13).
8. **Dados de demonstração:** os seeders criam a empresa demo, mas não há marca visível "DEMONSTRAÇÃO". Em produção, os seeders demo não podem rodar.
9. **Limites do gratuito** (conferir no dia da publicação):
   - Render: o serviço dorme após cerca de 15 minutos sem uso, com cerca de 30 a 60 s para acordar, e tem cerca de 750 h por mês.
   - Supabase: banco de 500 MB, 1 GB de arquivos, e o projeto pausa após 7 dias sem atividade.
   - Base SEINFRA/SINAPI: as 30 mil composições ocupam uma parte relevante dos 500 MB e precisam ser medidas antes de publicar.

## 3. Plano da Fase 1 (etapas com parada para aprovação)

As etapas 10 a 14 já planejadas continuam, e ganham os módulos novos. Ordem pensada para entregar valor cedo e publicar cedo, para você testar online.

| Etapa | Entrega | Módulos |
|---|---|---|
| **P1 — Publicação base** | Dockerfile, configuração de produção, Supabase (banco, Storage S3, RLS e papel próprio), Render, GitHub (README, `.env.example`, auditoria de segredos), e-mail de saída gratuito, agendador externo, faixa "DEMONSTRAÇÃO". URL pública testada | Infra, 26 |
| **10 — Recursos e calendário** | Prazo em meses corridos e metas mensais de produção; h/dia; materiais, horas por função e equipamentos da obra no tempo (semana/mês) | 6, 9, 10, 11 |
| **11 — Equipes, caminho crítico** | Funções, equipes, terceirizadas; duração pela função que limita; caminho crítico, folgas, marcos, reprogramação, base × atual; histograma | 6, 10, 20 |
| **12 — Compras, estoque e contratos** | Solicitação → aprovação → pedido → recebimento (nota fiscal) → estoque → consumo/transferência; contratos e aditivos; comprometido e contas a pagar | 7, 13, 18, 19 |
| **13 — Diário com produção** | Produção por serviço (pessoas por função, horas), rascunho → revisão → aprovado pelo engenheiro, relatório fotográfico em PDF | 14, 15, 17 |
| **14 — Painel previsto × realizado** | Produtividade real × planejada, IDP, projeção de término, alertas; dashboard com filtros e gráficos que faltam; relatórios gerenciais | 1, 15, 24 |
| **15 — Cadastros e perfis** | Clientes, campos novos da obra, 13 perfis com permissões configuráveis, busca global, central de ajuda | 2, 3, 4, 5 |
| **16 — Qualidade e SST** | Inspeções, não conformidades, acidentes e quase acidentes, treinamentos, EPIs, checklists, liberação de serviço, ensaios | 22, 23 |
| **17 — IA (conector MCP)** | Servidor MCP remoto com OAuth; ferramentas só de leitura (andamento, atrasos, compras, mão de obra, previsão), com origem dos dados e permissões do usuário; registro das recomendações | 25 |
| **18 — Fechamento** | LGPD (exportar/excluir dados, retenção), testes completos na URL pública, segurança, desempenho, checklist dos 13 critérios com evidências, manual de administração e de cadastro de empresa | 7 (critérios) |

Cada etapa: testes + build verdes, revisão de segurança e código, commit em pt-BR, deploy no Render e conferência na URL pública (a partir da P1), parada para "continuar".

## 4. Limitações já assumidas
- PDF de orçamento: só se a extração for confiável; senão fica documentado como não suportado.
- Pesquisa de preço na internet: sem integração gratuita confiável, fica o registro manual com URL e data. Ou a consulta pelo Claude do usuário via conector, sem gravar preço inventado.
- IA dentro do servidor (sem o Claude do usuário): não existe sem API paga, e fica preparada para ativação futura.
