# CanteiroPulse: estudo de referência e plano da versão web

Versão 1.1, de 11/12/2026 (sem orçamento: só cotação). É um documento interno e não foi publicado.

## 1. Resumo

- O **SeObra** (seobra.com.br) é um **programa de orçamento**, não de planejamento. Ele é forte em tabelas oficiais (SINAPI, SEINFRA/CE e mais 28 bases), BDI, composições, importação de Excel e plugin para o Revit. Do lado do planejamento, só tem o cronograma físico-financeiro.
- O planejamento e o controle de obra que você quer (cronograma, avanço, curva S, diário de obra) aparecem em **outros** sistemas: Prevision, Sienge Construpoint, Vobi, OrçaFascio. Nenhum deles mostra preço publicamente.
- **Decisão de 11/12/2026: o CanteiroPulse não faz orçamento.** Ele faz planejamento, controle da obra e **cotação** com fornecedores. O orçamento (SINAPI, SEINFRA-CE, BDI, composições) fica no **OrçaCore**.
- **Oportunidade do CanteiroPulse**: planejamento e controle de campo simples, na web, com cotação embutida, preço público e acessível a pequenas construtoras e engenheiros autônomos. O SeObra serve só de referência de produto web (planos, cadastro, site), não de funções.
- O ObraControl já cobre boa parte da base: multiempresa, obras, atividades com %, cotações, despesas, pendências, relatórios em PDF e três idiomas. O módulo de orçamento do ObraControl sai do CanteiroPulse. O que falta é o **núcleo de planejamento**.

## 2. O que o SeObra faz (lido em 11/12/2026)

Páginas lidas: início, o-que-fazemos, planos, for-revit e cadastro. A área logada não foi vista.

| Área | O que tem |
| --- | --- |
| Orçamento | Montar orçamento a partir de tabelas oficiais, BDI diferente por item, composições próprias, ajuste de preço por grupo de insumos, troca de insumos entre tabelas, várias versões da mesma tabela |
| Produtividade | Importar planilha Excel, unir orçamentos, comparar orçamentos, copiar configurações, lixeira, marcadores e pastas, lista "itens a revisar" |
| Documentos | Relatórios em PDF e em Excel com fórmulas, memória de cálculo, memorial descritivo, cabeçalho e logotipo próprios |
| Planejamento | **Só** o cronograma físico-financeiro |
| Equipe | Edição simultânea, usuários com permissões e setores, envio de orçamento para outro usuário |
| Revit (plugin pago à parte) | Liga objetos do modelo a itens do orçamento, extrai quantitativos por fórmula, compara modelo e orçamento |
| Bases | SINAPI, SICRO, SEINFRA/CE, ORSE, COMPESA, EMBASA e mais cerca de 24 |
| Tecnologia | Web (área logada), PWA instalável, sem app nativo nem modo offline anunciados |

**Planos:** há um plano gratuito, com orçamento, BDI, cronograma físico-financeiro e PDF, e um plano Premium cobrado por número de usuários.

| Usuários | Mensal | Semestral | Anual |
| --- | --- | --- | --- |
| 1 | R$ 139,90 | R$ 599,90 | R$ 999,90 |
| 2 | R$ 219,90 | R$ 899,90 | R$ 1.599,90 |
| 5 | R$ 499,90 | R$ 1.499,90 | R$ 1.999,90 |

O plugin para o Revit custa à parte, a partir de R$ 119,90 por mês. A licença de estudante sai por R$ 399,90 por 6 meses. O teste do Premium dura 7 dias, e o pagamento é por PIX, boleto ou PagSeguro.

**Site de marketing, na ordem das seções:**
1. Barra de contato.
2. Menu: Início, O que fazemos, Planos, Parceiros, Fontes, Vídeos, Plugin Revit, Contato e Minha conta.
3. Banner principal com chamada "ver tabelas disponíveis".
4. Quatro cartões de vantagens.
5. Resumo dos planos.
6. Logotipos de parceiros.
7. Videoaulas.
8. Rodapé.
9. Botões fixos "Cadastre-se" e "Teste 7 dias".

**Cadastro:** abas Pessoa física e Empresa. Pede nome, e-mail duas vezes, CPF, telefone, UF, cidade, senha duas vezes e aceite dos termos LGPD.

