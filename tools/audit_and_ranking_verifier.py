#!/usr/bin/env python3
# ============================================================================
# RETO IGUANA ITNN (2027) — AUDITOR FORENSE Y VERIFICADOR INDEPENDIENTE DE RANKING
# Ruta destino repo: tools/audit_and_ranking_verifier.py
# Garantía: Transacción REPEATABLE READ + READ ONLY (cero escrituras en BD)
# Soporta pymysql / mysql-connector-python y fallback nativo a mysql.exe (stdlib)
# ============================================================================

from __future__ import annotations

import argparse
import csv
import io
import json
import os
import shutil
import subprocess
import sys
from collections import defaultdict
from dataclasses import dataclass
from typing import Any, Dict, List, Optional, Tuple

try:
    import pymysql  # type: ignore
except ImportError:
    pymysql = None

try:
    import mysql.connector as mysql_connector  # type: ignore
except ImportError:
    mysql_connector = None


@dataclass
class AuditCheckResult:
    code: str
    description: str
    anomalies: int
    passed: bool


class ReadOnlyDatabaseClient:
    """Cliente de solo lectura (REPEATABLE READ + READ ONLY) con fallback nativo mysql CLI."""

    def __init__(self, host: str, port: int, user: str, password: str, database: str) -> None:
        self.host = host
        self.port = port
        self.user = user
        self.password = password
        self.database = database
        self.driver = "cli"
        self._conn: Any = None
        self._mysql_bin = self._resolve_mysql_binary()

        if pymysql is not None:
            self._conn = pymysql.connect(
                host=host,
                port=port,
                user=user,
                password=password,
                database=database,
                charset="utf8mb4",
                autocommit=False,
                cursorclass=pymysql.cursors.DictCursor,
            )
            self.driver = "pymysql"
            with self._conn.cursor() as cur:
                cur.execute("SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ")
                cur.execute("SET SESSION TRANSACTION READ ONLY")
                cur.execute("START TRANSACTION READ ONLY")
        elif mysql_connector is not None:
            self._conn = mysql_connector.connect(
                host=host,
                port=port,
                user=user,
                password=password,
                database=database,
                autocommit=False,
            )
            self.driver = "mysql-connector-python"
            cur = self._conn.cursor()
            cur.execute("SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ")
            cur.execute("SET SESSION TRANSACTION READ ONLY")
            cur.execute("START TRANSACTION READ ONLY")
            cur.close()
        else:
            if not self._mysql_bin:
                raise RuntimeError(
                    "No se encontró pymysql, mysql-connector-python ni binario mysql.exe en el sistema."
                )
            self.driver = f"mysql-cli ({self._mysql_bin})"

    @staticmethod
    def _resolve_mysql_binary() -> Optional[str]:
        candidates = [
            os.getenv("MYSQL_BIN", ""),
            shutil.which("mysql") or "",
            r"C:\xampp\mysql\bin\mysql.exe",
            "/usr/bin/mysql",
        ]
        for cand in candidates:
            if cand and os.path.isfile(cand):
                return cand
        return None

    @staticmethod
    def _escape_sql_literal(value: str) -> str:
        return "'" + value.replace("\\", "\\\\").replace("'", "''") + "'"

    def query_rows(self, sql: str, params: Tuple[str, ...] = ()) -> List[Dict[str, Any]]:
        if self._conn is not None:
            if self.driver == "pymysql":
                with self._conn.cursor() as cur:
                    cur.execute(sql, params)
                    return list(cur.fetchall())
            cur = self._conn.cursor(dictionary=True)
            cur.execute(sql, params)
            rows = list(cur.fetchall())
            cur.close()
            return rows

        # Fallback stdlib usando mysql.exe en transacción REPEATABLE READ + READ ONLY
        formatted_sql = sql
        for p in params:
            formatted_sql = formatted_sql.replace("%s", self._escape_sql_literal(str(p)), 1)

        full_sql = (
            "SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ; "
            "SET SESSION TRANSACTION READ ONLY; "
            "START TRANSACTION READ ONLY; "
            f"{formatted_sql}; "
            "ROLLBACK;"
        )

        cmd = [
            self._mysql_bin,  # type: ignore[list-item]
            f"--host={self.host}",
            f"--port={self.port}",
            f"--user={self.user}",
            "--batch",
            "--default-character-set=utf8mb4",
            self.database,
            "-e",
            full_sql,
        ]
        if self.password:
            cmd.insert(4, f"--password={self.password}")

        proc = subprocess.run(cmd, capture_output=True, text=True, encoding="utf-8", check=False)
        if proc.returncode != 0:
            raise RuntimeError(f"Error ejecutando consulta READ ONLY vía mysql CLI: {proc.stderr.strip()}")

        stdout = proc.stdout.strip()
        if not stdout:
            return []

        reader = csv.DictReader(io.StringIO(stdout), delimiter="\t")
        return [dict(row) for row in reader]

    def query_scalar_int(self, sql: str, params: Tuple[str, ...] = ()) -> int:
        rows = self.query_rows(sql, params)
        if not rows:
            return 0
        first_val = next(iter(rows[0].values()))
        return int(first_val) if first_val is not None and str(first_val) != "NULL" else 0

    def close(self) -> None:
        if self._conn is not None:
            try:
                self._conn.rollback()
            finally:
                self._conn.close()


