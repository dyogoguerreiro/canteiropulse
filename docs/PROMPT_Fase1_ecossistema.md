# Prompt do usuário — Fase 1 do ecossistema (CanteiroPulse), 12/12/2026

Texto enviado pelo usuário (resumo fiel por seção; a Fase 2 = OrçaCore e a Fase 3 = StudioEng só começam com autorização e aprovação formal da Fase 1).

## Decisões tomadas sobre este prompt (12/12/2026)
- GitHub e Supabase: contas já criadas pelo usuário.
- Hospedagem: Render gratuito (Docker) + Supabase gratuito.
- IA: vínculo com o Claude pela assinatura do usuário → servidor MCP remoto (OAuth) do CanteiroPulse, conectado como conector personalizado. Sem API paga.
- Planejamento da obra como um todo (sem localização/frentes por ambiente), decisão anterior mantida.
- Não recomeçar do zero: Laravel atual é preservado.

## 1. Papel e missão
Equipe multidisciplinar (arquitetura, full stack, SaaS, PostgreSQL/Supabase, segurança, IA, UX/UI, engenharia civil de planejamento/orçamento, DevOps, testes). Três SaaS independentes: CanteiroPulse, OrçaCore, StudioEng. Já existe o CanteiroPulse: analisar, entender, preservar o que funciona, diagnosticar, planejar e evoluir.

## 2. Organização
Cada sistema: código, banco (ou isolamento rigoroso), identidade visual, documentação, configuração, autenticação, integrações, implantação, `.env`, testes e histórico próprios. A pasta "Atualizar SINAPI" (hoje `C:\ObraControl\ObraControl\OrçaCore\ATUALIZADOR SINAPI`) é referência para atualizar bases de custo. Integração futura por APIs seguras.

## 3. Regras obrigatórias
- 3.1 Sistema operacional de verdade: todo botão, formulário, filtro, relatório e cálculo funciona. Dados de exemplo só em ambiente identificado como DEMONSTRAÇÃO.
- 3.2 Antes de alterar: examinar pastas, tecnologias, banco, APIs, funcionalidades; executar; achar erros e falhas de segurança e incompletudes; **diagnóstico técnico** e depois **plano de correção e evolução**.
- 3.3 Infraestrutura gratuita (GitHub, Supabase Free, hospedagem gratuita, monitoramento gratuito, open source, IA com cota gratuita). Avaliar limites. Nunca contratar plano, habilitar cobrança ou inserir pagamento sem autorização. Nunca simular integração inexistente.
- 3.4 Segurança: autenticação, recuperação de senha, confirmação de e-mail, sessões, permissões, rotas protegidas, validação no servidor, SQLi/XSS/CSRF, rate limiting, erros seguros, auditoria, arquivos protegidos, políticas no banco, segregação entre empresas, LGPD (retenção e exclusão). Nenhum segredo no frontend/GitHub. **RLS** em todas as tabelas de clientes/usuários/projetos. Permissões validadas no backend e no banco.

## 4. CanteiroPulse — módulos (4.2)
1 Dashboard geral · 2 Empresas e usuários · 3 Clientes · 4 Obras e empreendimentos · 5 Cadastro de orçamento · 6 Planejamento físico · 7 Planejamento financeiro · 8 Cronograma físico-financeiro · 9 Planejamento de materiais · 10 Mão de obra · 11 Equipamentos · 12 Cotações e fornecedores · 13 Compras e suprimentos · 14 Diário de obra · 15 Controle de produção · 16 Medições · 17 Relatórios fotográficos · 18 Controle de custos · 19 Contratos · 20 Gestão de equipes · 21 Ocorrências · 22 Qualidade · 23 Segurança do trabalho · 24 Relatórios gerenciais · 25 Inteligência artificial · 26 Configurações e auditoria. Cada um com telas, formulários, filtros e permissões.

