"""Gera as planilhas de TESTE da etapa 9 (dados fictícios) em tests/Fixtures/orcamentos/.

1. TESTE_sinapi_analitico.xlsx: orçamento analítico SINAPI (insumos abaixo de cada serviço) + cronograma por MÊS.
2. TESTE_planilha_propria.xlsx: planilha própria com cabeçalho fora do padrão (precisa indicar as colunas).
3. TESTE_empreitada.xlsx: contrato de empreitada de mão de obra (preço global por serviço, sem composições).

Uso: python scripts/gerar_planilhas_teste.py   (os valores são gravados prontos, sem fórmulas)
"""
from pathlib import Path
from openpyxl import Workbook

DEST = Path(__file__).resolve().parent.parent / 'tests' / 'Fixtures' / 'orcamentos'
AVISO = 'PLANILHA DE TESTE - DADOS FICTÍCIOS'


def analitico():
    wb = Workbook()
    ws = wb.active
    ws.title = 'Orçamento Analítico'
    bdi = 1.25
    servicos = [
        ('1', 'ALVENARIA E REVESTIMENTO', None),
        ('1.1', '87529', 'REBOCO (MASSA ÚNICA) EM PAREDES INTERNAS, ARGAMASSA 1:2:8', 'm2', 200, [
            ('Insumo', '00000370', 'AREIA MÉDIA', 'Material', 'm3', 0.02, 150.00),
            ('Insumo', '00001106', 'CAL HIDRATADA', 'Material', 'kg', 2.0, 1.00),
            ('Insumo', '00001379', 'CIMENTO PORTLAND CP II-32', 'Material', 'kg', 4.0, 0.75),
            ('Insumo', '88309', 'PEDREIRO COM ENCARGOS COMPLEMENTARES', 'Mão de Obra', 'H', 0.5, 30.00),
            ('Insumo', '88316', 'SERVENTE COM ENCARGOS COMPLEMENTARES', 'Mão de Obra', 'H', 0.35, 20.00),
        ]),
        ('1.2', '103324', 'ALVENARIA DE VEDAÇÃO DE BLOCO CERÂMICO 9X19X19 CM', 'm2', 100, [
            ('Insumo', '00007271', 'BLOCO CERÂMICO 9X19X19 CM', 'Material', 'UN', 25, 1.00),
            ('Composição Auxiliar', '87292', 'ARGAMASSA TRAÇO 1:2:8 PARA ASSENTAMENTO', 'SEDI - SERVIÇOS DIVERSOS', 'm3', 0.01, 500.00),
            ('Insumo', '88309', 'PEDREIRO COM ENCARGOS COMPLEMENTARES', 'Mão de Obra', 'H', 0.8, 30.00),
            ('Insumo', '88316', 'SERVENTE COM ENCARGOS COMPLEMENTARES', 'Mão de Obra', 'H', 0.3, 20.00),
        ]),
        ('2', 'PINTURA', None),
        ('2.1', '88489', 'PINTURA LÁTEX ACRÍLICA EM PAREDES, DUAS DEMÃOS', 'm2', 300, [
            ('Insumo', '00007356', 'TINTA LÁTEX ACRÍLICA', 'Material', 'L', 0.3, 20.00),
            ('Insumo', '88310', 'PINTOR COM ENCARGOS COMPLEMENTARES', 'Mão de Obra', 'H', 0.25, 32.00),
            ('Insumo', '88316', 'SERVENTE COM ENCARGOS COMPLEMENTARES', 'Mão de Obra', 'H', 0.1, 20.00),
        ]),
    ]
    ws.append([AVISO])
    ws.append(['OBRA:'])
    ws.append(['REFORMA DA ESCOLA MODELO'])
    ws.append(['TABELA SINAPI 10/2026 DESONERADA', None, None, None, None, None, None, None, 'BDI', bdi])
    ws.append([])
    ws.append(['Item', 'Código', 'Banco', 'Descrição', 'Tipo', 'Und', 'Quant.', 'Valor Unit', 'Valor Unit com BDI', 'Total'])
    total_geral = 0.0
    etapas = {}
    for s in servicos:
        if s[2] is None:
            etapa = s[0]
            ws.append([s[0], None, None, s[1]])
            linha_etapa = ws.max_row
            etapas[etapa] = linha_etapa
            continue
        numero, codigo, descricao, und, qtd, insumos = s
        custo = round(sum(round(c * p, 4) for *_, c, p in insumos), 2)
        com_bdi = round(custo * bdi, 2)
        total = round(qtd * com_bdi, 2)
        total_geral += total
        ws.append([numero, codigo, 'SINAPI', descricao, None, und, qtd, custo, com_bdi, total])
        ws.append(['Composição', codigo, 'SINAPI', descricao, None, und, 1, custo, None, custo])
        for tipo_linha, cod, desc, tipo, un, coef, preco in insumos:
            ws.append([tipo_linha, cod, 'SINAPI', desc, tipo, un, coef, preco, None, round(coef * preco, 4)])
        celula = ws.cell(etapas[numero.split('.')[0]], 10)
        celula.value = round((celula.value or 0) + total, 2)
    ws.append(['Total Geral', None, None, None, None, None, None, None, None, round(total_geral, 2)])

    cr = wb.create_sheet('Cronograma')
    cr.append([AVISO])
    cr.append(['CRONOGRAMA FÍSICO-FINANCEIRO'])
    cr.append(['ITEM', 'DESCRIÇÃO', '%', 'VALOR (R$)', 'MÊS 1', None, 'MÊS 2', None, 'TOTAL'])
    cr.append([None, None, None, None, '%', 'VALOR (R$)', '%', 'VALOR (R$)'])
    plano = {'1': (0.6, 0.4), '2': (0.0, 1.0)}
    nomes = {'1': 'ALVENARIA E REVESTIMENTO', '2': 'PINTURA'}
    meses = [0.0, 0.0]
    for etapa, (p1, p2) in plano.items():
        valor = ws.cell(etapas[etapa], 10).value
        v1, v2 = round(valor * p1, 2), round(valor - round(valor * p1, 2), 2)
        meses[0] += v1
        meses[1] += v2
        cr.append([etapa, nomes[etapa], round(valor / total_geral, 4), valor, p1, v1, p2, v2, valor])
    cr.append(['TOTAL GERAL', None, 1, round(total_geral, 2), None, round(meses[0], 2), None, round(meses[1], 2), round(total_geral, 2)])
    wb.save(DEST / 'TESTE_sinapi_analitico.xlsx')
    return round(total_geral, 2)


