# Formato do orçamento em Excel (padrão do escritório)

Este é o formato que o **CanteiroPulse importa** e que o **OrçaCore vai gerar**. Ele foi levantado em 11/12/2026 a partir dos orçamentos-modelo do banco `ibiapina` (esquema `modelos`).

Os arquivos de exemplo estão em `C:\ObraControl\ObraControl\CanteiroPulse\exemplos-orcamento\`, com 3 obras de pavimentação (pedra tosca e asfalto em Miraíma, intertravado em Pacoti), cada uma com e sem desoneração.

Leitor de referência, já testado e em Python: `C:\ObraControl\ObraControl\OrçaCore\ATUALIZADOR SINAPI\1_PROGRAMA_PYTHON\src\calccode\modelos\` (`orcamento.py`, `composicoes.py`, `comum.py`). O importador do CanteiroPulse é um porte dessa lógica.

## Abas

O nome das abas muda de arquivo para arquivo. Por isso, **o leitor reconhece cada aba pelo conteúdo**, nunca pelo nome.

| Papel | Nomes vistos | Como reconhecer |
| --- | --- | --- |
| Orçamento | `ORÇAMENTO`, `ORC_CD`, `ORC_SD`, `ORC_GERAL` | Linha com `ITEM`, `DESCRIÇÃO…` e `UNID.` nas primeiras 80 linhas |
| Composições (CPU) | `COMP.UNIT.`, `COMPOSIÇÃO`, `TAB_COMP`, ou arquivo separado `*_COMP.UNIT.xlsx` (aba `orcamento`) | Linha com `FONTE` e `COEFICIENTE` |
| Administração local | `ADM`, `COMP.01_ADM`, `COMP-ADM_CD` | Cabeçalho `FONTE` · `CÓDIGO`/`INSUMO` · `DESCRIÇÃO` · `QUANT.`; custo na linha `FRAÇÃO DE 100%` |
| Memorial de cálculo | `MEMORIAL` | Título `MEMORIAL DE CÁLCULO`; blocos `SUBITEM` · `DESCRIÇÃO` · `UNID.` · `QUANT.` |
| Cronograma | `CRONOGRAMA`, `CRONO_CD`, `CRONO_SD` | Título `CRONOGRAMA FÍSICO-FINANCEIRO`; colunas `30 DIAS`, `60 DIAS`… com `%` e `VALOR` |
| BDI | `BDI`, `BDI_MATERIAL`, `BDI _SERVIÇO_CD` | Componentes AC, DF, R, S+G, L, PIS, COFINS, ISS, CPRB |
| Encargos | `ENCARGOS`, `ENCARGOS_SEINFRA`, `ENCARGOS_SINAPI` | Percentuais de horista e mensalista |
| Tabelas de preço | `SEINFRA`, `SINAPI`, `SICRO`, `INSUMO.SEINFRA`… | `CÓDIGO` · `DESCRIÇÃO` · `UNID.` · `PREÇO` (o CanteiroPulse não importa) |

## Cabeçalho, igual em todas as abas

Fica nas linhas 1 a 18 e traz, nesta ordem:
- o estado e a prefeitura;
- os rótulos `OBRA:`, `LOCAL:` e `MUNICÍPIO:`, cada um com o valor na linha de baixo;
- a identificação do recurso (MAPP, CEF);
- o rótulo `DATA BASE:`, seguido de `TABELA SEINFRA 028.1 DESONERADA` (podem ser várias tabelas, como SEINFRA + SINAPI), da data de referência técnica e dos encargos sociais.

O BDI fica à direita do cabeçalho, como fator: `BDI UTILIZADO 1,263`.

## Aba do orçamento

```
ITEM | FONTE | CÓDIGO | DESCRIÇÃO DOS SERVIÇOS | UNID. | QUANT. | PREÇO UNIT. S/ BDI | PREÇO UNIT. C/ BDI | PREÇO TOTAL
1    |       |        | ADMINISTRAÇÃO DA OBRA  |       |        |                    |                    | 39.029,00     <- etapa (nível 1)
1.1  |SEINFRA| COMP.  | ADMINISTRAÇÃO DA OBRA  | %     | 100    | 309,02             | 390,29             | 39.029,00     <- serviço
2    |       |        | SERVIÇOS PRELIMINARES  |       |        |                    |                    |  6.106,83
2.1  |SEINFRA| C1937  | PLACAS PADRÃO DE OBRA  | M2    | 12     | 183,41             | 231,65             |  2.779,80
...
TOTAL GERAL ...                                                                                   1.005.731,64
```

- **Etapa:** número sem ponto (`1`, `2`) e sem código nem unidade.
- **Subetapa:** número com ponto (`4.1`) sem código nem unidade, ou um texto sem número dentro da etapa.
- **Serviço:** linha com código ou unidade. Os códigos `COMP`, `COMP.01` e `-` são composições próprias.
- **Fim:** a linha `TOTAL GERAL`. Depois dela vem a data por extenso, por exemplo `MIRAÍMA-CE, SETEMBRO DE 2025`.
- **Valores:** os preços são fórmulas. O leitor usa o valor que o Excel já calculou e guardou. Um arquivo salvo sem recalcular aparece como "itens sem valor".

## Composições (CPU)

```
2.1. C1937 PLACAS PADRÃO DE OBRA (M2)                                  <- item, código, descrição, (unidade)
Material    |                      | FONTE   | UNID | COEFICIENTE | PREÇO UNITÁRIO | TOTAL
I0537       | CHAPA DE AÇO ...     | SEINFRA | M2   | 1,02        | 39,03          | 39,81
                                     TOTAL Material:                                146,49