**O que aproveitar como ideia (sem copiar textos, marca nem visual):**
- Página pública com a lista de bases de preço disponíveis. Isso passa confiança.
- Plano gratuito de verdade, para atrair usuários.
- Licença de estudante.
- Videoaulas curtas.
- Importação de Excel.
- Lista "itens a revisar" dentro do orçamento.

**Pontos fracos do SeObra (nossa brecha):**
- Não acompanha a obra: não tem avanço, diário, fotos nem curva S.
- Não tem app de campo.
- O visual é datado.
- Há informação contraditória no site sobre o limite de usuários (5 ou 10).

## 3. Sistemas de planejamento e controle (referência)

| Recurso | Prevision | Construpoint (Sienge) | Vobi | OrçaFascio |
| --- | --- | --- | --- | --- |
| Gantt | Sim | Cronograma | ? | ? |
| Linha de balanço | Sim | Pelo Prevision | Não | ? |
| Curva S | Sim | Pelo Prevision | ? | ? |
| Liga orçamento ao plano | Sim | Pelo Sienge | Sim | Sim |
| SINAPI | ? | ? | Não citado | Sim |
| Medição | ? | Sim | Sim | ? |
| Diário de obra com fotos | Não | Sim | Sim | Sim |
| App ou offline | App e WhatsApp | Sim / Sim | App | Sim / Sim |
| Checklists de qualidade (FVS) | ? | Sim | ? | ? |
| Portal do cliente | Painéis | Painéis | Sim | ? |
| Preço público | Não | Não | Não | Não |

O "?" quer dizer que a informação não foi confirmada no site oficial. As fontes estão no fim do documento.

**O mínimo que o mercado espera:**
1. Gantt.
2. Orçamento ligado ao cronograma.
3. Curva S com indicadores de prazo e custo.
4. Diário de obra com fotos.
5. Uso no celular.
6. Registro offline.
7. Painel de desvios.
8. Ocorrências e pendências.
9. Medição de avanço físico.
10. Relatórios exportáveis.

**Diferenciais raros:**
- Linha de balanço para obras repetitivas.
- Checklists FVS e FVM.
- Consulta de avanço pelo WhatsApp.
- IA que resume desvios.
- Portal do cliente.

## 4. Posição proposta do CanteiroPulse

> "O canteiro na palma da mão": cronograma, avanço medido no celular, diário de obra, cotação com fornecedores e curva S automática.

- **Público inicial:** pequenas construtoras, engenheiros e arquitetos autônomos, obras públicas municipais e obras do MCMV no Nordeste.
- **Diferenciais:**
  - Preço público e plano gratuito real.
  - Cotação ligada ao cronograma: o sistema avisa quando é hora de cotar o material da próxima etapa.
  - Valores da obra importados de uma planilha (Excel ou, no futuro, do OrçaCore), sem montar orçamento aqui.
  - Diário de obra que funciona no navegador do celular, sem instalar nada (PWA).
  - Relatório semanal para o cliente em um clique.

## 5. Módulos: o que já existe e o que falta

| Módulo | No ObraControl | O que fazer no CanteiroPulse |
| --- | --- | --- |
| Empresas, usuários, permissões, idiomas | Pronto | Reaproveitar |
| Obras e painel | Pronto | Acrescentar os indicadores de prazo e custo (IDP e IDC) e a curva S |
| Orçamento (etapas e itens) | Pronto | **Sai do CanteiroPulse** (vai para o OrçaCore) |
| Valor de cada atividade | Falta | Digitado na atividade ou importado de planilha, só para a curva S e a medição |
| **EAP e cronograma** | Atividade com datas e % | Hierarquia, duração, dependências (término-início, início-início, com folga), caminho crítico, calendário com feriados |
| **Gantt** | Falta | Gantt interativo (arrastar datas, ligar tarefas) |
| **Linha de base** | Falta | Congelar o plano e comparar com o real |
| **Físico-financeiro e curva S** | Falta | Distribuir o custo das etapas no tempo, previsto × realizado |
| **Medições** | Falta | Medição por período, item a item, com boletim em PDF |
| **Diário de obra (RDO)** | Falta | Clima, equipe, equipamentos, serviços do dia, fotos, ocorrências, assinatura |
| **Cotações**, compras, despesas | Pronto | Módulo principal de compras: ligar cada cotação à atividade e avisar a data-limite de comprar |
| Pendências | Pronto | Reaproveitar como ocorrências |
| Relatórios em PDF | Pronto | Acrescentar o relatório semanal do cliente e o boletim de medição |
| Portal do cliente (só leitura) | Falta | Fase posterior |
| IA por regras | Falta | Fase posterior: alertas de atraso, de estouro de custo e de compra atrasada |
| Site de marketing e cadastro | Falta | Fazer local, sem publicar |

