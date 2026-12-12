# Prompt para a nova sessão — CanteiroPulse, etapas 9 a 14

> Abra o Claude Code com a pasta `C:\dev\canteiropulse` e cole o texto abaixo (da linha "Contexto" até o fim).

---

Contexto: projeto CanteiroPulse em `C:\dev\canteiropulse` (leia o `CLAUDE.md` e `docs/ESTUDO_CanteiroPulse_v1.md`). As etapas 0 a 8 estão concluídas. Agora vamos aprofundar o planejamento para que o sistema controle a obra **dia a dia**. Siga a forma de trabalhar do `CLAUDE.md`: em cada etapa, testes e build verdes, revisões, commit em pt-BR, e **pare ao fim de cada etapa esperando eu escrever "continuar"**.

## Como o sistema deve funcionar (visão do usuário, 12/12/2026)

1. **Aceita qualquer orçamento em Excel:** feito pela SEINFRA, pela SINAPI, próprio, com itens de cotação real, ou com contrato de empreitada de mão de obra (preço global por serviço, sem horas).
2. **Destrincha cada item.** Exemplo: "reboco em paredes" vira materiais (cimento, areia, cal, água) e mão de obra (pedreiro, servente), mais equipamentos. Se o orçamento trouxer a composição, usa a do arquivo. Se não trouxer, adapta: busca na base SEINFRA/SINAPI (por código ou descrição parecida) ou deixa o engenheiro montar ou ajustar a composição.
3. **Quantidade do item × coeficientes** gera o planejamento: material necessário e **horas por função** (pedreiro, servente etc.).
4. **Separa a obra** por etapa e por **ambiente/local** (bloco, pavimento, cômodo, trecho), mostrando mão de obra, materiais e equipamentos.
5. Gera a **lista total** para o responsável cotar e analisar o planejamento.
6. **Cronograma:** depende da equipe (quantidade de cada função) que **cada empresa executora escolher**. Duração = horas da função que limita ÷ (pessoas dessa função × horas por dia).
7. Com o cronograma, o sistema já sabe o **valor previsto de cada medição**.
8. **Diário de obra mede a produção diária:** quanto de cada serviço foi feito no dia, com quantas pessoas de cada função e quantas horas.
9. **Análises:** previsto × realizado por dia, semana, mês, medição ou período livre. Mostra os dias que produziram mais e menos, a produtividade real × orçada e se a obra está cumprindo ou não o cronograma do engenheiro responsável (com projeção de término).

## O que já existe (não refazer, evoluir)

- Importação: `app/Services/Budgets/Import/` (porte do calccode, formato dos orçamentos-modelo SEINFRA). EAP em `budget_items` (nível 1 etapa, 2 subetapa, 3 serviço); composições em `budget_compositions` e `budget_composition_items`.
- Insumos: `app/Services/Budgets/BudgetInputs.php` já classifica em material, mão de obra, equipamento e serviço, abre composições auxiliares (base `reference_compositions`, até 5 níveis) e consolida a lista.
- Cotação por insumo (`budget_input_key`), `InputTracking`, `CostComparison`.
- Cronograma: `ScheduleBuilder` (1 atividade por serviço; duração = **horas de MO totais** ÷ `crew_size` × h/dia; sequência por etapa), `activity_dependencies`, Gantt em SVG (`GanttChart`), linha de base, `PhysicalFinancial`, curva S.
- Medições (`measurements`, `measurement_items`, % acumulado) e boletim em PDF.
- Diário (`daily_logs`): clima, dia praticável, `workforce` jsonb [{role, count}], `equipment` jsonb, `services_done` em **texto livre**, fotos, funciona sem internet (PWA).

## Lacunas encontradas na análise (12/12/2026)

