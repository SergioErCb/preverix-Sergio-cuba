from __future__ import annotations

import os
from datetime import date, datetime
from pathlib import Path
from typing import Any

import mysql.connector
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP


ROOT = Path(__file__).resolve().parent.parent
load_dotenv(ROOT / ".env", override=False)

mcp = FastMCP("PREVERIX — consulta de solo lectura")


def _connection() -> mysql.connector.MySQLConnection:
    required = ("MCP_DB_HOST", "MCP_DB_NAME", "MCP_DB_USER", "MCP_DB_PASSWORD")
    missing = [name for name in required if not os.getenv(name)]
    if missing:
        raise RuntimeError("Faltan variables MCP en .env: " + ", ".join(missing))

    return mysql.connector.connect(
        host=os.environ["MCP_DB_HOST"],
        port=int(os.getenv("MCP_DB_PORT", "3306")),
        database=os.environ["MCP_DB_NAME"],
        user=os.environ["MCP_DB_USER"],
        password=os.environ["MCP_DB_PASSWORD"],
        autocommit=False,
        connection_timeout=10,
    )


def _query(sql: str, values: tuple[Any, ...]) -> list[dict[str, Any]]:
    connection = _connection()
    try:
        cursor = connection.cursor(dictionary=True)
        try:
            cursor.execute("START TRANSACTION READ ONLY")
            cursor.execute(sql, values)
            rows = cursor.fetchall()
            return [
                {
                    key: value.isoformat() if isinstance(value, (date, datetime)) else value
                    for key, value in row.items()
                }
                for row in rows
            ]
        finally:
            cursor.close()
            connection.rollback()
    finally:
        connection.close()


@mcp.tool()
def buscar_cargos(
    familia: str = "",
    nivel: str = "",
    solo_sin_titular: bool = False,
) -> list[dict[str, Any]]:
    """Busca cargos por familia/nivel y opcionalmente devuelve solo cargos sin titulares."""
    clauses: list[str] = []
    values: list[Any] = []

    if familia.strip():
        clauses.append("c.familia = %s")
        values.append(familia.strip())
    if nivel.strip():
        clauses.append("c.nivel = %s")
        values.append(nivel.strip())

    where = "" if not clauses else "WHERE " + " AND ".join(clauses)
    having = "HAVING COUNT(DISTINCT v.id) = 0" if solo_sin_titular else ""
    sql = f"""
        SELECT
            CASE WHEN c.titulo_original LIKE 'DEMO-% | %' THEN SUBSTRING_INDEX(c.titulo_original, ' | ', 1) ELSE CONCAT('CARGO-ID-', c.id) END AS codigo,
            CASE WHEN c.titulo_original LIKE 'DEMO-% | %' THEN SUBSTRING(c.titulo_original, LOCATE(' | ', c.titulo_original) + 3) ELSE c.titulo_original END AS titulo_original,
            c.idioma,
            c.traduccion,
            c.familia,
            c.nivel,
            COALESCE(
                GROUP_CONCAT(DISTINCT a.estado_evidencia ORDER BY a.estado_evidencia SEPARATOR ' | '),
                'Sin afirmaciones'
            ) AS estado_evidencia
        FROM cargo c
        LEFT JOIN vinculo v
            ON v.cargo_id = c.id
           AND v.organizacion_id = c.organizacion_id
           AND (v.fecha_fin IS NULL OR v.fecha_fin >= CURRENT_DATE())
           AND (v.fecha_inicio IS NULL OR v.fecha_inicio <= CURRENT_DATE())
        LEFT JOIN afirmacion a
            ON a.sujeto_tipo = 'cargo'
           AND a.sujeto_id = c.id
           AND a.es_historico = 0
        {where}
        GROUP BY c.id, c.titulo_original, c.idioma, c.traduccion, c.familia, c.nivel
        {having}
        ORDER BY c.titulo_original
        LIMIT 100
    """

    return _query(sql, tuple(values))


@mcp.tool()
def ver_afirmaciones(codigo: str) -> list[dict[str, Any]]:
    """Consulta afirmaciones, estados, vigencia, fuentes y fechas por código de cargo o persona."""
    code = codigo.strip()
    if not code:
        raise ValueError("El código del cargo o persona no puede estar vacío.")

    sql = """
        SELECT
            a.sujeto_tipo,
            a.sujeto_id,
            a.atributo,
            a.valor,
            a.texto_literal,
            m.idioma, m.traduccion_es, m.es_inferencia, m.es_vacante,
            a.estado_evidencia,
            a.vigencia,
            a.version,
            a.es_historico,
            f.codigo_demo AS codigo_fuente,
            f.url_o_documento AS fuente,
            f.tipo_fuente,
            f.fecha_consulta,
            f.fecha_dato
        FROM afirmacion a
        INNER JOIN fuente f ON f.id = a.fuente_id
        LEFT JOIN afirmacion_extraccion_meta m ON m.afirmacion_id = a.id
        LEFT JOIN cargo c
            ON a.sujeto_tipo = 'cargo'
           AND a.sujeto_id = c.id
        LEFT JOIN persona p
            ON a.sujeto_tipo = 'persona'
           AND a.sujeto_id = p.id
        WHERE (
            a.sujeto_tipo = 'cargo'
            AND (
                c.titulo_original = %s
                OR SUBSTRING_INDEX(c.titulo_original, ' | ', 1) = %s
                OR CONCAT('CARGO-ID-', c.id) = %s
            )
        ) OR (
            a.sujeto_tipo = 'persona'
            AND p.identificador = %s
        )
        ORDER BY a.clave_logica, a.version
        LIMIT 200
    """

    return _query(sql, (code, code, code, code))


if __name__ == "__main__":
    mcp.run(transport="stdio")
