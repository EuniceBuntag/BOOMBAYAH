"""
File: database/erd/generate_erd.py
Builds the ERD (PNG + PDF + DOT) straight from the live MySQL schema, so the
diagram always matches database/schema.sql.

  pip install pymysql      (and install Graphviz: https://graphviz.org/download/)
  python database/erd/generate_erd.py
"""
import os
import subprocess
import pymysql

HERE = os.path.dirname(os.path.abspath(__file__))
conn = pymysql.connect(host=os.environ.get("DB_HOST", "127.0.0.1"), user=os.environ.get("DB_USER", "root"),
                       password=os.environ.get("DB_PASS", ""), database="information_schema")
cur = conn.cursor()
DB = "isdadiretso"
cur.execute("SELECT table_name FROM tables WHERE table_schema=%s ORDER BY table_name", (DB,))
tables = [r[0] for r in cur.fetchall()]
cur.execute("""SELECT table_name, column_name, column_type, column_key, is_nullable FROM columns
               WHERE table_schema=%s ORDER BY table_name, ordinal_position""", (DB,))
cols = {}
for t, c, typ, key, nul in cur.fetchall():
    cols.setdefault(t, []).append((c, typ, key, nul))
cur.execute("""SELECT k.table_name, k.column_name, k.referenced_table_name, k.referenced_column_name
               FROM key_column_usage k WHERE k.table_schema=%s AND k.referenced_table_name IS NOT NULL""", (DB,))
fks = cur.fetchall()
fkcols = {(t, c) for t, c, _, _ in fks}
cur.execute("""SELECT table_name, column_name FROM statistics WHERE table_schema=%s AND non_unique=0 AND index_name<>'PRIMARY'
               AND seq_in_index=1 AND table_name IN (SELECT table_name FROM statistics s2 WHERE s2.table_schema=%s
               GROUP BY s2.table_name, s2.index_name HAVING COUNT(*)=1)""", (DB, DB))
unique = {(t, c) for t, c in cur.fetchall()}

GROUPS = {
    "Accounts & roles": ["roles", "users", "consumer_profiles", "seller_profiles", "delivery_personnel", "api_tokens", "remember_tokens", "login_attempts"],
    "Catalog": ["categories", "products", "product_images", "product_availability", "reviews"],
    "Ordering": ["carts", "cart_items", "orders", "order_items", "order_status_history", "payments", "delivery_details"],
    "Communication & admin": ["notifications", "support_requests", "support_messages", "audit_logs", "system_settings"],
}
COLORS = {"Accounts & roles": "#0d4f80", "Catalog": "#0f9488", "Ordering": "#e8553a", "Communication & admin": "#6b5bb5"}


EDGE = {"users": "#0d4f80", "orders": "#e8553a", "products": "#0f9488", "product_availability": "#14a89a",
        "delivery_personnel": "#6b5bb5", "support_requests": "#6b5bb5", "carts": "#e8553a", "categories": "#0f9488", "roles": "#0d4f80"}


def short(typ):
    typ = typ.replace(" unsigned", "")
    if typ.startswith("enum("):
        return "enum"
    return typ


lines = ['digraph ERD {', 'graph [rankdir=LR, newrank=true, splines=true, concentrate=false, nodesep=0.35, ranksep=1.6, fontname="Helvetica", bgcolor="white", pad=0.4,'
         ' label="IsdaDiretso - Entity Relationship Diagram (generated from database isdadiretso)", labelloc=t, fontsize=22];',
         'node [shape=plain, fontname="Helvetica"];', 'edge [color="#5b6b7b", arrowsize=0.7, fontname="Helvetica", fontsize=9];']
for gi, (gname, gtables) in enumerate(GROUPS.items()):
    lines.append(f'subgraph cluster_{gi} {{ label="{gname}"; fontsize=16; style="rounded,dashed"; color="{COLORS[gname]}"; fontcolor="{COLORS[gname]}";')
    for t in gtables:
        if t not in cols:
            continue
        rows = []
        for c, typ, key, nul in cols[t]:
            tag = "PK" if key == "PRI" else ("FK" if (t, c) in fkcols else ("UQ" if (t, c) in unique else ""))
            style = ' bgcolor="#fff6e5"' if tag == "PK" else (' bgcolor="#eef6fb"' if tag == "FK" else "")
            name = f"<b>{c}</b>" if tag == "PK" else c
            null = "" if nul == "NO" else " ?"
            rows.append(f'<tr><td align="left" port="{c}"{style}>{('<font point-size="10">' + tag + '</font>') if tag else ' '}</td><td align="left"{style}>{name}</td>'
                        f'<td align="left"{style}><font color="#637487" point-size="10">{short(typ)}{null}</font></td></tr>')
        lines.append(f'"{t}" [label=<<table border="0" cellborder="1" cellspacing="0" cellpadding="4">'
                     f'<tr><td colspan="3" bgcolor="{COLORS[gname]}"><font color="white"><b>{t}</b></font></td></tr>{"".join(rows)}</table>>];')
    lines.append('}')
for t, c, rt, rc in fks:
    lines.append(f'"{t}":"{c}":w -> "{rt}":"{rc}":e [arrowhead=tee, arrowtail=crow, dir=both, color="{EDGE.get(rt, "#7a8a99")}"];')
lines.append('}')
dot = "\n".join(lines)
open(os.path.join(HERE, "erd.dot"), "w").write(dot)
for fmt in ("png", "pdf", "svg"):
    subprocess.run(["dot", f"-T{fmt}", "-Gdpi=110" if fmt == "png" else "-Gdpi=72", os.path.join(HERE, "erd.dot"),
                    "-o", os.path.join(HERE, f"isdadiretso_erd.{fmt}")], check=True)
print("ERD written to database/erd/ (", len(tables), "tables,", len(fks), "foreign keys )")