def propria():
    wb = Workbook()
    ws = wb.active
    ws.title = 'Planilha'
    ws.append(['CONSTRUTORA EXEMPLO - ' + AVISO])
    ws.append([])
    ws.append(['Nº', 'Serviço', 'Un', 'Qtde', 'Preço unitário', 'Valor'])
    linhas = [('1', 'SERVIÇOS INICIAIS'), ('1.1', 'Limpeza do terreno', 'm2', 500, 4.00), ('1.2', 'Locação da obra', 'm2', 120, 12.50),
              ('2', 'FUNDAÇÕES'), ('2.1', 'Escavação manual de valas', 'm3', 30, 60.00), ('2.2', 'Concreto magro', 'm3', 3, 700.00)]
    total = 0.0
    for l in linhas:
        if len(l) == 2:
            ws.append([l[0], l[1]])
        else:
            valor = round(l[3] * l[4], 2)
            total += valor
            ws.append([*l, valor])
    ws.append([None, 'TOTAL', None, None, None, round(total, 2)])
    wb.save(DEST / 'TESTE_planilha_propria.xlsx')
    return round(total, 2)


def empreitada():
    wb = Workbook()
    ws = wb.active
    ws.title = 'Contrato'
    ws.append(['CONTRATO DE EMPREITADA DE MÃO DE OBRA - ' + AVISO])
    ws.append(['OBRA:'])
    ws.append(['CASA MODELO'])
    ws.append([])
    ws.append(['ITEM', 'DESCRIÇÃO', 'UNID.', 'QUANT.', 'PREÇO UNIT.', 'TOTAL'])
    linhas = [('1', 'ALVENARIA'), ('1.1', 'Assentamento de alvenaria de bloco cerâmico', 'm2', 180, 25.00),
              ('1.2', 'Reboco interno', 'm2', 360, 18.00), ('2', 'PISOS'), ('2.1', 'Contrapiso', 'm2', 90, 15.00)]
    total = 0.0
    for l in linhas:
        if len(l) == 2:
            ws.append([l[0], l[1]])
        else:
            valor = round(l[3] * l[4], 2)
            total += valor
            ws.append([*l, valor])
    ws.append(['TOTAL GERAL', None, None, None, None, round(total, 2)])
    wb.save(DEST / 'TESTE_empreitada.xlsx')
    return round(total, 2)


if __name__ == '__main__':
    DEST.mkdir(parents=True, exist_ok=True)
    print('analítico', analitico())
    print('própria', propria())
    print('empreitada', empreitada())