def run_seven_forensic_checks(client: ReadOnlyDatabaseClient, convocatoria: str) -> List[AuditCheckResult]:
    checks = [
        (
            "FOR-01",
            "Cero respuestas duplicadas por (folio_examen, clave_reactivo)",
            """
            SELECT COUNT(*) AS cnt FROM (
                SELECT ra.folio_examen, ra.clave_reactivo
                FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos h ON h.folio_examen = ra.folio_examen
                WHERE h.codigo_convocatoria = %s
                GROUP BY ra.folio_examen, ra.clave_reactivo
                HAVING COUNT(*) > 1
            ) t
            """,
            (convocatoria,),
        ),
        (
            "FOR-02",
            "Cero reactivos asignados del mismo plantel de origen (PLT-02)",
            """
            SELECT COUNT(*) AS cnt
            FROM examenes_reactivos er
            INNER JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo
            INNER JOIN examenes_hechos h ON h.folio_examen = er.folio_examen
            WHERE h.codigo_convocatoria = %s
              AND r.clave_plantel_autor = h.clave_plantel
            """,
            (convocatoria,),
        ),
        (
            "FOR-03",
            "Cero respuestas registradas después de fecha_finalizacion (USR-06)",
            """
            SELECT COUNT(*) AS cnt
            FROM respuestas_alumnos ra
            INNER JOIN examenes_hechos h ON h.folio_examen = ra.folio_examen
            WHERE h.codigo_convocatoria = %s
              AND h.fecha_finalizacion IS NOT NULL
              AND ra.fecha_registro > h.fecha_finalizacion
            """,
            (convocatoria,),
        ),
        (
            "FOR-04",
            "Cero contaminación de datos es_sandbox = 1 en ranking productivo (ING-04)",
            """
            SELECT COUNT(*) AS cnt
            FROM ranking_snapshots rs
            INNER JOIN convocatorias c ON c.codigo_convocatoria = rs.codigo_convocatoria
            WHERE rs.codigo_convocatoria = %s
              AND c.es_sandbox = 1
            """,
            (convocatoria,),
        ),
        (
            "FOR-05",
            "Cero conflictos de interés evaluador-plantel en apelaciones (PLT-05)",
            """
            SELECT COUNT(*) AS cnt
            FROM evaluacion_apelaciones ap
            WHERE ap.codigo_convocatoria = %s
              AND ap.clave_plantel_evaluador IS NOT NULL
              AND ap.clave_plantel_evaluador = ap.clave_plantel_alumno
            """,
            (convocatoria,),
        ),
        (
            "FOR-06",
            "Cero apelaciones abiertas en convocatoria consolidada (RNK-01)",
            """
            SELECT COUNT(*) AS cnt
            FROM evaluacion_apelaciones ap
            WHERE ap.codigo_convocatoria = %s
              AND ap.codigo_estado IN ('ABIERTA', 'EN_REVISION')
            """,
            (convocatoria,),
        ),
        (
            "FOR-07",
            "Cero duplicados en Libro Maestro de reconocimientos (v3.4 + legado)",
            """
            SELECT (
                SELECT COUNT(*) FROM (
                    SELECT h.codigo_libro, h.numero_hoja, e.numero_registro_en_hoja
                    FROM doc_emisiones_reconocimientos e
                    INNER JOIN doc_libro_maestro_hojas h ON h.id = e.hoja_id
                    WHERE e.codigo_convocatoria = %s
                    GROUP BY h.codigo_libro, h.numero_hoja, e.numero_registro_en_hoja
                    HAVING COUNT(*) > 1
                ) t1
            ) + (
                SELECT COUNT(*) FROM (
                    SELECT numero_libro, numero_hoja, numero_registro_hoja
                    FROM documentos_expedidos
                    WHERE codigo_convocatoria = %s
                    GROUP BY numero_libro, numero_hoja, numero_registro_hoja
                    HAVING COUNT(*) > 1
                ) t2
            ) AS cnt
            """,
            (convocatoria, convocatoria),
        ),
    ]

    results: List[AuditCheckResult] = []
    for code, desc, sql, params in checks:
        count = client.query_scalar_int(sql, params)
        results.append(AuditCheckResult(code=code, description=desc, anomalies=count, passed=(count == 0)))
    return results


