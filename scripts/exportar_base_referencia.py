"""Exporta a base SEINFRA/SINAPI do banco ibiapina (só leitura) para CSV, que o CanteiroPulse importa com
   php artisan canteiropulse:reference-import storage/app/reference

Etapa 2b. Usa a conexão da skill orc-pav-ibi (arquivo .env do ATUALIZADOR SINAPI; a senha nunca é impressa).
SINAPI: só a UF escolhida (padrão CE), para a base ficar pequena.

Uso: python scripts/exportar_base_referencia.py [pasta_saida] [UF]
"""
import csv, os, sys

os.environ.setdefault("IBIAPINA_ENV", "C:/ObraControl/ObraControl/OrçaCore/ATUALIZADOR SINAPI/1_PROGRAMA_PYTHON/.env")
sys.path.insert(0, os.path.expanduser("~/.claude/skills/orc-pav-ibi/scripts"))
from orc_pav import conectar  # noqa: E402

OUT = sys.argv[1] if len(sys.argv) > 1 else os.path.join(os.path.dirname(__file__), "..", "storage", "app", "reference")
UF = (sys.argv[2] if len(sys.argv) > 2 else "CE").upper()
SEINFRA = [("onerada", "onerado_28"), ("desonerada", "desonerado_28_1")]
SINAPI = [("onerada", "onerado_10_2026"), ("desonerada", "desonerado_10_2026")]

os.makedirs(OUT, exist_ok=True)
con = conectar()
cur = con.cursor()
comps = csv.writer(open(os.path.join(OUT, "compositions.csv"), "w", newline="", encoding="utf-8"))
items = csv.writer(open(os.path.join(OUT, "items.csv"), "w", newline="", encoding="utf-8"))
comps.writerow(["source", "version", "regime", "code", "description", "unit", "cost"])
items.writerow(["source", "version", "regime", "composition", "position", "kind", "category", "code", "description", "unit", "coefficient", "unit_price"])
total_c = total_i = 0

for regime, suffix in SEINFRA:
    cur.execute(f"select versao, codigo_composicao, descricao, unidade, custo from seinfra.composicoes_{suffix}")
    for versao, code, desc, unit, cost in cur.fetchall():
        comps.writerow(["SEINFRA", versao, regime, code, desc, unit, cost]); total_c += 1
    cur.execute(f"""select versao, codigo_composicao, ordem, tipo_item, secao, codigo_item, descricao, unidade, coeficiente, preco_unitario
                    from seinfra.analitico_{suffix} order by codigo_composicao, ordem""")
    for row in cur.fetchall():
        items.writerow(["SEINFRA", row[0], regime, *row[1:]]); total_i += 1

for regime, suffix in SINAPI:
    cur.execute(f"select to_char(referencia, 'YYYY-MM'), codigo_composicao, descricao, unidade, custo from sinapi.composicoes_{suffix} where uf = %s", (UF,))
    for versao, code, desc, unit, cost in cur.fetchall():
        comps.writerow(["SINAPI", versao, regime, code, desc, unit, cost]); total_c += 1
    # Preço do item: insumo (tabela de insumos da UF) ou composição auxiliar (custo da composição na UF)
    cur.execute(f"""select to_char(a.referencia, 'YYYY-MM'), a.codigo_composicao, a.ordem, a.tipo_item,
                           case when a.tipo_item = 'INSUMO' then i.classificacao else 'COMPOSICAO' end,
                           a.codigo_item, a.descricao, a.unidade, a.coeficiente,
                           case when a.tipo_item = 'INSUMO' then i.preco else c.custo end
                    from sinapi.analitico_{suffix} a
                    left join sinapi.insumos_{suffix} i on a.tipo_item = 'INSUMO' and i.codigo_insumo = a.codigo_item and i.uf = %s
                    left join sinapi.composicoes_{suffix} c on a.tipo_item = 'COMPOSICAO' and c.codigo_composicao = a.codigo_item and c.uf = %s
                    order by a.codigo_composicao, a.ordem""", (UF, UF))
    for row in cur.fetchall():
        items.writerow(["SINAPI", row[0], regime, *row[1:]]); total_i += 1

print(f"{total_c} composições e {total_i} itens gravados em {os.path.abspath(OUT)}")
