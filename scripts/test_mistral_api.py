#!/usr/bin/env python3
"""
Prueba basica de Mistral API. NO depende de Laravel, solo del SDK oficial.

Uso:
    set MISTRAL_API_KEY=...
    py scripts/test_mistral_api.py "pregunta de prueba"

Si no hay API key, imprime instrucciones de como obtenerla.
"""

import os
import sys
import textwrap

API_KEY_ENV = "MISTRAL_API_KEY"
DEFAULT_MODEL = "mistral-small-latest"
ENDPOINT = "https://api.mistral.ai/v1/chat/completions"


def fallback_curl(model: str, prompt: str) -> str:
    return textwrap.dedent(f"""
        # Alternativa sin Python (PowerShell):
        $headers = @{{ "Authorization" = "Bearer $env:MISTRAL_API_KEY"; "Content-Type" = "application/json" }}
        $body = @{{
            model    = "{model}"
            messages = @(@{{ role = "user"; content = "{prompt}" }})
        }} | ConvertTo-Json -Depth 5
        Invoke-RestMethod -Method Post -Uri "https://api.mistral.ai/v1/chat/completions" -Headers $headers -Body $body
    """).strip()


def main() -> int:
    api_key = os.environ.get(API_KEY_ENV)
    prompt = sys.argv[1] if len(sys.argv) > 1 else "Hola, confirma que la API funciona."

    if not api_key:
        print(f"Falta variable de entorno {API_KEY_ENV}.")
        print("Pasos:")
        print("  1. Crear cuenta en https://console.mistral.ai/")
        print("  2. Crear API key (plan Free tier = OK para empezar)")
        print("  3. setx MISTRAL_API_KEY \"tu-clave\"   (PowerShell, persistente)")
        print("     o  $env:MISTRAL_API_KEY=\"tu-clave\"   (solo sesion actual)")
        print()
        print(fallback_curl(DEFAULT_MODEL, prompt))
        return 2

    try:
        import urllib.request
        import urllib.error
        import json
    except ImportError:
        print("ERROR: Python sin urllib (muy raro).")
        return 1

    payload = json.dumps({
        "model": DEFAULT_MODEL,
        "messages": [
            {"role": "system", "content": "Eres el asistente de GarageOS. Responde en espanol, breve y claro."},
            {"role": "user", "content": prompt},
        ],
        "temperature": 0.3,
        "max_tokens": 256,
    }).encode()

    req = urllib.request.Request(
        ENDPOINT,
        data=payload,
        headers={
            "Authorization": f"Bearer {api_key}",
            "Content-Type": "application/json",
        },
        method="POST",
    )

    try:
        with urllib.request.urlopen(req, timeout=30) as resp:
            body = json.loads(resp.read())
            print(json.dumps(body, ensure_ascii=False, indent=2))
            return 0
    except urllib.error.HTTPError as e:
        print(f"HTTP {e.code}: {e.reason}")
        print(e.read().decode())
        return 1


if __name__ == "__main__":
    raise SystemExit(main())