def _ranking_sort_key(row: Dict[str, Any]) -> Tuple[float, int, int, str]:
    return (
        -round(float(row["puntaje_ponderado"]), 4),
        -int(row["aciertos_alta_complejidad"]),
        int(row["tiempo_efectivo_ms"]),
        str(row["participante_curp"]),
    )


def recompute_and_reconcile_rankings(
    client: ReadOnlyDatabaseClient,
    convocatoria: str,
    umbral_minimo_plantel: int = 10,
) -> Tuple[bool, Dict[str, Any]]:
    raw_eval = client.query_rows(
        """
        SELECT participante_curp, clave_plantel, codigo_subsistema, codigo_eje,
               puntaje_ponderado, aciertos_alta_complejidad, tiempo_efectivo_ms
        FROM vw_resultados_evaluacion_consolidables
        WHERE codigo_convocatoria = %s AND es_sandbox = 0
        """,
        (convocatoria,),
    )

    sql_snap = client.query_rows(
        """
        SELECT codigo_nivel, participante_curp, clave_plantel, codigo_subsistema, codigo_eje,
               posicion, puntaje_ponderado, medalla
        FROM vw_ranking_snapshot_detalle
        WHERE codigo_convocatoria = %s
        ORDER BY codigo_nivel ASC, posicion ASC
        """,
        (convocatoria,),
    )

    if not raw_eval:
        return False, {"error": "Sin registros evaluables para conciliación."}

    # Agregar por participante para niveles GENERAL_ESTATAL, PLANTEL, SUBSISTEMA y MEDALLERO
    by_participant: Dict[Tuple[str, str, str], Dict[str, Any]] = {}
    by_eje: Dict[Tuple[str, str, str, str], Dict[str, Any]] = {}

    for r in raw_eval:
        curp = str(r["participante_curp"])
        plantel = str(r["clave_plantel"])
        subsistema = str(r["codigo_subsistema"])
        eje = str(r["codigo_eje"])
        puntaje = float(r["puntaje_ponderado"])
        alta = int(r["aciertos_alta_complejidad"])
        tiempo = int(r["tiempo_efectivo_ms"])

        key_p = (curp, plantel, subsistema)
        if key_p not in by_participant:
            by_participant[key_p] = {
                "participante_curp": curp,
                "clave_plantel": plantel,
                "codigo_subsistema": subsistema,
                "puntajes": [],
                "aciertos_alta_complejidad": 0,
                "tiempo_efectivo_ms": 0,
            }
        by_participant[key_p]["puntajes"].append(puntaje)
        by_participant[key_p]["aciertos_alta_complejidad"] += alta
        by_participant[key_p]["tiempo_efectivo_ms"] += tiempo

        key_e = (curp, plantel, subsistema, eje)
        if key_e not in by_eje:
            by_eje[key_e] = {
                "participante_curp": curp,
                "clave_plantel": plantel,
                "codigo_subsistema": subsistema,
                "codigo_eje": eje,
                "puntajes": [],
                "aciertos_alta_complejidad": 0,
                "tiempo_efectivo_ms": 0,
            }
        by_eje[key_e]["puntajes"].append(puntaje)
        by_eje[key_e]["aciertos_alta_complejidad"] += alta
        by_eje[key_e]["tiempo_efectivo_ms"] += tiempo

    participants: List[Dict[str, Any]] = []
    for item in by_participant.values():
        item["puntaje_ponderado"] = round(sum(item["puntajes"]) / len(item["puntajes"]), 4)
        participants.append(item)

    eje_rows: List[Dict[str, Any]] = []
    for item in by_eje.values():
        item["puntaje_ponderado"] = round(sum(item["puntajes"]) / len(item["puntajes"]), 4)
        eje_rows.append(item)

    # Construir los 5 niveles independientemente en Python
    py_expected: Dict[Tuple[str, str, str], Tuple[int, float]] = {}

    # 1. GENERAL_ESTATAL
    general_sorted = sorted(participants, key=_ranking_sort_key)
    for pos, row in enumerate(general_sorted, start=1):
        py_expected[("GENERAL_ESTATAL", row["participante_curp"], "")] = (pos, row["puntaje_ponderado"])
        if pos <= 3:
            py_expected[("MEDALLERO", row["participante_curp"], "")] = (pos, row["puntaje_ponderado"])

    # 2. PLANTEL
    grouped_plantel: Dict[str, List[Dict[str, Any]]] = defaultdict(list)
    for row in participants:
        grouped_plantel[row["clave_plantel"]].append(row)
    for plantel, items in grouped_plantel.items():
        for pos, row in enumerate(sorted(items, key=_ranking_sort_key), start=1):
            py_expected[("PLANTEL", row["participante_curp"], "")] = (pos, row["puntaje_ponderado"])

    # 3. SUBSISTEMA
    grouped_sub: Dict[str, List[Dict[str, Any]]] = defaultdict(list)
    for row in participants:
        grouped_sub[row["codigo_subsistema"]].append(row)
    for sub, items in grouped_sub.items():
        for pos, row in enumerate(sorted(items, key=_ranking_sort_key), start=1):
            py_expected[("SUBSISTEMA", row["participante_curp"], "")] = (pos, row["puntaje_ponderado"])

    # 4. EJE_ESTATAL
    grouped_eje: Dict[str, List[Dict[str, Any]]] = defaultdict(list)
    for row in eje_rows:
        grouped_eje[row["codigo_eje"]].append(row)
    for eje, items in grouped_eje.items():
        for pos, row in enumerate(sorted(items, key=_ranking_sort_key), start=1):
            py_expected[("EJE_ESTATAL", row["participante_curp"], eje)] = (pos, row["puntaje_ponderado"])

    sql_map: Dict[Tuple[str, str, str], Tuple[int, float]] = {}
    for row in sql_snap:
        nivel = str(row["codigo_nivel"])
        curp = str(row["participante_curp"])
        eje_val = "" if row.get("codigo_eje") in (None, "", "NULL") else str(row["codigo_eje"])
        sql_map[(nivel, curp, eje_val)] = (int(row["posicion"]), round(float(row["puntaje_ponderado"]), 4))

    all_keys = set(py_expected.keys()) | set(sql_map.keys())
    mismatches = 0
    for key in all_keys:
        py_val = py_expected.get(key)
        sql_val = sql_map.get(key)
        if py_val is None or sql_val is None:
            mismatches += 1
        elif py_val[0] != sql_val[0] or abs(py_val[1] - sql_val[1]) > 1e-4:
            mismatches += 1

    # Mejor plantel elegible (umbral >= umbral_minimo_plantel)
    plantel_stats = [
        (plantel, len(items), sum(x["puntaje_ponderado"] for x in items) / len(items))
        for plantel, items in grouped_plantel.items()
    ]
    elegibles = sorted(
        [p for p in plantel_stats if p[1] >= umbral_minimo_plantel],
        key=lambda x: (-x[2], -x[1], x[0]),
    )

    reconciled = mismatches == 0
    summary = {
        "total_evaluados": len(general_sorted),
        "total_filas_conciliadas": len(py_expected),
        "niveles_verificados": 5,
        "discrepancias_mysql_vs_python": mismatches,
        "conciliacion_pct": 100.0 if reconciled else round((1 - mismatches / max(len(all_keys), 1)) * 100.0, 2),
        "campeon_personal_global": general_sorted[0]["participante_curp"],
        "mejor_plantel_elegible": elegibles[0][0] if elegibles else None,
        "planteles_excluidos_por_umbral": sum(1 for p in plantel_stats if p[1] < umbral_minimo_plantel),
    }
    return reconciled, summary