| # | Lacuna | Hoje |
| --- | --- | --- |
| L1 | Importar outros formatos (SINAPI analítico, planilha própria, contrato de empreitada) | Só o layout dos orçamentos-modelo SEINFRA |
| L2 | Composição de serviço sem composição: busca por descrição parecida, montar ou ajustar à mão e guardar a origem (arquivo, base, manual, adaptada) | Só busca por código na base |
| L3 | Horas **por função** em cada serviço (pedreiro × servente) | `labor_hours` é um total só |
| L4 | Ambiente/local da obra | Não existe: só etapa/serviço |
| L5 | Empresas executoras (empreiteiras), contrato por serviço e equipe por função | `crew_size` é um número por atividade |
| L6 | Caminho crítico e histograma de mão de obra | Não existem |
| L7 | Material no tempo (quando comprar, por semana ou mês) | Lista total, sem datas |
| L8 | Previsão do valor de cada medição pelo cronograma | Curva S existe, mas sem medição prevista por período |
| L9 | Diário com **produção por serviço** (quantidade feita, pessoas por função, horas) | `services_done` é texto livre |
| L10 | Painel diário: previsto × realizado por dia/semana/mês/medição/período, melhores e piores dias, produtividade real × orçada, IDP (SPI), projeção de término e alertas de atraso | Só a curva S e o avanço da medição |

## Etapas propostas (confirme ou ajuste antes de começar)

| Etapa | Entrega | Pronto quando |
| --- | --- | --- |
| 9 | Importador flexível: detectar o formato, assistente de mapeamento de colunas (salvo por empresa), contrato de empreitada; composição faltante por código, por descrição parecida ou manual, com a origem registrada (L1, L2) | Importo um orçamento SEINFRA, um SINAPI e uma planilha própria simples, e todos fecham com o total do Excel |
| 10 | Recursos por serviço: materiais, horas por função e horas de equipamento; locais/ambientes da obra (árvore bloco › pavimento › ambiente) com serviços distribuídos por local (L3, L4) | O reboco mostra cimento, areia e cal em kg/m³ e as horas de pedreiro e de servente, por ambiente e no total da obra |
| 11 | Empresas executoras e equipes: contrato por serviço, equipe por função, duração pela função que limita, caminho crítico no Gantt e histograma de mão de obra (L5, L6) | Mudar a equipe de uma empreiteira recalcula as datas e o caminho crítico aparece destacado |
| 12 | Planejamento de compras e de medições: material necessário por semana/mês (com antecedência configurável) e valor previsto de cada medição (L7, L8) | A tela mostra o que comprar em cada semana e o valor previsto de cada medição |
| 13 | Diário com produção: por serviço, quantidade feita, pessoas por função e horas (continua funcionando sem internet); o diário aprovado alimenta o avanço real (L9) | Lanço 3 dias de diário e o avanço e a produtividade real das atividades mudam |
| 14 | Painel de acompanhamento: previsto × realizado com período à escolha (dia, semana, mês, medição, intervalo), ranking dos dias, produtividade real × orçada por função, IDP, projeção de término e alertas; sugestão de medição a partir do diário (L10) | Com dados de exemplo, o painel mostra atraso ou adiantamento e a data provável de término |

## Decisões que preciso confirmar com o usuário (pergunte no início, em uma única vez)

1. Ambiente/local: o engenheiro cria os locais e distribui as quantidades à mão, ou o sistema tenta ler os locais dos grupos do orçamento quando existirem?
2. Contrato de empreitada sem horas: estimar as horas pela produtividade da composição SEINFRA/SINAPI equivalente (recomendado)?
3. Quem confirma a produção do diário: o mestre lança e o engenheiro aprova antes de entrar no avanço (recomendado)?
4. Semana começa na segunda? Horas por dia e sábado trabalhado vêm da configuração da obra?

## Regras

- Comece lendo só o necessário (Grep antes de Read). Primeiro faça a análise de impacto da etapa 9 no código atual (tabelas, Services, telas, testes) e me mostre o plano antes de codar.
- Cálculos com bcmath (`app/Support/Decimal.php`); FKs compostas com `organization_id`; textos em `lang/` (pt_BR, en, es); sem `style=""` nem `onclick` (CSP).
- Toda tabela/campo novo vai para "Mudanças no dicionário de dados" do `CLAUDE.md`.
- Testes com os códigos das etapas (ex.: `PLN-01`). Os orçamentos-modelo reais estão em `C:\ObraControl\ObraControl\CanteiroPulse\exemplos-orcamento`. Nunca inventar resultado.
- Atualize a tabela "Andamento" do `CLAUDE.md` e a seção 8 do estudo ao fim de cada etapa.