- 4.3 Dashboard: total de obras, em andamento, concluídas, atrasadas, críticas; orçamento contratado, custo realizado, comprometido, saldo; % físico e financeiro; atividades atrasadas; compras pendentes; materiais acabando; equipes em atividade; próximas entregas; ocorrências abertas. Gráficos: evolução física/financeira, planejado × realizado, curva S, custos por etapa e por categoria, produtividade das equipes, desempenho por obra. Filtros: período, empreendimento, responsável, status. Dados reais.
- 4.4 Obra: nome, código, cliente, contratante, contratada, CNPJ/CPF, endereço, município, UF, responsável técnico, engenheiro, fiscal, início, previsão, conclusão real, valor contratado, orçamento aprovado, tipo, área construída, nº de unidades, descrição, documentos. Cada obra com planejamento, orçamento, cronograma, diário, medições, fotos, custos, contratos e relatórios próprios.
- 4.5 Importação do orçamento: XLSX, CSV, PDF (se extração confiável), API, importação estruturada (OrçaCore). Reconhecer código, descrição, unidade, quantidade, preço unitário e total, composição, insumos, etapa, grupo, subgrupo. Revisar antes de confirmar; não alterar valores originais; histórico de versões.
- 4.6 Planejamento físico: etapas, fases, serviços, atividades, subatividades, (frentes/localização — fora, decisão do usuário), responsáveis. Atividade com código, descrição, quantidade, unidade, produtividade prevista, duração, datas, predecessoras/sucessoras, responsável, equipe, materiais, equipamentos, custo previsto, % planejado, status. Gantt interativo, dependências, **caminho crítico, folgas, marcos, reprogramação, linha de base, comparação original × atualizado**, ajuste manual de datas e quantidades.
- 4.7 Planejamento inteligente: a partir de quantitativos, prazo desejado e produtividades cadastradas → nº de equipes e profissionais, horas, produção diária, materiais, equipamentos, custo, duração; paralelismo, dependências obrigatórias, conflitos de recursos, reforço de equipe, compras antecipadas, risco de prazo. Proposta com premissas explicadas; não inventar produtividade; engenheiro aprova/rejeita/ajusta.
- 4.8 Materiais: por atividade e período — total, por etapa, por semana, por mês, comprado, recebido, consumido, estoque, necessidade futura, data recomendada de compra; perdas configuráveis; sem contar insumo em dobro. Alertas: estoque insuficiente, acabando, compra atrasada, consumo acima do previsto, excesso parado.
- 4.9 Mão de obra: profissionais, funções, especialidades, salários, encargos, jornada, produtividade, equipes, terceirizadas. Necessidade por atividade/etapa/período, horas e custo previstos × realizados.
- 4.10 Cotações: fornecedor, CNPJ, contato, item, marca, especificação, unidade, qtd, unitário, total, frete, impostos, prazo, pagamento, validade, local de entrega, observações, anexos, data. Vários fornecedores por item; comparativo considerando preço, frete, prazo, pagamento, especificação e confiabilidade; recomendação fundamentada; decisão humana. Pesquisa de preço na internet só com integração real (URL, data/hora, evidência); senão registro manual.
- 4.11 Compras: solicitação, aprovação (fluxo configurável), pedido, comparação com cotação, entrega, recebimento, conferência, notas fiscais, histórico, estoque, transferência entre obras.
- 4.12 Diário: computador/celular; data, responsável, clima, temperatura, equipes, nº de trabalhadores, atividades, quantidades produzidas, materiais recebidos, equipamentos usados/parados, ocorrências, interferências, serviços interrompidos, visitas, fiscalizações, observações, fotos, anexos. Rascunho → revisão → finalizado; quem elaborou/revisou e quando. IA organiza anotações sem inventar.
- 4.13 Produção: planejado × realizado, %, saldo, produtividade real × planejada, desvio, atraso/adiantamento, custo previsto × realizado; baixa produtividade; atualizar cronograma pelas medições.
- 4.14 Medições: por período, etapa, atividade, contrato, empresa executora; contratado, anterior, período, acumulado, saldo, unitário, valor, %; memória de cálculo, fotos, documentos; conferência e aprovação.
- 4.15 Fotos: envio pelo celular, por obra, data, local, atividade, descrição, comparação de evolução, PDF. Preservar originais e metadados; não inventar data/local.
- 4.16 Financeiro: orçamento aprovado/revisado, comprometido, realizado, contas a pagar/pagas, contratos, aditivos, medições, compras, indiretas, saldo; previsto × contratado × comprometido × realizado; estouros; histórico.
- 4.17 Contratos: empreitada, mão de obra, fornecimento, locação, terceirizados; partes, objeto, valor, prazo, vigência, medições, pagamentos, aditivos, obrigações, documentos, pendências; alertas de vencimento.
- 4.18 SST e qualidade: inspeções, não conformidades, ocorrências, acidentes, quase acidentes, treinamentos, EPIs, checklists, liberação de serviços, controle de qualidade, ensaios, recebimento de materiais; anexos. IA não substitui profissional habilitado.
- 4.19 IA central: perguntas sobre andamento, atrasos, impacto financeiro, compras, mão de obra, riscos de prazo, planejado × executado, fornecedores, previsão de conclusão, prioridades do dia. Consulta dados reais, aponta inconsistências, justifica, mostra a origem, aponta dados ausentes, registra recomendações. Só dados que o usuário pode ver. Nunca aprova/altera/executa sem humano. Preditiva (com histórico): previsão de conclusão, tendência de custo, risco de atraso, desvio de produtividade, recursos, estouro — separar observado, estimado e recomendado.
- 4.20 Multiempresa: conta, usuários, obras, clientes, documentos, configurações e permissões por empresa. Perfis: proprietário, CEO, administrador, gerente de obras, engenheiro, arquiteto, técnico, mestre de obras, almoxarife, comprador, financeiro, fiscal, colaborador; permissões configuráveis; isolamento real no banco.