def main() -> int:
    parser = argparse.ArgumentParser(
        description="Auditor Forense (7 controles) y Verificador Independiente de Ranking MySQL vs Python."
    )
    parser.add_argument(
        "--convocatoria",
        default=os.getenv("CONVOCATORIA_ID", "CONV2027"),
        help="Código de convocatoria a auditar (default: env CONVOCATORIA_ID o CONV2027).",
    )
    parser.add_argument(
        "--umbral-plantel",
        type=int,
        default=int(os.getenv("UMBRAL_MINIMO_PLANTEL", "10")),
        help="Umbral mínimo de alumnos por plantel elegible (default: 10).",
    )
    args = parser.parse_args()

    client = ReadOnlyDatabaseClient(
        host=os.getenv("DB_HOST", "127.0.0.1"),
        port=int(os.getenv("DB_PORT", "3306")),
        user=os.getenv("DB_AUDIT_USER", os.getenv("DB_USERNAME", "root")),
        password=os.getenv("DB_AUDIT_PASSWORD", os.getenv("DB_PASSWORD", "")),
        database=os.getenv("DB_DATABASE", "reto_iguanas_v2"),
    )

    try:
        checks = run_seven_forensic_checks(client, args.convocatoria)
        reconciled, summary = recompute_and_reconcile_rankings(
            client, args.convocatoria, umbral_minimo_plantel=args.umbral_plantel
        )
        all_forensic_ok = all(c.passed for c in checks)
        verdict = "GO" if (all_forensic_ok and reconciled) else "NO-GO"

        report = {
            "codigo_convocatoria": args.convocatoria,
            "driver_readonly": client.driver,
            "veredicto": verdict,
            "controles_forenses_total": len(checks),
            "controles_forenses_aprobados": sum(1 for c in checks if c.passed),
            "controles_forenses": [c.__dict__ for c in checks],
            "conciliacion_ranking": summary,
        }
        print(json.dumps(report, indent=2, ensure_ascii=False))
        return 0 if verdict == "GO" else 1
    finally:
        client.close()


if __name__ == "__main__":
    sys.exit(main())