Mão de Obra |                      | FONTE   | UNID | COEFICIENTE | PREÇO UNITÁRIO | TOTAL
I2543       | SERVENTE             | SEINFRA | H    | 2           | 18,46          | 36,92
                                     VALOR:                                         183,41   <- custo unitário sem BDI
```

- **Categorias:** Material, Mão de Obra, Equipamento, Serviço e Composição auxiliar.
- **Ligação com o orçamento:** pelo número do item (`2.1`) e pelo código (`C1937`).

## Memorial de cálculo

Para cada etapa aparecem:
- uma linha `SUBITEM | DESCRIÇÃO | UNID. | QUANT.`, e cada serviço com a quantidade total;
- o bloco `QUANTITATIVO`, com as parcelas, por exemplo `DESCRIÇÃO | EXTENSÃO x ALTURA = TOTAL`.

A quantidade do orçamento vem daqui: `VLOOKUP(item, MEMORIAL!A:O, 15, 0)`.

## Cronograma físico-financeiro

Cada linha tem `ITEM`, `DESCRIÇÃO`, `%` da obra e `VALOR`, seguidos de pares (`%`, `VALOR`) por período de 30 dias. A última coluna mostra o acumulado, que deve dar 100%. Há linha de total por período.

Etapa 9: o leitor (`EngineerScheduleReader`) acha o cabeçalho `ITEM` com títulos de período `30 DIAS`, `MÊS 1` ou `1º MÊS`; o `%` fica na coluna do título e o valor na seguinte (ou o contrário, se o subtítulo disser). Vale o valor de cada período; a soma é conferida com o valor da etapa e com o total do orçamento (avisos na importação). Com abas `CRONO_CD`/`CRONO_SD`, vai junto a do mesmo regime da aba do orçamento.

## Outros formatos aceitos (etapa 9)

- **Analítico (SINAPI e sistemas de orçamento):** cabeçalho `Item | Código | Banco | Descrição | Tipo | Und | Quant. | Valor Unit | Valor Unit com BDI | Total`; abaixo de cada serviço, linhas `Composição` (o próprio serviço, ignorada), `Composição Auxiliar` (vira insumo do tipo serviço, aberto pela base) e `Insumo` (categoria da coluna Tipo; Quant. = coeficiente). Linha `Total Geral` na coluna Item.
- **Planilha própria:** o usuário indica a aba, a linha do cabeçalho e a coluna de cada campo (descrição e total obrigatórios). Linha com unidade ou código é serviço; só texto é etapa. Linhas `TOTAL`/`SUBTOTAL` não são itens: vale o último total (ou `TOTAL GERAL`). O mapeamento pode ser salvo por empresa e é aplicado sozinho a arquivos com o mesmo cabeçalho.
- **Contrato de empreitada:** qualquer um dos formatos, marcado no envio; as horas por função virão da composição equivalente da base.

## O que o CanteiroPulse faz com cada aba

| Aba | Uso |
| --- | --- |
| Orçamento | Estrutura da obra (EAP): etapas, subetapas e serviços com quantidade e preço. Total conferido com o `TOTAL GERAL` |
| Composições | Destrinchar cada serviço em insumos: quantidade do serviço × coeficiente. É a base da lista de cotação e da duração sugerida |
| Memorial | Fica guardado como referência e é mostrado na medição |
| Cronograma | Lido como **cronograma do engenheiro** (etapa × período, % e valor), referência do previsto × realizado (etapa 9) |
| BDI e encargos | Guardados como informação do orçamento, para mostrar e conferir |