## 6. Telas principais (rascunho)

1. **Painel da obra:** % físico e % financeiro, IDP e IDC, curva S, atividades atrasadas, compras próximas e último diário de obra.
2. **Cronograma:** tabela da EAP à esquerda e Gantt à direita, com zoom por dia, semana ou mês, marca do dia de hoje e caminho crítico em vermelho.
3. **Físico-financeiro:** grade de etapas por mês, com previsto, realizado e acumulado.
4. **Medição:** lista dos itens com quantidade acumulada, quantidade do período e valor, e o boletim em PDF.
5. **Diário de obra (celular):** formulário curto com fotos pela câmera, salvo mesmo sem internet e enviado quando a conexão voltar.
6. **Site público:** início, recursos, planos, bases de preço, contato e cadastro com teste grátis.

## 7. Tecnologia (custo zero)

- **Mesma base do ObraControl:** Laravel, PostgreSQL, Bootstrap, JS puro, sem CDN. Isso mantém o CSP (bloqueio de scripts externos, com nonce) e os 227 testes.
- **Gantt:** biblioteca livre instalada pelo npm, sem CDN (por exemplo Frappe Gantt, licença MIT), ou um Gantt próprio em SVG. A escolha sai depois de uma prova rápida.
- **Curva S:** feita com o Chart.js, que já está no projeto.
- **Diário offline:** PWA (aplicativo instalado pelo navegador), com service worker e fila no IndexedDB, o armazenamento interno do navegador. Não precisa de loja de aplicativos.
- **Hospedagem:** fica para quando você criar a conta e o e-mail novos. Até lá, tudo roda só no seu computador.

## 8. Ordem de execução proposta

| Etapa | Entrega | Pronto quando |
| --- | --- | --- |
| 0 | Cópia do ObraControl em `C:\dev\canteiropulse`, com nome, logotipo e Git novos | Sistema sobe com o nome novo e os testes passam |
| 1 | EAP, cronograma, dependências, caminho crítico e Gantt | Crio uma obra, monto ou importo o cronograma e arrasto tarefas |
| 2 | Linha de base, físico-financeiro e curva S | Curva S previsto × real no painel |
| 3 | Medições e boletim em PDF | Medição fechada atualiza o avanço e a curva |
| 4 | Diário de obra no celular (PWA, offline) | Diário salvo sem internet sobe sozinho depois |
| 5 | Cotação ligada ao cronograma e importação de valores por planilha | Atividade com material a comprar gera aviso de cotação e a cotação aprovada vira despesa |
| 6 | Site de marketing, planos e cadastro com teste (local) | Site completo no seu PC, aprovado por você |
| 7 | Relatório do cliente e alertas por regras | Relatório semanal em PDF e alertas no sino |

Cada etapa termina com testes verdes, capturas de tela e uma pausa para sua aprovação, como no TCC.

## 9. Decisões que preciso de você

1. **Pasta:** copiar para `C:\dev\canteiropulse` e manter o ObraControl intacto para o TCC (recomendado)? Ou seguir no mesmo repositório?
2. **Valor das atividades** (necessário para a curva S financeira e a medição): digitar o valor em cada atividade e importar de planilha Excel (recomendado)? Ou a curva S fica só física (por %) até o OrçaCore existir?
3. **Módulo de orçamento do ObraControl:** retirar do CanteiroPulse (recomendado) ou só esconder do menu?
4. **Linha de balanço** (obras repetitivas do MCMV): entra no começo ou depois?

## Fontes

Todas consultadas em 11/12/2026.

- SeObra: https://www.seobra.com.br/ , /o-que-fazemos , /planos , /for-revit , /seobra2/cadastro
- Prevision: https://sienge.com.br/prevision.md e https://sienge.com.br/demonstracao-prevision/
- Sienge Construpoint: https://sienge.com.br/construpoint/
- Vobi: https://www.vobi.com.br
- OrçaFascio: https://orcafascio.com/papodeengenheiro/gestao-de-obras/ (as páginas de módulo deram erro 404)
- Construct IN: https://constructin.com.br/en/Produto/Relatório-Diário-de-Obra