## 5. Interface
Responsiva (computador, tablet, celular), menu lateral, dashboard, busca global, filtros avançados, notificações, central de ajuda, modo claro e escuro, formulários e tabelas profissionais, gráficos interativos; visual de tecnologia/engenharia; sem telas carregadas; produtivo no escritório e no canteiro.

## 6. Publicação
- 6.1 Revisar código, dependências, ambiente de produção, variáveis, banco, autenticação, armazenamento, políticas, domínio/subdomínio gratuito, HTTPS, GitHub.
- 6.2 Banco (Supabase Free): schema, FKs, índices, constraints, **RLS**, políticas, funções, triggers, migrações versionadas, dados iniciais; nada destrutivo sem backup e autorização.
- 6.3 GitHub: README, .gitignore, documentação, instalação/execução, `.env.example`, changelog, branches; auditoria de segredos.
- 6.4 Hospedagem: build e deploy; testar rotas, variáveis, banco, autenticação, upload, APIs, HTTPS, logs, dispositivos. Só declarar publicado após testar a versão publicada.
- 6.5 Testes: cadastro, login, recuperação de senha, criação de empresa, usuários, obras, importação, planejamento, cronograma, cotações, compras, diário, medições, relatórios, fotos, dashboard, IA, permissões, isolamento; erros, dados inválidos, sem permissão, falha de conexão; segurança e desempenho.
- 6.6 Crescimento: paginação, consultas eficientes, índices, cache, filas, otimização de imagens, limites de upload e requisições, monitoramento, falhas, backup e recuperação; documentar limites do gratuito.

## 7. Critérios para concluir a Fase 1
1 Funcionalidades implementadas ou limitações documentadas · 2 Publicado · 3 Banco funcionando · 4 Cadastro e login · 5 Isolamento testado · 6 Módulos principais operacionais · 7 IA integrada · 8 Testes críticos aprovados · 9 Sem erros críticos conhecidos · 10 Documentação · 11 Variáveis configuradas · 12 Repositório organizado e protegido · 13 Pronto para receber empresas (nos limites do gratuito).
Checklist de aprovação com evidências. Se algo não puder ser concluído, explicar e não declarar concluído.
Entregar ao fim: URL pública, repositório, tecnologias, estrutura do banco, funcionalidades, testes e resultados, segurança, limites do gratuito, pendências, instruções de administração e de cadastro de nova empresa.
**Não começar a Fase 2 sem autorização e aprovação formal da Fase 1.**
