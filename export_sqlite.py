import sqlite3

conn = sqlite3.connect('anzmtt-prod-backup.sqlite')
cur = conn.cursor()

# Skip internal SQLite and Laravel migration/session/cache tables
skip_tables = {'sqlite_sequence', 'migrations',
               'sessions', 'cache', 'cache_locks'}

cur.execute("SELECT name FROM sqlite_master WHERE type='table';")
tables = [row[0] for row in cur.fetchall() if row[0] not in skip_tables]

with open('mysql_data.sql', 'w', encoding='utf-8') as f:
    f.write("SET FOREIGN_KEY_CHECKS=0;\n\n")
    for table in tables:
        cur.execute(f'SELECT * FROM "{table}"')
        rows = cur.fetchall()
        if not rows:
            continue

        col_names = [desc[0] for desc in cur.description]
        cols_sql = ", ".join(f"`{c}`" for c in col_names)

        for row in rows:
            vals = []
            for v in row:
                if v is None:
                    vals.append("NULL")
                elif isinstance(v, (int, float)):
                    vals.append(str(v))
                elif isinstance(v, bytes):
                    vals.append("X'" + v.hex() + "'")
                else:
                    escaped = str(v).replace("\\", "\\\\").replace(
                        "'", "\\'").replace("\n", "\\n").replace("\r", "\\r")
                    vals.append(f"'{escaped}'")
            f.write(
                f"INSERT INTO `{table}` ({cols_sql}) VALUES ({', '.join(vals)});\n")
        f.write("\n")
    f.write("SET FOREIGN_KEY_CHECKS=1;\n")

conn.close()
print("Exported mysql_data.sql successfully.")
