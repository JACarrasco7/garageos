#!/usr/bin/env python3
"""
Lee la plantilla Excel de importacion y exporta toda la info a JSON.

Uso:
    py scripts/read_import_template.py [ruta_al_excel]

Por defecto busca:
    C:\\Users\\jacar\\Downloads\\Plantilla_Importacion_Vehiculos.xlsx
    (o cualquiera con "(1)" / "(2)" en el nombre)

Salida: stdout JSON con todas las hojas, celdas con valor, comentarios y tablas.
"""

import json
import sys
from pathlib import Path
from typing import Any

# Forzar UTF-8 en Windows para que no se queje con cp1252
try:
    sys.stdout.reconfigure(encoding="utf-8")
    sys.stderr.reconfigure(encoding="utf-8")
except Exception:
    pass

try:
    import openpyxl
except ImportError:
    print("ERROR: instala openpyxl -> py -m pip install openpyxl", file=sys.stderr)
    sys.exit(1)


def find_default_excel() -> Path:
    downloads = Path.home() / "Downloads"
    candidates = sorted(downloads.glob("Plantilla_Importacion_Vehiculos*.xlsx"))
    if not candidates:
        raise FileNotFoundError("No se encontro Plantilla_Importacion_Vehiculos*.xlsx en Downloads")
    return candidates[-1]  # el mas reciente


def serialize_cell(c) -> dict[str, Any]:
    out: dict[str, Any] = {"coord": c.coordinate, "value": c.value}
    if c.comment:
        out["comment"] = c.comment.text
    if c.hyperlink:
        out["hyperlink"] = str(c.hyperlink.target or "")
    if c.data_type:
        out["type"] = c.data_type
    return out


def dump_worksheet(ws) -> dict[str, Any]:
    rows: list[list[dict[str, Any]]] = []
    formulas: list[str] = []
    for row in ws.iter_rows(values_only=False):
        row_data: list[dict[str, Any]] = []
        for cell in row:
            if cell.value is not None:
                row_data.append(serialize_cell(cell))
                if isinstance(cell.value, str) and cell.value.startswith("="):
                    formulas.append(f"{cell.coordinate}: {cell.value}")
        if row_data:
            rows.append(row_data)
    return {
        "name": ws.title,
        "dims": ws.dimensions,
        "max_row": ws.max_row,
        "max_col": ws.max_column,
        "cells": rows,
        "formulas": formulas,
    }


def main() -> int:
    if len(sys.argv) > 1:
        path = Path(sys.argv[1])
    else:
        path = find_default_excel()

    if not path.exists():
        print(f"ERROR: no existe {path}", file=sys.stderr)
        return 1

    wb = openpyxl.load_workbook(path, data_only=False)
    payload = {
        "source": str(path),
        "sheet_count": len(wb.sheetnames),
        "sheets": {sn: dump_worksheet(wb[sn]) for sn in wb.sheetnames},
    }
    print(json.dumps(payload, ensure_ascii=False, indent=2, default=str))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())