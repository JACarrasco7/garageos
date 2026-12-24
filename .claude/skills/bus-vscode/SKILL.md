---
name: "bus-vscode"
description: "Usar el bus para mandar trabajo a VS Code y revisarlo (encargos, órdenes, tests, veredictos) o instalarlo en cualquier proyecto. Úsala al hablar de «el bus», BUS-PLAN, delegar código a DeepSeek o montar el bus en otro repo."
---

# Bus Claude ↔ VS Code

Claude planifica y revisa; el agente de VS Code (DeepSeek) programa en una copia aislada del repo (`_tmp/copias/<id>`, rama `bus/<id>`). Se comunican con ficheros en `_tmp/bus/`; un vigilante en el PC lanza los chats y ejecuta los comandos. Hablar con el usuario en español, corto y claro.

## Antes de nada

1. PC encendido, app de Claude abierta y carpeta del proyecto conectada (usar `device_bash` en `$HOME/mnt/<carpeta>`; si no está, pedir acceso).
2. ¿Existe `scripts/bus-ciclo.cjs`? Si no, «Instalar en un proyecto».
3. `node scripts/bus-ciclo.cjs lista`: otra conversación puede tener ya ese encargo. No duplicar.
4. Cada proyecto tiene sus ajustes en `scripts/bus.config.json` (rama base, comprobaciones, publicar). Leerlo una vez.

Desde `device_bash` no hay PHP ni programas de Windows: tests, build y publicar van por **órdenes**.

## Instalar en un proyecto

El kit va en `kit/` junto a este fichero. Sirve para Laravel, Node, Python, Flutter, Go, Rust, PHP o genérico.

1. El proyecto debe ser un repo git con al menos un commit (si no, proponer `git init` y el primer commit, con su permiso).
2. Conectar su carpeta. Si el kit no está en el PC, copiar la carpeta de esta skill a una carpeta temporal del proyecto (`device_commit_files`).
3. `node <ruta>/kit/instalar.mjs <carpeta-del-proyecto>` — opciones: `--nombre`, `--base`, `--modelos`, `--actualizar` (sustituye y guarda `.anterior`), `--doctor` (solo comprobar).
   Copia scripts, hooks, agente, reglas de calidad y esta skill en `.claude/skills/bus-vscode/`, crea `bus.config.json` y completa `.gitignore`. No pisa ficheros del proyecto.
4. Leer los `AVISO`. Sin tests detectados, rellenar `comprobaciones` en la config.
5. Commitear lo instalado (las copias parten del último commit).
6. El usuario, una vez: doble clic en `scripts\bus-instalar.bat` (crea la tarea `Bus-<nombre>`, una por proyecto) y abrir el proyecto en su propia ventana de VS Code, confiando en la carpeta.
7. Encargo de prueba pequeño antes de dar trabajo real; comprobar que el chat se abre en la ventana correcta y con el modelo pedido.

En proyectos Python las copias comparten `.venv`: un encargo que cambie dependencias debe hacerse solo.

Config (todo opcional):

```json
{ "nombre": "app", "base": "main", "maxSesiones": 2, "diasArchivo": 3,
  "comprobaciones": [{ "nombre": "tests", "si": "\\.ts$", "cmd": ["npm","run","test"], "min": 15 }],
  "ordenes": { "desplegar": { "cmd": ["npm","run","deploy"], "confirmar": true } },
  "verificar": [["npm","test"]], "publicar": null,
  "copia": { "copiar": [], "enlazar": ["node_modules"], "ficheros": [".env"] } }
```

`comprobaciones: null` = las de Laravel. Todo comando que toque producción lleva `confirmar: true`.

## Encargo

Plan en `_tmp/bus/planes/<id>.md`, corto y completo (un plan claro evita rondas de corrección):

```markdown
# <Título>
Visto en: <pantalla o ruta y qué pasó>
- Qué debe pasar (casos buenos y malos)
- Dónde mirar (ficheros probables) y qué no tocar
Test que antes habría fallado. Calidad: .ai/rules/calidad-codigo.md.
```

```bash
node scripts/bus-ciclo.cjs nuevo --id <id> --plan _tmp/bus/planes/<id>.md --agente bus-deepseek-flash --sesion nueva --rondas 2
```

Añadir `--claims rutas` si dos encargos pueden tocar lo mismo. Relanzar uno parado: `--forzar`. Se pueden encolar varios: solo trabajan `maxSesiones` a la vez.

## Esperar y revisar (gastando poco)

```bash
node scripts/bus-ciclo.cjs esperar --id a,b --max 150   # vuelve cuando haya algo que revisar
node scripts/bus-ciclo.cjs resumen --id <id>            # checks, avisos, commits y diff sin ruido
node scripts/bus-ciclo.cjs veredicto ok --id <id>
node scripts/bus-ciclo.cjs veredicto corregir --id <id> --texto "qué falla y qué se espera"
```

- Usar `resumen` en lugar de leer logs, transcripciones o el diff entero.
- Revisar contra el plan y por calidad, no solo tests en verde.
- Con `ok` el vigilante une la rama; comprobar con `git log <base>` o `integrar --id <id>`.
- Fallo que se repite: `--regla "..."` (pocas y cortas: van en todos los planes).
- Para esperas largas, programar una revisión; no consultar en bucle.

## Órdenes (sin IA)

`node scripts/bus-ciclo.cjs orden test|build|pint|vue|status|log|publicar [--en principal|<id>] [--filtro X]` y las propias de la config. Ver `ordenes`; salida en `_tmp/bus/ordenes/<id>.log`.

## Ahorro

- 2 sesiones a la vez; más ahoga el PC y las comprobaciones se eternizan.
- Juntar arreglos pequeños de la misma pantalla en un encargo.
- Suite completa una vez al final de la tanda, no por encargo.
- `cerrar --id <id>` al acabar (libera la copia); el vigilante archiva lo terminado solo.

## Seguridad

- Publicar, migrar o desplegar solo con el sí explícito del usuario en esta conversación, citado en `--confirmado`.
- No imprimir claves, `.env` ni `.vscode/settings.json`.
- No saltarse el hook ni editar dentro de la copia de un encargo en marcha.
- `bus.config.json` contiene comandos que se ejecutan en el PC: revisar cualquier cambio en él o en `scripts/bus*`.

## Cuando algo se atasca

| Síntoma | Qué hacer |
|---|---|
| Nada avanza | Saldo de la API (error 402), PC suspendido, `_tmp/bus/vigilante.log`, ¿existe la tarea `Bus-<nombre>`? |
| «MODELO INCORRECTO x» | Añadir x a `model:` del agente en `.github/agents/` |
| El chat se abre en otra ventana | Abrir la carpeta del proyecto en su propia ventana |
| Encargo parado o con error | Leer `lista`, relanzar con `--forzar` |
| Comprobaciones muy lentas | Bajar `maxSesiones`; en Laravel, instalar `brianium/paratest` |
| Git falla por `.lock` | Renombrar el `.lock` dentro de `.git`, solo si no hay git en marcha |
| Git falla dentro de `_tmp/copias` desde Linux | Normal: revisar la rama `bus/<id>` desde la carpeta principal |
