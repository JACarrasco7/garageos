#!/usr/bin/env node
'use strict';

/**
 * Ciclo revisor <-> agentes de VS Code (v3: una sesion y una copia del repo por encargo).
 *
 *   nuevo --id x --plan f.md [--agente <agente>] [--sesion nueva|<id>] [--en-sitio]
 *         [--base <rama>] [--claims a,b] [--rondas 3] [--forzar]
 *         [--contexto <nombre>]  mismo contexto = misma sesion, copia y rama (reanuda en vez de abrir otra)
 *         [--ventana]            forzar la ventana de VS Code en vez del motor sin ventana (Copilot CLI)
 *   lista | sesiones | agentes | estado [--id x]
 *   veredicto ok|corregir|parar [--id x] [--texto "..."]
 *   integrar --id x          el vigilante fusiona bus/<id> en la rama base del repo principal (tras el ok)
 *   cerrar --id x            el vigilante borra la copia (y la rama si ya esta fusionada)
 *   vigilar                  (en tu PC) prepara la copia y lanza `code chat` por cada encargo
 *   asegurar [--si-hay-trabajo]  arranca el vigilante en segundo plano si no esta vivo; se cierra solo tras 15 min sin trabajo
 *   orden test|build|pint|vue|status|log|fetch|diag|publicar [--en principal|<encargo>] [--filtro X]
 *                            comando mecanico de lista cerrada que ejecuta el vigilante (salida en _tmp/bus/ordenes/<id>.log)
 *   ordenes                  ultimas ordenes y su resultado
 *   purgar [--dias 7]        borra encargos terminados y ordenes acabadas antiguas
 *   hook prompt|stop|tool    lo llaman los hooks de agente (JSON por stdin)
 *
 * Por defecto cada encargo con --sesion nueva trabaja AISLADO: copia del repo (git worktree) en
 * ../importnexcore-wt/<id>, rama bus/<id> desde --base (por defecto, la rama actual), con vendor,
 * node_modules, .env y .vscode del repo principal. Se puede commitear en su rama; nunca push.
 * --en-sitio trabaja en la carpeta principal (sin commits hasta el ok).
 * --claims: rutas que va a tocar. Si chocan con otro encargo en marcha, espera en cola.
 * --agente: agente de .github/agents (su `model:` fija el modelo). Por defecto `agent`.
 * Para las sesiones con encargo, el hook PreToolUse aprueba solo y bloquea lo peligroso.
 * Todo el estado vive en _tmp/bus/ del repo principal. Con _tmp/bus/PARAR no hace nada.
 */

const fs = require('node:fs');
const path = require('node:path');
const { spawn, spawnSync, execFileSync } = require('node:child_process');
const vigilancia = require('./bus-vigilancia.cjs');

const ACTIVAS = ['pendiente', 'lanzado', 'implementando', 'esperando'];
const EN_MARCHA = ['lanzado', 'implementando', 'esperando'];
const MARCA = 'BUS-PLAN';
const ID_RE = /^[a-z0-9-]{1,40}$/;
const AGENTE_RE = /^[A-Za-z0-9._-]{1,60}$/;
const RAMA_RE = /^[A-Za-z0-9._/-]{1,80}$/;

function raizPrincipal(desde) {
    try {
        const comun = execFileSync('git', ['rev-parse', '--path-format=absolute', '--git-common-dir'], {
            cwd: desde, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'],
        }).trim();
        return path.dirname(path.resolve(comun));
    } catch {
        return desde;
    }
}

const raiz = path.resolve(process.env.BUS_RAIZ || raizPrincipal(path.join(__dirname, '..')));
// Las copias del bus son carpetas locales de José: algunas quedan con otro propietario en Windows
// (p. ej. Administradores) y git se niega con «dubious ownership». Se confia en ellas solo para este proceso.
if (!process.env.GIT_CONFIG_COUNT) {
    Object.assign(process.env, { GIT_CONFIG_COUNT: '1', GIT_CONFIG_KEY_0: 'safe.directory', GIT_CONFIG_VALUE_0: '*' });
}
const dir = path.join(raiz, '_tmp', 'bus');
const dirEnc = path.join(dir, 'encargos');
// Copias DENTRO del repo (8-dic, peticion de José): `_tmp/copias` esta en .gitignore, asi la ventana de VS Code
// sigue teniendo una sola carpeta (importnexcore) y no se anaden carpetas al espacio de trabajo.
const dirCopias = process.env.BUS_COPIAS || path.join(raiz, '_tmp', 'copias');
const dentroDeRaiz = (p) => !!p && path.resolve(p).toLowerCase().startsWith(path.resolve(raiz).toLowerCase() + path.sep);
const ahora = () => new Date().toISOString();

// Ajustes del proyecto (scripts/bus.config.json, lo escribe instalar.mjs). Sin fichero = Laravel con master.
// El fichero lleva comandos que se ejecutan en tu PC: las sesiones de encargo no pueden editarlo.
const CONF = (() => {
    let propio = {};
    const f = path.join(raiz, 'scripts', 'bus.config.json');
    if (fs.existsSync(f)) {
        try {
            propio = JSON.parse(fs.readFileSync(f, 'utf8'));
        } catch (err) {
            throw new Error(`scripts/bus.config.json no es JSON valido: ${err.message}`);
        }
    }
    return {
        nombre: path.basename(raiz),
        base: 'master',
        maxSesiones: 2,
        diasArchivo: 3,
        reglasMax: 15,
        comprobaciones: null, // null = las de Laravel (pint, tests de lo tocado, vue:check)
        ordenes: {},
        verificar: null,
        publicar: null,
        hermanos: [], // otros proyectos con bus en este PC: rutas relativas o 'auto' (carpetas vecinas); comparten maxTotal
        maxTotal: 2,
        ventana: null, // .code-workspace (ruta relativa): una sola ventana de VS Code para todos los proyectos
        ...propio,
        copia: { copiar: ['vendor'], enlazar: ['node_modules'], ficheros: ['.env', '.vscode'], ...(propio.copia || {}) },
    };
})();
const dormir = (ms) => Atomics.wait(new Int32Array(new SharedArrayBuffer(4)), 0, 0, ms);
const parado = () => fs.existsSync(path.join(dir, 'PARAR'));

function leerJson(ruta, defecto) {
    try {
        return JSON.parse(fs.readFileSync(ruta, 'utf8'));
    } catch {
        return defecto;
    }
}

function escribirJson(ruta, datos) {
    fs.mkdirSync(path.dirname(ruta), { recursive: true });
    const tmp = `${ruta}.${process.pid}.${Math.random().toString(36).slice(2)}.tmp`;
    fs.writeFileSync(tmp, `${JSON.stringify(datos, null, 2)}\n`);
    try {
        fs.renameSync(tmp, ruta);
    } catch {
        // Windows: EPERM/EBUSY si otro proceso tiene el fichero abierto; se escribe en el sitio.
        try {
            fs.rmSync(tmp, { force: true });
        } catch {
            // temporal ya borrado
        }
        fs.writeFileSync(ruta, `${JSON.stringify(datos, null, 2)}\n`);
    }
}

function git(cwd, ...args) {
    try {
        return execFileSync('git', ['--no-optional-locks', ...args], { cwd, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
    } catch {
        return '';
    }
}

const csv = (v) => (typeof v === 'string' ? v.split(',').map((s) => s.trim().replace(/\\/g, '/').replace(/^\.\//, '')).filter(Boolean) : []);
const solapan = (a, b) => a.some((x) => b.some((y) => x === y || x.startsWith(`${y}/`) || y.startsWith(`${x}/`)));

// ------------------------------------------------------------ almacenamiento

const fEnc = (id, nombre = 'encargo.json') => path.join(dirEnc, id, nombre);

function migrarLegado() {
    const viejo = path.join(dir, 'estado.json');
    const e = leerJson(viejo, null);
    if (!e || !ID_RE.test(e.id || '')) return;
    fs.mkdirSync(path.join(dirEnc, e.id), { recursive: true });
    for (const nombre of fs.readdirSync(dir)) {
        if (nombre === 'plan.md' || /^resultado-\d+\.md$/.test(nombre)) fs.copyFileSync(path.join(dir, nombre), fEnc(e.id, nombre));
    }
    if (!fs.existsSync(fEnc(e.id))) escribirJson(fEnc(e.id), { destino: 'nueva', agente: null, aislado: false, creado: e.actualizado, ...e });
    fs.renameSync(viejo, path.join(dir, `estado.legado-${e.id}.json`));
}

const encargo = (id) => leerJson(fEnc(id), null);

function guardar(e) {
    e.actualizado = ahora();
    escribirJson(fEnc(e.id), e);
}

function encargos() {
    migrarLegado();
    let ids = [];
    try {
        ids = fs.readdirSync(dirEnc);
    } catch {
        return [];
    }
    return ids.map(encargo).filter(Boolean).sort((a, b) => String(a.creado).localeCompare(String(b.creado)));
}

const fSes = () => path.join(dir, 'sesiones.json');
const sesiones = () => leerJson(fSes(), {});

function tocarSesion(id, cambios) {
    if (!id) return;
    const todas = sesiones();
    const previa = todas[id] || { id, primerVisto: ahora(), titulo: null };
    const nueva = { ...previa, ultimoEvento: ahora() };
    for (const [k, v] of Object.entries(cambios)) if (v !== undefined && k !== 'prompt') nueva[k] = v;
    if (!nueva.titulo && cambios.prompt) nueva.titulo = cambios.prompt.replace(/\s+/g, ' ').trim().slice(0, 80);
    todas[id] = nueva;
    escribirJson(fSes(), todas);
}

function resolverSesion(texto) {
    if (!texto || texto === 'nueva') return 'nueva';
    const ids = Object.keys(sesiones());
    if (ids.includes(texto)) return texto;
    const coinciden = texto.length >= 4 ? ids.filter((s) => s.startsWith(texto)) : [];
    if (coinciden.length === 1) return coinciden[0];
    throw new Error(coinciden.length ? `"${texto}" es ambiguo: ${coinciden.join(', ')}` : `No conozco la sesion "${texto}". Mira \`sesiones\`.`);
}

// ------------------------------------------------------------------ revisor

function opcion(argv, nombre) {
    const i = argv.indexOf(`--${nombre}`);
    return i === -1 ? undefined : argv[i + 1];
}

function elegir(argv, filtro) {
    const id = opcion(argv, 'id');
    if (id) {
        const e = encargo(id);
        if (!e) throw new Error(`No existe el encargo ${id}.`);
        return e;
    }
    const lista = encargos().filter(filtro);
    if (lista.length !== 1) throw new Error(lista.length ? `Hay varios encargos (${lista.map((e) => e.id).join(', ')}): usa --id.` : 'No hay encargo.');
    return lista[0];
}

function nuevo(argv) {
    const id = opcion(argv, 'id');
    const plan = opcion(argv, 'plan');
    if (!ID_RE.test(id || '')) throw new Error('--id obligatorio: minusculas, numeros y guiones');
    if (!plan || !fs.existsSync(plan)) throw new Error('--plan <fichero> obligatorio');
    // Modelo por defecto elegido por José (6-dic): DeepSeek V4 Flash Vision.
    const agente = opcion(argv, 'agente') || process.env.BUS_AGENTE || 'bus-deepseek-flash';
    if (agente && !AGENTE_RE.test(agente)) throw new Error('--agente invalido');
    const destino = resolverSesion(opcion(argv, 'sesion'));
    const aislado = destino === 'nueva' && !argv.includes('--en-sitio');
    const base = opcion(argv, 'base') || git(raiz, 'rev-parse', '--abbrev-ref', 'HEAD').trim() || 'HEAD';
    if (!RAMA_RE.test(base)) throw new Error('--base invalida');
    const previo = encargo(id);
    if (previo && ACTIVAS.includes(previo.fase) && !argv.includes('--forzar')) throw new Error(`El encargo ${id} sigue en marcha (${previo.fase}). Usa --forzar.`);
    if (destino !== 'nueva') {
        const ocupado = encargos().find((e) => e.id !== id && ACTIVAS.includes(e.fase) && (e.sesion === destino || e.destino === destino));
        if (ocupado && !argv.includes('--forzar')) throw new Error(`La sesion ya tiene el encargo ${ocupado.id} (${ocupado.fase}).`);
    }
    // No se borra la carpeta del encargo (en Windows da EPERM con ficheros abiertos): se limpia lo viejo
    // y se sobrescriben encargo.json y plan.md.
    const dirEncargo = path.join(dirEnc, id);
    fs.mkdirSync(dirEncargo, { recursive: true });
    for (const nombre of fs.readdirSync(dirEncargo)) {
        if (nombre === 'plan.md' || nombre === 'encargo.json') continue;
        try {
            fs.rmSync(path.join(dirEncargo, nombre), { recursive: true, force: true });
        } catch {
            // fichero viejo bloqueado: no impide rehacer el encargo
        }
    }
    fs.copyFileSync(plan, fEnc(id, 'plan.md'));
    const rondas = Number(opcion(argv, 'rondas'));
    // Mismo contexto = misma sesion, misma copia y misma rama (se reanuda en vez de abrir otra).
    const contexto = opcion(argv, 'contexto') || null;
    if (contexto && !ID_RE.test(contexto)) throw new Error('--contexto: minusculas, numeros y guiones');
    const previo2 = contexto ? encargos().filter((x) => x.contexto === contexto && x.id !== id && x.sesion && !x.limpiado).pop() : null;
    if (previo2 && ACTIVAS.includes(previo2.fase)) throw new Error(`El contexto ${contexto} tiene en marcha ${previo2.id}: espera a su veredicto.`);
    const e = {
        id, fase: 'pendiente', destino, agente, aislado, base, rama: aislado ? `bus/${id}` : null, contexto,
        ventana: argv.includes('--ventana'),
        ...(previo2 ? { continua: previo2.id } : {}),
        ...(previo2 && previo2.aislado && aislado ? { rama: previo2.rama, copiaFija: previo2.copia } : {}),
        // Mismo id con --forzar: se reutiliza su copia y su rama si siguen ahi (no se pierde el trabajo hecho).
        ...(!previo2 && previo && previo.aislado && aislado && !previo.limpiado && (previo.copia || previo.copiaFija) && fs.existsSync(previo.copia || previo.copiaFija)
            ? { rama: previo.rama || `bus/${id}`, copiaFija: previo.copia || previo.copiaFija } : {}),
        copia: null, claims: csv(opcion(argv, 'claims')), especialista: opcion(argv, 'especialista') || null,
        sesion: null, ronda: 0, maxRondas: rondas > 0 ? rondas : 3, veredicto: null, creado: ahora(),
    };
    guardar(e);
    const espera = enCola(e);
    const esp = especialistaDe(e);
    if (esp) console.log(`Especialista: ${esp} (su guia va en el plan; el modelo sigue siendo ${agente}).`);
    console.log(destino !== 'nueva'
        ? `Encargo ${id} en el buzon de la sesion ${destino.slice(0, 8)}: se entrega cuando termine su turno.`
        : `Encargo ${id} pendiente: sesion nueva${agente ? ` con ${agente}` : ''}, ${aislado ? `copia aislada (rama ${e.rama} desde ${base})` : 'en la carpeta principal'}.${espera ? ` En cola detras de ${espera}.` : ''}`);
}

function veredicto(argv) {
    const tipo = argv[0];
    if (!['ok', 'corregir', 'parar'].includes(tipo)) throw new Error('veredicto ok|corregir|parar');
    const e = elegir(argv, (x) => x.fase === 'esperando');
    const texto = opcion(argv, 'texto') || '';
    if (tipo === 'corregir' && !texto.trim()) throw new Error('corregir necesita --texto');
    const regla = opcion(argv, 'regla');
    e.veredicto = { tipo, texto };
    if (tipo !== 'corregir') e.fase = tipo === 'ok' ? 'ok' : 'parado';
    guardar(e);
    if (regla) aprenderRegla(regla, e.id);
    console.log(`Veredicto ${tipo} guardado para ${e.id}.${regla ? ' Regla aprendida en .ai/rules/bus-aprendido.md.' : ''}`);
}

const fAprendido = () => path.join(raiz, '.ai', 'rules', 'bus-aprendido.md');

/** Un fallo que se repite pasa a ser regla duradera para todas las sesiones (y para el resto del equipo). */
function aprenderRegla(regla, id) {
    const limpia = String(regla).replace(/\s+/g, ' ').trim().slice(0, 400);
    if (limpia.length < 8) throw new Error('--regla demasiado corta');
    const f = fAprendido();
    fs.mkdirSync(path.dirname(f), { recursive: true });
    if (!fs.existsSync(f)) fs.writeFileSync(f, '# Reglas aprendidas en las revisiones del bus\n\n> Aplica a todo el repo. Cada linea salio de un fallo real que el revisor tuvo que corregir. Cumplelas siempre.\n\n');
    const actual = fs.readFileSync(f, 'utf8');
    if (actual.toLowerCase().includes(limpia.toLowerCase())) return;
    fs.appendFileSync(f, `- ${limpia} _(${ahora().slice(0, 10)}, ${id})_\n`);
    const indice = path.join(raiz, '.ai', 'rules', 'index.md');
    try {
        const idx = fs.readFileSync(indice, 'utf8');
        if (!idx.includes('bus-aprendido.md')) fs.writeFileSync(indice, `${idx.trimEnd()}\n| ** (todo el repo) | .ai/rules/bus-aprendido.md |\n`);
    } catch {
        // sin indice de reglas
    }
}

function cerrar(argv) {
    const e = elegir(argv, () => false);
    if (ACTIVAS.includes(e.fase) && !argv.includes('--forzar')) throw new Error(`${e.id} sigue en ${e.fase}: da antes el veredicto o usa --forzar.`);
    e.fase = ACTIVAS.includes(e.fase) ? 'parado' : e.fase;
    e.limpiar = true;
    guardar(e);
    console.log(e.aislado ? `El vigilante borrara ${e.copia} y la rama ${e.rama} si ya esta fusionada.` : `${e.id} cerrado.`);
}

function integrar(argv) {
    const e = elegir(argv, () => false);
    if (!e.aislado) throw new Error(`${e.id} no tiene copia: no hay rama que integrar.`);
    if (e.fase !== 'ok') throw new Error(`${e.id} esta en ${e.fase}: solo se integra tras el ok.`);
    e.integrar = true;
    delete e.integracion;
    guardar(e);
    console.log(`El vigilante fusionara ${e.rama} en ${e.base} (si hay conflicto, aborta y lo deja anotado).`);
}

function integrarRama(e) {
    const actual = git(raiz, 'rev-parse', '--abbrev-ref', 'HEAD').trim();
    // Si la base no es la rama del repo principal (p. ej. master mientras se trabaja en otra),
    // se fusiona en una copia temporal de la base: el repo principal no se toca.
    let cwd = raiz;
    let temporal = null;
    if (actual !== e.base) {
        const bloque = git(raiz, 'worktree', 'list', '--porcelain').split(/\r?\n\r?\n/).find((b) => b.includes(`branch refs/heads/${e.base}`));
        const otra = bloque ? (bloque.match(/^worktree (.+)$/m) || [])[1] : null;
        if (otra && fs.existsSync(otra)) {
            // La base ya esta abierta en otra copia: se fusiona alli solo si esa copia esta limpia.
            if (git(otra, 'status', '--porcelain', '--untracked-files=no').trim()) {
                return { ok: false, salida: `la rama ${e.base} esta abierta en ${otra} con cambios sin commitear: no se toca` };
            }
            cwd = otra;
        } else {
            if (otra) spawnSync('git', ['worktree', 'prune'], { cwd: raiz, stdio: 'ignore' });
            temporal = path.join(dirCopias, `_integrar-${e.id}`);
            if (fs.existsSync(temporal)) spawnSync('git', ['worktree', 'remove', '--force', temporal], { cwd: raiz, stdio: 'ignore' });
            const add = spawnSync('git', ['worktree', 'add', temporal, e.base], { cwd: raiz, encoding: 'utf8' });
            if (add.status !== 0) return { ok: false, salida: `${add.stdout || ''}${add.stderr || ''}`.trim() };
            cwd = temporal;
        }
    }
    // El estado del bus de sesiones (docs/SESIONES.*) es del repo principal: el de la rama se descarta.
    let r = spawnSync('git', ['merge', '--no-ff', '--no-commit', e.rama], { cwd, encoding: 'utf8' });
    let salida = `${r.stdout || ''}${r.stderr || ''}`;
    const soloSesiones = r.status !== 0
        && git(cwd, 'diff', '--name-only', '--diff-filter=U').split(/\r?\n/).filter(Boolean).every((f) => SESIONES_RE.test(f));
    if (r.status === 0 || soloSesiones) {
        for (const f of ['docs/SESIONES.json', 'docs/SESIONES.md']) spawnSync('git', ['checkout', 'HEAD', '--', f], { cwd, stdio: 'ignore' });
        // M6: el hook de pre-commit no repite la suite en los merges del bus (test-master corre despues).
        r = spawnSync('git', ['commit', '--no-edit', '-m', `Merge ${e.rama}: encargo ${e.id}`], { cwd, encoding: 'utf8', env: { ...process.env, BUS_INTEGRANDO: '1' } });
        salida += `${r.stdout || ''}${r.stderr || ''}`;
    }
    salida = salida.trim().slice(-1500);
    // Los hooks de commit del repo pueden fallar despues de un merge que si se hizo: manda git.
    const dentro = spawnSync('git', ['merge-base', '--is-ancestor', e.rama, e.base], { cwd: raiz, stdio: 'ignore' }).status === 0;
    if (r.status !== 0 && dentro) r = { status: 0 };
    if (r.status !== 0) spawnSync('git', ['merge', '--abort'], { cwd, stdio: 'ignore' });
    const commit = r.status === 0 ? git(raiz, 'rev-parse', '--short', e.base).trim() : null;
    if (temporal) spawnSync('git', ['worktree', 'remove', '--force', temporal], { cwd: raiz, stdio: 'ignore' });
    return r.status === 0 ? { ok: true, salida, commit } : { ok: false, salida };
}

function lista() {
    console.log(vigilanteVivo() ? 'Vigilante: vivo' : 'Vigilante: PARADO (arrancalo con scripts\\bus-vigilar.bat o `asegurar`; los hooks lo reviven si hay trabajo)');
    const todos = encargos();
    if (!todos.length) return console.log('Sin encargos.');
    const activo = (e) => ACTIVAS.includes(e.fase) || e.error || e.avisoLimpiar || (e.integrar && (!e.integracion || !e.integracion.ok));
    const resto = todos.filter((e) => !activo(e));
    const ver = process.argv.includes('--todos') ? todos : [...resto.slice(-5), ...todos.filter(activo)];
    if (ver.length < todos.length) console.log(`(${todos.length - ver.length} terminados sin mostrar; usa lista --todos)`);
    for (const e of ver) {
        const s = e.sesion ? e.sesion.slice(0, 8) : e.destino === 'nueva' ? '(nueva)' : `buzon ${e.destino.slice(0, 8)}`;
        const cola = e.fase === 'pendiente' && enCola(e) ? ` (en cola tras ${enCola(e)})` : '';
        const act = ['lanzado', 'implementando'].includes(e.fase) ? vigilancia.vistaActividad(e, { sesiones: sesiones(), dirCopias, ttlCopiaMs: 15000 }) : null;
        const sinAct = act && act.sinActividadMin !== null ? ` ${act.sinActividadMin > 10 ? '⚠ ' : ''}${vigilancia.textoActividad(act.sinActividadMin)}` : '';
        console.log(`${e.id.padEnd(24)} ${String(e.fase).padEnd(13)} r${e.ronda}/${e.maxRondas} ${s.padEnd(15)} ${String(e.agente || 'agent').padEnd(22)} ${e.rama || 'en sitio'}${estadoComprobaciones(e) ? ` [${estadoComprobaciones(e)}]` : ''}${e.revisionPrevia && e.revisionPrevia.length ? ` (${e.revisionPrevia.length} aviso/s)` : ''}${e.integracion ? (e.integracion.ok ? ` integrado ${e.integracion.commit}` : ' INTEGRACION FALLIDA') : ''}${e.avisoLimpiar ? ' (pendiente de borrar la copia: cierra su ventana)' : ''}${e.avisoModelo ? ` MODELO INCORRECTO: ${e.avisoModelo}` : ''}${sinAct}${e.aviso && !sinAct ? ` AVISO: ${e.aviso}` : ''}${e.error ? ` ERROR: ${e.error}` : ''}${cola}`);
    }
}

/**
 * Pasa la suite completa sobre una rama (por defecto master) en una copia de verificacion fija
 * (importnexcore-wt/_verificar): asi se prueba lo integrado antes de publicar, sin tocar el repo principal.
 */
function verificarRama(argv) {
    const rama = opcion(argv, 'rama') || CONF.base;
    if (!RAMA_RE.test(rama)) throw new Error('--rama invalida');
    const copia = path.join(dirCopias, '_verificar');
    // La copia de verificacion es desechable: si un `worktree prune` le quito los metadatos, se rehacen
    // en sitio (detached) y el checkout --force la deja igual a la rama. Nunca se borra (vendor, junction).
    if (copiaRota(copia)) {
        const meta = path.join(raiz, '.git', 'worktrees', '_verificar');
        const barra = (r) => r.replace(/\\/g, '/');
        fs.mkdirSync(meta, { recursive: true });
        fs.writeFileSync(path.join(meta, 'gitdir'), `${barra(path.join(copia, '.git'))}\n`);
        fs.writeFileSync(path.join(meta, 'commondir'), '../..\n');
        fs.writeFileSync(path.join(meta, 'HEAD'), `${git(raiz, 'rev-parse', rama).trim()}\n`);
        console.log(`${copia}: metadatos rehechos`);
    }
    if (!fs.existsSync(copia)) execFileSync('git', ['worktree', 'add', '--detach', copia, rama], { cwd: raiz, stdio: 'ignore' });
    else execFileSync('git', ['-C', copia, 'checkout', '--detach', '--force', rama], { stdio: 'ignore' });
    llenarCopia(copia, sistema);
    console.log(`Verificando ${rama} (${git(copia, 'rev-parse', '--short', 'HEAD').trim()}) en ${copia}`);
    // El vendor copiado es el del repo principal: si la rama trae otro composer.lock, se instala el suyo.
    const laravel = fs.existsSync(path.join(copia, 'artisan'));
    const pasos = CONF.verificar || (laravel ? [['composer', 'install', '--no-interaction', '--no-progress', '-q'], ['php', 'artisan', 'test', '--compact']] : []);
    if (!pasos.length) return console.log('Sin pasos de verificacion: añade "verificar" en scripts/bus.config.json.');
    let r = { status: 0 };
    for (const [bin, ...args] of pasos) {
        r = spawnSync(bin, args, { cwd: copia, shell: process.platform === 'win32', stdio: 'inherit' });
        if (r.status !== 0 && args[0] !== 'install') break;
    }
    process.exitCode = r.status === null ? 1 : r.status;
}

/** Borra las ramas bus/* ya fusionadas en master que no usa ningun encargo activo ni ninguna copia. */
function limpiarRamas() {
    const enUso = new Set(encargos().filter((e) => ACTIVAS.includes(e.fase) || (e.copia && !e.limpiado)).map((e) => e.rama).filter(Boolean));
    const abiertas = new Set((git(raiz, 'worktree', 'list', '--porcelain').match(/^branch refs\/heads\/(.+)$/gm) || []).map((l) => l.replace('branch refs/heads/', '').trim()));
    const fusionadas = git(raiz, 'branch', '--merged', CONF.base, '--format=%(refname:short)').split(/\r?\n/).map((b) => b.trim()).filter((b) => b.startsWith('bus/'));
    const borrar = fusionadas.filter((b) => !enUso.has(b) && !abiertas.has(b));
    for (const b of borrar) spawnSync('git', ['branch', '-d', b], { cwd: raiz, stdio: 'ignore' });
    console.log(borrar.length ? `Borradas ${borrar.length} ramas fusionadas: ${borrar.join(', ')}` : 'No hay ramas bus/* fusionadas sin usar.');
    const quedan = fusionadas.filter((b) => !borrar.includes(b));
    if (quedan.length) console.log(`Se mantienen (en uso): ${quedan.join(', ')}`);
}

/** Quita de la ventana de VS Code las copias antiguas fuera del repo (importnexcore-wt) que ya no usa nadie. */
function quitarCarpetas() {
    const viejo = path.join(path.dirname(raiz), `${path.basename(raiz)}-wt`);
    if (!fs.existsSync(viejo)) return console.log('No hay carpeta de copias antigua.');
    const enUso = new Set(encargos().filter((e) => ACTIVAS.includes(e.fase) && e.copia).map((e) => path.resolve(e.copia).toLowerCase()));
    const quitar = fs.readdirSync(viejo).map((n) => path.join(viejo, n)).filter((p) => !enUso.has(path.resolve(p).toLowerCase()));
    for (const p of quitar) spawnSync(`code -r --remove "${p}"`, { shell: true, stdio: 'ignore', windowsHide: true, timeout: 20000 });
    console.log(`Quitadas de la ventana: ${quitar.length}${enUso.size ? ` (se mantienen ${enUso.size} en uso)` : ''}.`);
}

function listaSesiones() {
    const todas = Object.values(sesiones()).sort((a, b) => String(b.ultimoEvento).localeCompare(String(a.ultimoEvento)));
    if (!todas.length) return console.log('Ningun hook ha visto sesiones todavia.');
    const viva = (s) => Date.now() - Date.parse(s.ultimoEvento) < 2 * 3600000 || ['esperando-veredicto', 'libre'].includes(s.estado);
    for (const s of todas) console.log(`${s.id.slice(0, 8)}  ${String(viva(s) ? s.estado : `inactiva (${s.estado})`).padEnd(20)} ${String(s.encargo || '-').padEnd(22)} ${String(s.modelo || '?').padEnd(30)} ${s.ultimoEvento}  ${s.titulo || ''}`);
}

function agentes() {
    const d = path.join(raiz, '.github', 'agents');
    let ficheros = [];
    try {
        ficheros = fs.readdirSync(d).filter((f) => f.endsWith('.agent.md'));
    } catch {
        // sin agentes
    }
    console.log('agent                      (por defecto en encargos: bus-deepseek-flash)');
    for (const f of ficheros) {
        const modelo = (fs.readFileSync(path.join(d, f), 'utf8').match(/^model:\s*(.+)$/m) || [])[1] || '(selector)';
        console.log(`${f.replace('.agent.md', '').padEnd(26)} ${modelo.trim()}`);
    }
}


// ------------------------------------------------------------------ ordenes
// Comandos mecanicos que el revisor pide sin abrir una sesion de IA. Lista cerrada: nada de push,
// deploy ni comandos libres. Se ejecutan de uno en uno, en la carpeta principal o en la copia de un encargo.

const dirOrd = path.join(dir, 'ordenes');
const FILTRO_RE = /^[A-Za-z0-9_\\:.|-]{1,200}$/;
const TIPOS = {
    test: { min: 25, cmd: (o) => ['php', ['artisan', 'test', '--compact', ...(o.filtro ? [`--filter=${o.filtro}`] : [])]] },
    build: { min: 10, cmd: () => ['npm', ['run', 'build']] },
    // Con rutas (las que toco el encargo) solo revisa esas: el repo entero arrastra avisos antiguos.
    pint: { min: 5, cmd: (o) => ['php', ['vendor/bin/pint', '--test', ...((o && o.rutas) || [])]] },
    vue: { min: 5, cmd: () => ['npm', ['run', 'vue:check']] },
    status: { min: 2, cmd: () => ['git', ['status', '--short', '--branch']] },
    log: { min: 2, cmd: () => ['git', ['log', '--oneline', '--decorate', '-15']] },
    fetch: { min: 5, cmd: () => ['git', ['fetch', '--prune']] },
    diag: { min: 2, cmd: () => ['where', ['php', 'node', 'npm', 'git', 'code', 'copilot', 'claude']] },
    'ayuda-copilot': { min: 2, cmd: () => ['copilot', ['--help']] },
    'version-copilot': { min: 2, cmd: () => ['copilot', ['--version']] },
    'ayuda-claude': { min: 2, cmd: () => ['claude', ['--help']] },
    'prueba-motor': { min: 3, cmd: () => {
        const m = motorDe(process.env.BUS_AGENTE || 'bus-deepseek-flash');
        return m ? ['copilot', ['-p', 'Responde solo: LISTO', '--model', m.modelo, '--no-ask-user', '--log-level', 'error'], m.env] : ['where', ['copilot']];
    } },
    'guardar-bus': { min: 10, cmd: () => ['node', [path.join(raiz, 'scripts', 'bus-ciclo.cjs'), 'guardar-bus']] },
    saldo: { min: 1, cmd: () => ['node', [path.join(raiz, 'scripts', 'bus-ciclo.cjs'), 'saldo']] },
    'ayuda-proveedores': { min: 2, cmd: () => ['copilot', ['help', 'providers']] },
    'ayuda-permisos': { min: 2, cmd: () => ['copilot', ['help', 'permissions']] },
    // Mantenimiento de herramientas (7-dic): Boost al dia y diagnostico del Agent Host de VS Code.
    'boost-update': { min: 5, cmd: () => ['php', ['artisan', 'boost:update', '--no-interaction']] },
    'version-boost': { min: 2, cmd: () => ['composer', ['show', 'laravel/boost']] },
    'composer-outdated': { min: 5, cmd: () => ['composer', ['outdated', '--direct', '--no-interaction']] },
    'npm-outdated': { min: 5, cmd: () => ['npm', ['outdated']] },
    'version-code': { min: 2, cmd: () => ['code', ['--version']] },
    'ayuda-agent-host': { min: 2, cmd: () => ['code', ['agent', 'host', '--help']] },
    'ahp-instalar': { min: 5, cmd: () => ['npm', ['install', '--prefix', 'scripts/ahp', '--no-audit', '--no-fund']] },
    'ahp-diag': { min: 3, cmd: () => ['node', ['scripts/ahp/diag.mjs']] },
    'ahp-prueba': { min: 6, cmd: (o) => ['node', ['scripts/ahp/prueba.mjs', ...(o.filtro ? ['--modelo', o.filtro] : [])]] },
    'instalar-gh': { min: 10, cmd: () => ['winget', ['install', '--id', 'GitHub.cli', '-e', '--silent', '--accept-source-agreements', '--accept-package-agreements']] },
    'estado-gh': { min: 2, cmd: () => ['"C:\\Program Files\\GitHub CLI\\gh.exe"', ['auth', 'status']] },
    'ayuda-code-chat': { min: 2, cmd: () => ['code', ['chat', '--help']] },
    'reparar-copia': { min: 2, cmd: (o) => ['node', [path.join(raiz, 'scripts', 'bus-ciclo.cjs'), 'reparar', '--id', o.en]] },
    // npm update solo en el repo principal y sin encargos en marcha: las copias comparten su node_modules.
    // Con --filtro <commit> (lo publicado antes) comprueba tambien las paginas Vue que cambiaron desde ese commit.
    'verificar-prod': { min: 3, cmd: (o) => {
        const fijas = ['Pages/Onboarding/Steps/CompanyStep.vue', 'Pages/Public/Waitlist.vue', 'Pages/Gestion/Beta.vue', 'Pages/Kpis/Index.vue', 'Pages/Trips/Index.vue'];
        let nuevas = [];
        if (o && o.filtro && RAMA_RE.test(o.filtro)) {
            try {
                nuevas = git(raiz, 'diff', '--name-only', '--diff-filter=AM', `${o.filtro}..master`, '--', 'resources/js/Pages').split(/\r?\n/).filter((f) => f.endsWith('.vue')).map((f) => f.replace(/^resources\/js\//, ''));
            } catch {
                // sin ese commit: solo las fijas
            }
        }
        return ['node', ['scripts/verificar-prod.mjs', 'https://jjimportmotors.on-forge.com', [...new Set([...fijas, ...nuevas])].join(',')]];
    } },
    'npm-update': { min: 15, cmd: () => ['npm', ['update', '--no-audit', '--no-fund']] },
    'npm-ci': { min: 15, cmd: () => ['npm', ['ci', '--no-audit', '--no-fund']] },
    'test-master': { min: 30, cmd: () => ['node', [path.join(raiz, 'scripts', 'bus-ciclo.cjs'), 'verificar', '--rama', CONF.base]] },
    'limpiar-ramas': { min: 2, cmd: () => ['node', ['scripts/bus-ciclo.cjs', 'limpiar-ramas']] },
    'ramas-fusionadas': { min: 2, cmd: () => ['git', ['branch', '--merged', 'master', '--format=%(refname:short) %(committerdate:short)']] },
    'composer-selfupdate': { min: 3, cmd: () => ['composer', ['self-update', '--no-interaction']] },
    'ayuda-boost': { min: 2, cmd: () => ['php', ['artisan', 'boost:install', '--help']] },
    // Ajustes de USUARIO de VS Code (8-dic): autopilot y DeepSeek valen en cualquier ventana, tambien con
    // varias carpetas (alli no se aplica .vscode/settings.json del repo y las sesiones pedian aprobaciones).
    'ajustes-code': { min: 2, cmd: () => ['node', [path.join(raiz, 'scripts', 'ajustes-code.cjs')]] },
    'ayuda-code': { min: 2, cmd: () => ['code', ['--help']] },
    // Quita de la ventana las carpetas de copias antiguas (importnexcore-wt) que no usa ningun encargo activo.
    'quitar-carpetas': { min: 3, cmd: () => ['node', [path.join(raiz, 'scripts', 'bus-ciclo.cjs'), 'quitar-carpetas']] },
    'buscar-ajuste-code': { min: 3, cmd: (o) => ['node', [path.join(raiz, 'scripts', 'buscar-ajuste-code.cjs'), ...(o.filtro ? [o.filtro] : [])]] },
    'composer-install': { min: 10, cmd: () => ['composer', ['install', '--no-interaction', '--no-progress']] },
    memoria: { min: 2, cmd: () => ['powershell', ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', path.join(raiz, 'scripts', 'memoria.ps1')]] },
    // Restos de la carpeta de copias antigua (importnexcore-wt), sin encargo: borrado fijo y acotado (9-dic).
    'borrar-restos-wt': { min: 3, cmd: () => ['cmd', ['/c', ['_verificar', '_integrar-beta-lista-espera', '_integrar-demo-reset', '_integrar-portada-beta', '_sync'].map((n) => `rmdir /s /q "${path.join(path.dirname(raiz), `${path.basename(raiz)}-wt`, n)}"`).join(' & ') + ` & rmdir /s /q "${path.join(raiz, '.git', 'worktrees', '_verificar')}"`]] },
    'ramas-informe': { min: 3, cmd: () => ['node', [path.join(raiz, 'scripts', 'ramas-informe.cjs')]] },
    // M7: el CI de GitHub (ci.yml) ya corre en cada push a master; esto enseña sus ultimas ejecuciones.
    'ci-estado': { min: 2, cmd: () => ['"C:\\Program Files\\GitHub CLI\\gh.exe"', ['run', 'list', '--branch', 'master', '--limit', '6']] },
    // M9: chats de VS Code parados hace mas de N horas (FILTRO = horas, 24 por defecto), para cerrarlos y liberar RAM.
    'sesiones-viejas': { min: 2, cmd: (o) => ['node', [path.join(raiz, 'scripts', 'sesiones-viejas.cjs'), ...(o.filtro ? [o.filtro] : [])]] },
    'ver-ajustes-code': { min: 2, cmd: () => ['node', [path.join(raiz, 'scripts', 'ajustes-code.cjs'), '--ver']] },
    // Push de master = deploy en Forge. Solo avance directo (sin --force) y solo con la confirmacion
    // expresa de José en el chat, que el revisor anota con --confirmado.
    // App local para la auditoría (10-dic): preparar (migrate), arrancar/parar serve+cola+tareas, estado y correos del log.
    'local-preparar': { min: 5, cmd: () => ['node', [path.join(raiz, 'scripts', 'local-servidor.cjs'), 'preparar']] },
    'local-arrancar': { min: 2, cmd: () => ['node', [path.join(raiz, 'scripts', 'local-servidor.cjs'), 'arrancar']] },
    'local-estado': { min: 1, cmd: () => ['node', [path.join(raiz, 'scripts', 'local-servidor.cjs'), 'estado']] },
    'local-parar': { min: 1, cmd: () => ['node', [path.join(raiz, 'scripts', 'local-servidor.cjs'), 'parar']] },
    'local-correos': { min: 1, cmd: () => ['node', [path.join(raiz, 'scripts', 'local-servidor.cjs'), 'correos']] },
    publicar: { min: 5, cmd: () => (CONF.publicar ? [CONF.publicar[0], CONF.publicar.slice(1)] : ['git', ['push', 'origin', `${CONF.base}:${CONF.base}`]]) },
    // Migraciones y comprobaciones en producción por SSH (necesita --confirmado, como publicar).
    // Sube la rama nuevas-funciones (2.0) a GitHub sin forzar; no despliega nada (Forge solo despliega master).
    'subir-rama-nuevas-funciones': { min: 3, cmd: () => ['git', ['push', 'origin', 'nuevas-funciones:nuevas-funciones']] },
    'migrar-prod': { min: 8, cmd: () => ['node', [path.join(raiz, 'scripts', 'migrar-prod.mjs')]] },
};

// Ordenes y comprobaciones propias del proyecto: { "ordenes": { "lint": { "cmd": ["npm","run","lint"], "min": 5 } } }
for (const [nombre, o] of [...Object.entries(CONF.ordenes || {}), ...(CONF.comprobaciones || []).map((c) => [c.nombre, c])]) {
    if (!ID_RE.test(nombre || '') || !Array.isArray(o.cmd) || !o.cmd.length || !o.cmd.every((x) => typeof x === 'string')) continue;
    if (nombre === 'publicar') continue;
    TIPOS[nombre] = {
        min: o.min || 10,
        confirmar: !!o.confirmar,
        cmd: (orden) => [o.cmd[0], [...o.cmd.slice(1), ...(o.conRutas ? (orden && orden.rutas) || [] : [])]],
    };
}

const fOrd = (id, ext = 'json') => path.join(dirOrd, `${id}.${ext}`);
const ordenesTodas = () => {
    try {
        return fs.readdirSync(dirOrd).filter((f) => f.endsWith('.json')).map((f) => leerJson(path.join(dirOrd, f), null)).filter(Boolean)
            .sort((a, b) => String(a.creada).localeCompare(String(b.creada)));
    } catch {
        return [];
    }
};

function nuevaOrden(argv) {
    const tipo = argv[0];
    if (!TIPOS[tipo]) throw new Error(`orden <${Object.keys(TIPOS).join('|')}> [--en principal|<encargo>] [--filtro X]`);
    const en = opcion(argv, 'en') || 'principal';
    if (en !== 'principal') {
        const e = encargo(en);
        if (!e || !e.aislado) throw new Error(`--en: ${en} no es un encargo con copia.`);
    }
    if (tipo === 'subir-rama-nuevas-funciones') {
        if (en !== 'principal') throw new Error('solo desde el repo principal');
        const m2 = opcion(argv, 'confirmado');
        if (!m2 || m2.length < 10) throw new Error('necesita --confirmado "quién y cuándo lo confirmó"');
    }
    if (tipo === 'migrar-prod') {
        if (en !== 'principal') throw new Error('migrar-prod solo desde el repo principal');
        const m = opcion(argv, 'confirmado');
        if (!m || m.length < 10) throw new Error('migrar-prod necesita --confirmado "quién y cuándo lo confirmó" (toca producción)');
    }
    if (tipo === 'publicar') {
        if (en !== 'principal') throw new Error('publicar solo desde el repo principal');
        const motivo = opcion(argv, 'confirmado');
        if (!motivo || motivo.length < 10) throw new Error('publicar necesita --confirmado "quién y cuándo lo confirmó" (push = deploy)');
        const fuera = git(raiz, 'rev-list', '--count', `${CONF.base}..origin/${CONF.base}`).trim();
        if (fuera && fuera !== '0') throw new Error(`origin/${CONF.base} tiene ${fuera} commits que ${CONF.base} no tiene: haz fetch y fusiona antes (nunca --force)`);
    }
    if (TIPOS[tipo].confirmar && String(opcion(argv, 'confirmado') || '').length < 10) throw new Error(`${tipo} necesita --confirmado "quién y cuándo lo confirmó"`);
    const filtro = opcion(argv, 'filtro');
    if (filtro && (!['test', 'ahp-prueba', 'verificar-prod', 'buscar-ajuste-code', 'sesiones-viejas'].includes(tipo) || !FILTRO_RE.test(filtro))) throw new Error('--filtro solo para test, ahp-prueba, verificar-prod, buscar-ajuste-code o sesiones-viejas y sin caracteres raros');
    const id = crearOrden(tipo, en, filtro, opcion(argv, 'confirmado'), null, csv(opcion(argv, 'rutas')));
    console.log(`Orden ${id} en cola${vigilanteVivo() ? '' : ' (el vigilante esta parado: se ejecutara cuando arranque)'}. Resultado: _tmp/bus/ordenes/${id}.log`);
}

const RUTA_RE = /^[A-Za-z0-9_./-]{1,200}$/;

function crearOrden(tipo, en = 'principal', filtro = null, confirmado = null, origen = null, rutas = null) {
    fs.mkdirSync(dirOrd, { recursive: true });
    const id = `${new Date().toISOString().replace(/[-:T.Z]/g, '').slice(0, 14)}-${tipo}-${Math.random().toString(36).slice(2, 5)}`;
    const limpias = (rutas || []).filter((r) => RUTA_RE.test(r) && !r.includes('..')).slice(0, 60);
    escribirJson(fOrd(id), { id, tipo, en, filtro: filtro || null, confirmado: confirmado || null, origen, rutas: limpias.length ? limpias : null, estado: 'pendiente', creada: ahora() });
    return id;
}

function cwdDeOrden(o) {
    if (o.en === 'principal') return raiz;
    const e = encargo(o.en);
    return e && e.copia && fs.existsSync(e.copia) ? e.copia : null;
}

/** Ejecuta la siguiente orden pendiente con `correr(bin, args, cwd, ms) -> Promise<{codigo, salida}>`. */
async function pasoOrdenes(correr) {
    const o = ordenesTodas().find((x) => x.estado === 'pendiente');
    if (!o) return false;
    const def = TIPOS[o.tipo];
    const cwd = cwdDeOrden(o);
    if (!def || !cwd) {
        Object.assign(o, { estado: 'error', terminada: ahora(), salida: def ? 'la copia del encargo ya no existe' : 'tipo desconocido' });
        escribirJson(fOrd(o.id), o);
        return true;
    }
    Object.assign(o, { estado: 'ejecutando', empezada: ahora(), cwd, vigilante: process.pid });
    escribirJson(fOrd(o.id), o);
    const [bin, args, env] = def.cmd(o);
    const r = await correr(bin, args, cwd, def.min * 60000, env);
    fs.writeFileSync(fOrd(o.id, 'log'), `$ ${bin} ${args.join(' ')}\n(en ${cwd})\n\n${r.salida}`);
    Object.assign(o, { estado: r.codigo === 0 ? 'ok' : 'fallo', codigo: r.codigo, terminada: ahora(), resumen: String(r.salida).trim().split('\n').slice(-6).join('\n') });
    escribirJson(fOrd(o.id), o);
    return true;
}

function correrReal(bin, args, cwd, ms, env) {
    return new Promise((ok) => {
        const win = process.platform === 'win32';
        const hijo = win
            ? spawn([bin, ...args.map(comillas)].join(' '), { cwd, shell: true, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'], env: { ...process.env, ...(env || {}) } })
            : spawn(bin, args, { cwd, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'], env: { ...process.env, ...(env || {}) } });
        let salida = '';
        const anadir = (d) => {
            salida = (salida + d).slice(-200000);
        };
        hijo.stdout.on('data', anadir);
        hijo.stderr.on('data', anadir);
        const reloj = setTimeout(() => {
            salida += `\n[cortado tras ${ms / 60000} min]`;
            // En Windows `hijo.kill()` solo mata el cmd.exe: php/npm siguen vivos con las
            // tuberias abiertas y 'close' nunca llega (el vigilante se quedaba colgado).
            // taskkill /t mata el arbol entero; y por si acaso se da la orden por acabada a los 15 s.
            if (win && hijo.pid) spawnSync('taskkill', ['/pid', String(hijo.pid), '/t', '/f'], { stdio: 'ignore', windowsHide: true, timeout: 15000 });
            else hijo.kill();
            setTimeout(() => ok({ codigo: -1, salida }), 15000).unref();
        }, ms);
        hijo.on('error', (err) => {
            clearTimeout(reloj);
            ok({ codigo: -1, salida: `${salida}\n${err.message}` });
        });
        hijo.on('close', (c) => {
            clearTimeout(reloj);
            ok({ codigo: c, salida });
        });
    });
}

/** Borra encargos terminados (y ya limpios) y ordenes acabadas con mas de N dias. */
function purgar(argv) {
    const dias = Number(opcion(argv, 'dias') || 7);
    const limite = Date.now() - dias * 86400000;
    const viejo = (iso) => iso && Date.parse(iso) < limite;
    let n = 0;
    for (const e of encargos()) {
        const terminado = !ACTIVAS.includes(e.fase) && (!e.aislado || e.limpiado || !e.copia);
        if (terminado && viejo(e.actualizado)) {
            fs.rmSync(path.join(dirEnc, e.id), { recursive: true, force: true });
            n++;
        }
    }
    for (const o of ordenesTodas()) {
        if (!['pendiente', 'ejecutando'].includes(o.estado) && viejo(o.terminada || o.creada)) {
            fs.rmSync(fOrd(o.id), { force: true });
            fs.rmSync(fOrd(o.id, 'log'), { force: true });
            n++;
        }
    }
    console.log(`Purgados ${n} encargos/ordenes de mas de ${dias} dias.`);
}

/** Mueve a _tmp/bus/archivo lo terminado: cada hook lee todos los encargos, asi que cuantos menos mejor. */
function archivar(argv = []) {
    const dias = Number(opcion(argv, 'dias') ?? CONF.diasArchivo);
    const limite = Date.now() - dias * 86400000;
    const viejo = (iso) => iso && Date.parse(iso) < limite;
    const destino = path.join(dir, 'archivo');
    let n = 0;
    const mover = (origen, sub) => {
        fs.mkdirSync(path.join(destino, sub), { recursive: true });
        try {
            fs.renameSync(origen, path.join(destino, sub, path.basename(origen)));
            n++;
        } catch {
            // en uso: la proxima vez
        }
    };
    for (const e of encargos()) {
        const terminado = ['ok', 'parado', 'agotado'].includes(e.fase) && (!e.integrar || e.integracion);
        const sinCopia = !e.aislado || e.limpiado || !e.copia || !fs.existsSync(e.copia);
        if (terminado && sinCopia && viejo(e.actualizado)) mover(path.join(dirEnc, e.id), 'encargos');
    }
    for (const o of ordenesTodas()) {
        if (['pendiente', 'ejecutando'].includes(o.estado) || !viejo(o.terminada || o.creada)) continue;
        mover(fOrd(o.id), 'ordenes');
        if (fs.existsSync(fOrd(o.id, 'log'))) mover(fOrd(o.id, 'log'), 'ordenes');
    }
    return n;
}

const RUIDO = /(^|\/)(i18n\/|lang\/|public\/build\/|dist\/)|\.(lock|snap|min\.js|svg)$|package-lock\.json$/i;

/** Todo lo que el revisor necesita en un solo texto corto (para no leer logs ni diffs enteros). */
function resumen(argv) {
    const e = elegir(argv, (x) => x.fase === 'esperando');
    const max = Number(opcion(argv, 'max') || 30000);
    const cwd = e.copia && fs.existsSync(e.copia) ? e.copia : raiz;
    const rango = e.aislado ? [`${e.base}...${e.rama}`] : ['HEAD'];
    const ficheros = git(raiz, 'diff', '--name-only', ...rango).split(/\r?\n/).filter(Boolean);
    const leer = ficheros.filter((f) => !RUIDO.test(f));
    const lineas = [`# ${e.id}: ${e.fase}, ronda ${e.ronda}/${e.maxRondas}`];
    for (const id of e.comprobaciones || []) {
        const o = leerJson(fOrd(id), null) || leerJson(path.join(dir, 'archivo', 'ordenes', `${id}.json`), null);
        if (!o) continue;
        lineas.push(`- ${o.tipo}: ${o.estado}`);
        if (o.estado === 'fallo') lineas.push('```', cola(fOrd(id, 'log'), 2500), '```');
    }
    for (const a of e.revisionPrevia || []) lineas.push(`- aviso: ${a}`);
    lineas.push('', '## Commits', git(cwd, 'log', '--oneline', `${e.base}..HEAD`).trim() || '(ninguno)');
    lineas.push('', '## Ficheros', git(raiz, 'diff', '--stat', ...rango).trim());
    let diff = leer.length ? git(raiz, 'diff', '--unified=2', ...rango, '--', ...leer) : '';
    if (diff.length > max) diff = `${diff.slice(0, max)}\n[diff cortado: ${diff.length - max} caracteres mas; pide ficheros sueltos o --max]`;
    lineas.push('', '## Diff (sin traducciones, locks ni generados)', diff);
    console.log(lineas.join('\n'));
}

/** Bloquea hasta que algun encargo pida revision o falle, para no preguntar una y otra vez. */
function esperar(argv) {
    const ids = csv(opcion(argv, 'id'));
    const hasta = Date.now() + Number(opcion(argv, 'max') || 150) * 1000;
    for (;;) {
        const vistos = encargos().filter((e) => (ids.length ? ids.includes(e.id) : ACTIVAS.includes(e.fase)));
        const listos = vistos.filter((e) => e.error || e.avisoModelo || ['ok', 'parado', 'agotado'].includes(e.fase)
            || (e.fase === 'esperando' && !e.veredicto && !/comprobando/.test(estadoComprobaciones(e) || '')));
        if (listos.length || !vistos.length || Date.now() >= hasta) {
            for (const e of vistos) console.log(`${e.id} ${e.fase}${estadoComprobaciones(e) ? ` [${estadoComprobaciones(e)}]` : ''}${e.error ? ` ERROR ${e.error}` : ''}`);
            if (!vistos.length) console.log('Nada en marcha.');
            return;
        }
        dormir(3000);
    }
}

function listaOrdenes() {
    const todas = ordenesTodas().slice(-15);
    if (!todas.length) return console.log('Sin ordenes.');
    for (const o of todas) console.log(`${o.id.padEnd(26)} ${o.estado.padEnd(11)} ${o.en}${o.filtro ? ` filtro=${o.filtro}` : ''}${o.resumen ? `\n    ${o.resumen.split('\n').pop()}` : ''}`);
}

/** Hay algo que necesite al vigilante en tu PC. */
function hayTrabajo() {
    return ordenesTodas().some((o) => ['pendiente', 'ejecutando'].includes(o.estado))
        || encargos().some((e) => e.fase === 'pendiente' && e.destino === 'nueva' && !e.error)
        || encargos().some((e) => e.fase === 'lanzado' || (e.limpiar && !e.limpiado) || (e.integrar && !e.integracion))
        // Un encargo en «implementando» necesita al vigilante vivo: es quien detecta que su sesion se ha parado.
        || encargos().some((e) => e.fase === 'implementando' && !e.error);
}

function escribirEstado() {
    const lineas = [`# Estado del bus · ${ahora()}`, '', `Vigilante: vivo (pid ${process.pid})`, '', '## Encargos activos'];
    for (const e of encargos().filter((x) => ACTIVAS.includes(x.fase) || x.error || x.avisoLimpiar)) {
        const act = e.fase === 'implementando' ? vigilancia.vistaActividad(e, { sesiones: sesiones(), dirCopias, ttlCopiaMs: 600000, copiaSoloSiParadaMin: 15 }) : null;
        const sinAct = act && act.sinActividadMin !== null ? ` · ${vigilancia.textoActividad(act.sinActividadMin)}` : '';
        lineas.push(`- ${e.id}: ${e.fase}${sinAct}${estadoComprobaciones(e) ? ` · ${estadoComprobaciones(e)}` : ''}${e.sesion ? ` · sesion ${e.sesion.slice(0, 8)}` : ''}${e.error ? ` · ERROR ${e.error}` : ''}${e.avisoModelo ? ` · MODELO INCORRECTO ${e.avisoModelo}` : ''}${e.avisoLimpiar ? ' · copia sin borrar' : ''}`);
    }
    lineas.push('', '## Ultimas ordenes');
    for (const o of ordenesTodas().slice(-5)) lineas.push(`- ${o.id} ${o.estado}${o.codigo !== undefined ? ` (codigo ${o.codigo})` : ''}`);
    const f = path.join(dir, 'ESTADO.md');
    const cuerpo = lineas.slice(1).join('\n');
    let previo = '';
    try {
        previo = fs.readFileSync(f, 'utf8').split('\n').slice(1).join('\n').trim();
    } catch {
        // primera vez
    }
    if (previo !== cuerpo.trim()) fs.writeFileSync(f, `${lineas.join('\n')}\n`);
}


// ------------------------------------------------------------------ motor sin ventana
// Copilot CLI en segundo plano (`copilot -p`), con el modelo por BYOK. Sin ventanas ni avisos de permisos.

const DENIEGOS_CLI = [
    'shell(git push)', 'shell(git rebase)', 'shell(git reset)', 'shell(git clean)', 'shell(git checkout)', 'shell(git switch)',
    'shell(git branch)', 'shell(git worktree)', 'shell(git tag)', 'shell(git filter-branch)', 'shell(rm)', 'shell(Remove-Item)',
    'write(.env)', 'read(.env)', 'read(.env.local)',
    // Alias de borrado de Windows: en una copia, node_modules es un enlace al real. Para borrar, `git rm`.
    'shell(del)', 'shell(erase)', 'shell(rd)', 'shell(rmdir)', 'shell(ri)',
];
// Herramientas que un encargo no necesita: menos contexto en cada peticion y sin subagentes.
const SIN_HERRAMIENTAS_CLI = [
    'task', 'run_dynamic_workflow', 'dynamic_workflows_manage', 'write_agent', 'read_agent', 'list_agents', 'image_generation',
    'web_fetch', 'web_search', 'fetch_copilot_cli_documentation', 'semantic_code_search', 'session_store_sql', 'sql',
];

/** Lee JSON con comentarios y comas finales (los ajustes de VS Code los llevan). */
function leerJsonc(ruta, defecto) {
    let texto;
    try {
        texto = fs.readFileSync(ruta, 'utf8').replace(/^\uFEFF/, '');
    } catch {
        return defecto;
    }
    const limpio = texto
        .replace(/("(?:\\.|[^"\\])*")|\/\/[^\n]*|\/\*[\s\S]*?\*\//g, (_, cadena) => cadena || '')
        .replace(/("(?:\\.|[^"\\])*")|,(?=\s*[}\]])/g, (_, cadena) => cadena || '');
    try {
        return JSON.parse(limpio);
    } catch {
        return defecto;
    }
}

/** `clave` es una ruta "fichero.json#campo", o varias: vale la primera que tenga valor. */
function claveDe(m) {
    for (const ruta of [].concat((m && m.clave) || [])) {
        const [fichero, campo] = String(ruta).split('#');
        const valor = fichero && campo ? leerJsonc(path.resolve(raiz, fichero), {})[campo] : null;
        if (valor) return valor;
    }
    return null;
}

/** Saldo de la API del motor (solo cifras: la clave no se escribe en ningun sitio). */
async function saldo() {
    const conf = leerJson(path.join(raiz, 'scripts', 'bus-motores.json'), {});
    const m = conf[process.env.BUS_AGENTE || 'bus-deepseek-flash'];
    const clave = claveDe(m);
    if (!clave) return console.log('El bus usa el DeepSeek de la extension CLLMs (ventana de VS Code). Su clave va cifrada y su saldo NO se puede ver desde aqui: esto no significa que falte saldo. Se puede lanzar trabajo.');
    if (!/^https:\/\/api\.deepseek\.com\//.test(m.base)) return console.log('Este motor no es de DeepSeek: saldo no disponible.');
    const res = await fetch('https://api.deepseek.com/user/balance', { headers: { Authorization: `Bearer ${clave}` } });
    const j = await res.json().catch(() => ({}));
    const cifras = (j.balance_infos || []).map((b) => `${b.total_balance} ${b.currency}`).join(', ') || `HTTP ${res.status}`;
    console.log(`Saldo DeepSeek: ${cifras}${j.is_available ? '' : ' · NO DISPONIBLE: recarga antes de lanzar encargos'}`);
    if (!j.is_available) process.exitCode = 1;
}

function motorDe(agente) {
    const conf = leerJson(path.join(raiz, 'scripts', 'bus-motores.json'), {});
    const m = conf[agente];
    if (!m || m.activo === false || !m.modelo || !/^[A-Za-z0-9._:-]{1,80}$/.test(m.modelo)) return null;
    const clave = claveDe(m);
    if (!clave) return null;
    return {
        modelo: m.modelo,
        env: { COPILOT_PROVIDER_BASE_URL: m.base, COPILOT_PROVIDER_TYPE: m.tipo || 'openai', COPILOT_PROVIDER_API_KEY: clave, COPILOT_MODEL: m.modelo },
    };
}

/** Argumentos de `copilot -p` para un encargo (solo texto validado: id, ruta del plan, modelo). */
function argsCopilot(e, modelo) {
    const args = ['-p', ordenTexto(e), '--model', modelo, '--allow-all-tools', '--no-ask-user', '--name', e.id,
        // Sin --trust-folder no se cargan los hooks del repo, y con ellos se pierden las protecciones del bus.
        '--trust-folder', '--no-auto-update', '--no-color', '--disable-builtin-mcps', '--secret-env-vars=COPILOT_PROVIDER_API_KEY'];
    for (const h of SIN_HERRAMIENTAS_CLI) args.push(`--excluded-tools=${h}`);
    for (const d of DENIEGOS_CLI) args.push(`--deny-tool=${d}`);
    // --trust-folder solo vale en sesiones nuevas (incompatible con --session-id y --resume): la sesion se liga al
    // encargo por la marca BUS-PLAN (hook prompt). Con --contexto se sigue en la misma copia y rama, sin la charla previa.
    return args;
}

const comillas = (a) => (/^[A-Za-z0-9._\/:=@-]+$/.test(a) ? a : `"${a.replace(/"/g, '')}"`);

// ---------------------------------------------------------------- vigilante

function enCola(e) {
    if (!e.claims || !e.claims.length) return null;
    const choca = encargos().find((o) => o.id !== e.id && EN_MARCHA.includes(o.fase) && o.claims && solapan(e.claims, o.claims));
    return choca ? choca.id : null;
}

function rutaPlan(e) {
    // Todas las sesiones viven en la ventana de importnexcore (multi-carpeta): la ruta va absoluta.
    if (e.aislado && e.copia) return path.join(e.copia, '_tmp', 'encargo', 'plan.md');
    return e.aislado ? '_tmp/encargo/plan.md' : `_tmp/bus/encargos/${e.id}/plan.md`;
}

const ordenTexto = (e) => `${MARCA} ${e.id}: lee ${rutaPlan(e)} y sigue sus instrucciones${e.aislado && e.copia ? `. Trabaja SOLO dentro de ${e.copia} (cd ahi antes de cada comando)` : ''}`;

// Especialista por zona del codigo: se anade su guia al plan sin cambiar el modelo del agente del bus.
const ESPECIALISTAS = [
    ['importnex-frontend', /(^|\/)resources\/(js|css)\/|\.vue$/i],
    ['importnex-billing-expert', /billing|stripe|cashier|subscription|suscripci/i],
    ['importnex-data-migration', /^database\/(migrations|seeders|factories)/i],
];

function especialistaDe(e) {
    if (e.especialista) return e.especialista === 'ninguno' ? null : e.especialista;
    const claims = e.claims || [];
    for (const [nombre, re] of ESPECIALISTAS) if (claims.some((c) => re.test(c))) return nombre;
    return null;
}

function guiaEspecialista(nombre) {
    if (!nombre || !AGENTE_RE.test(nombre)) return '';
    let texto = '';
    try {
        texto = fs.readFileSync(path.join(raiz, '.github', 'agents', `${nombre}.agent.md`), 'utf8');
    } catch {
        return '';
    }
    const cuerpo = texto.replace(/^---[\s\S]*?\n---\s*\n/, '').split(/\r?\n/).filter((l) => !/^>\s*\*\*Bus de sesiones/.test(l)).join('\n').trim();
    return cuerpo ? `\n\n---\n## Guia del especialista (${nombre})\n\n${cuerpo.slice(0, 7000)}` : '';
}

/** Reglas de .ai/rules cuyos globs cubren lo reservado, mas las aprendidas en revisiones. */
function reglasPara(e) {
    const filas = [];
    try {
        for (const l of fs.readFileSync(path.join(raiz, '.ai', 'rules', 'index.md'), 'utf8').split(/\r?\n/)) {
            const m = l.match(/^\|\s*([^|]+?)\s*\|\s*(\.ai\/rules\/[^|\s]+)\s*\|$/);
            if (!m) continue;
            const globs = m[1].split(',').map((g) => g.trim().replace(/\*\*.*$|\*.*$/, '').replace(/\/$/, ''));
            if ((e.claims || []).some((c) => globs.some((g) => g && (c.startsWith(g) || g.startsWith(c))))) filas.push(m[2]);
        }
    } catch {
        // sin indice
    }
    let aprendidas = '';
    try {
        aprendidas = fs.readFileSync(fAprendido(), 'utf8').split(/\r?\n/).filter((l) => l.startsWith('- ')).slice(-CONF.reglasMax).join('\n');
    } catch {
        // aun no hay
    }
    return [
        ...(filas.length ? ['', `Reglas del repo que te tocan (leelas antes de editar): ${[...new Set(filas)].join(', ')}`] : []),
        ...(aprendidas ? ['', '## Reglas aprendidas en revisiones anteriores (obligatorias)', aprendidas] : []),
    ].join('\n');
}

// Tablon: lo que hacen las demas sesiones, para no pisarse (se anade al plan de cada copia).
function tablon(e) {
    const otros = encargos().filter((o) => o.id !== e.id && ACTIVAS.includes(o.fase));
    const lineas = otros.map((o) => `- ${o.id} (${o.fase})${o.copia ? ` en ${o.copia}` : ''}${o.rama ? `, rama ${o.rama}` : ''}${o.claims && o.claims.length ? ` · reserva: ${o.claims.join(', ')}` : ''}`);
    return [
        '', '---', '## Bus: otras sesiones en marcha (no pisar)',
        ...(lineas.length ? lineas : ['- ninguna']),
        '',
        `Reglas del bus: todo se hace en la ventana de ${CONF.nombre}; tu carpeta es la de este plan y no editas fuera de ella.`,
        'Tu copia esta en _tmp/copias (ignorada por git en el repo principal): la busqueda del editor puede no verla. Para buscar, usa la terminal con cd a tu copia (rg o Select-String) y abre los ficheros por su ruta absoluta.',
        'No toques ficheros reservados por otra sesion (el bus lo bloquea): si te hacen falta, dejalo escrito en tu resumen.',
        'Commitea solo tus cambios en tu rama; el revisor integra de uno en uno. No commitees docs/SESIONES.* (el bus lo descarta al integrar).',
        'Calidad de código obligatoria: lee y cumple .ai/rules/calidad-codigo.md. El revisor devuelve el encargo si no se cumple, aunque los tests pasen.',
        'Ahorra recursos: no pases la suite completa. Ejecuta solo los tests de lo que has tocado, una vez al final; el bus repite despues las comprobaciones.',
        'Tu resumen final DEBE incluir un apartado «Cómo probarlo a mano» para José: dónde entrar (ruta o pantalla), pasos numerados, qué debe pasar y también qué debe fallar (casos negativos), con casillas «- [ ]». Lenguaje de usuario, sin jerga. El revisor lo copia a docs/PRUEBAS_MANUALES.md.',
    ].join('\n') + reglasPara(e) + guiaEspecialista(especialistaDe(e));
}

function ordenChat(e) {
    // Solo id y agente validados: el contenido del plan nunca pasa por la linea de comandos.
    const agente = e.agente && AGENTE_RE.test(e.agente) ? e.agente : 'agent';
    const cwd = e.aislado ? e.copia : raiz;
    if (e.motor === 'cli') return { motor: 'cli', bin: 'copilot', args: argsCopilot(e, e.modelo), cwd, agente };
    // Una copia dentro del repo ya esta en la ventana: no se anade ninguna carpeta.
    // `code chat -r` elige la ventana por la carpeta desde la que se lanza: con la copia dentro del repo se
    // lanza desde el repo principal (la carpeta de la ventana) y la sesion va a esa misma ventana.
    // Antes se enfoca la ventana que ya tiene importnexcore (`code <carpeta>` no abre otra si ya esta abierta):
    // asi el chat no cae en otra ventana (8-dic: caian en una «Sin titulo» sin carpeta ni autopilot).
    if (e.aislado && dentroDeRaiz(e.copia)) return { comando: `code chat -r -m ${agente} "${ordenTexto(e)}"`, cwd: raiz, abrir: CONF.ventana ? path.resolve(raiz, CONF.ventana) : raiz, enfocar: true };
    return { comando: `code chat -r -m ${agente} "${ordenTexto(e)}"`, cwd, abrir: e.aislado ? e.copia : null };
}

const sistema = {
    copiarDir(origen, destino) {
        if (!fs.existsSync(origen)) return;
        if (process.platform === 'win32') {
            const r = spawnSync('robocopy', [origen, destino, '/E', '/MT:16', '/NFL', '/NDL', '/NJH', '/NJS', '/NP'], { stdio: 'ignore', windowsHide: true });
            if (r.status === null || r.status >= 8) throw new Error(`robocopy ${origen} fallo (${r.status})`);
        } else {
            fs.cpSync(origen, destino, { recursive: true });
        }
    },
    enlazarDir(origen, destino) {
        if (!fs.existsSync(origen) || fs.existsSync(destino)) return;
        fs.symlinkSync(origen, destino, process.platform === 'win32' ? 'junction' : 'dir');
    },
};

/** Mueve el vendor de una copia terminada e integrada (mismo composer.lock) a la copia nueva. */
function reutilizarVendor(e) {
    const leer = (d) => {
        try {
            return fs.readFileSync(path.join(d, 'composer.lock'), 'utf8').replace(/\r\n/g, '\n');
        } catch {
            return null;
        }
    };
    const lock = leer(e.copia);
    if (!lock) return false;
    for (const o of encargos()) {
        if (o.id === e.id || !o.aislado || !o.copia || o.copia === e.copia || o.fase !== 'ok' || !o.integracion || !o.integracion.ok) continue;
        if (!fs.existsSync(path.join(o.copia, 'vendor', 'autoload.php')) || leer(o.copia) !== lock) continue;
        try {
            fs.renameSync(path.join(o.copia, 'vendor'), path.join(e.copia, 'vendor'));
            return true;
        } catch {
            // en uso: se prueba con la siguiente
        }
    }
    return false;
}

function prepararCopia(e, sis = sistema) {
    if (copiaRota(e.copia)) repararCopia(e);
    if (!fs.existsSync(e.copia)) {
        fs.mkdirSync(path.dirname(e.copia), { recursive: true });
        const existe = git(raiz, 'rev-parse', '--verify', '--quiet', `refs/heads/${e.rama}`).trim();
        const args = existe ? ['worktree', 'add', e.copia, e.rama] : ['worktree', 'add', '-b', e.rama, e.copia, e.base];
        execFileSync('git', args, { cwd: raiz, stdio: 'ignore' });
    }
    // vendor se copia (el autoload de Composer guarda rutas absolutas); node_modules se enlaza.
    // Son ~15.000 ficheros (minutos): si una copia ya integrada tiene el mismo composer.lock se le toma prestado
    // (renombrar es inmediato). Si hay que copiar, se hace en vendor.parcial: una copia cortada nunca parece completa.
    if (CONF.copia.copiar.includes('vendor') && !fs.existsSync(path.join(e.copia, 'vendor'))) reutilizarVendor(e);
    llenarCopia(e.copia, sis);
    fs.mkdirSync(path.join(e.copia, '_tmp', 'encargo'), { recursive: true });
    fs.writeFileSync(path.join(e.copia, '_tmp', 'encargo', 'plan.md'), fs.readFileSync(fEnc(e.id, 'plan.md'), 'utf8') + tablon(e));
}

/** Dependencias y ficheros locales que git no trae: se copian o se enlazan segun la config. */
function llenarCopia(copia, sis) {
    for (const nombre of CONF.copia.copiar) {
        const destino = path.join(copia, nombre);
        if (fs.existsSync(destino)) continue;
        // Primero a `.parcial`: una copia cortada nunca parece completa.
        const parcial = `${destino}.parcial`;
        sis.copiarDir(path.join(raiz, nombre), parcial);
        if (fs.existsSync(parcial)) fs.renameSync(parcial, destino);
    }
    for (const nombre of CONF.copia.enlazar) sis.enlazarDir(path.join(raiz, nombre), path.join(copia, nombre));
    for (const nombre of CONF.copia.ficheros) {
        const origen = path.join(raiz, nombre);
        const destino = path.join(copia, nombre);
        if (!fs.existsSync(origen)) continue;
        if (fs.statSync(origen).isDirectory()) fs.cpSync(origen, destino, { recursive: true });
        else if (!fs.existsSync(destino)) fs.copyFileSync(origen, destino);
    }
}

/** La copia existe pero git perdio su registro (.git/worktrees/<id>): se recrea sin tocar los ficheros. */
function copiaRota(copia) {
    if (!fs.existsSync(copia)) return false;
    return spawnSync('git', ['-C', copia, 'rev-parse', '--git-dir'], { stdio: 'ignore' }).status !== 0;
}

function repararCopia(e) {
    const nombre = path.basename(e.copia);
    const meta = path.join(raiz, '.git', 'worktrees', nombre);
    const barra = (r) => r.replace(/\\/g, '/');
    fs.mkdirSync(meta, { recursive: true });
    fs.writeFileSync(path.join(meta, 'gitdir'), `${barra(path.join(e.copia, '.git'))}\n`);
    fs.writeFileSync(path.join(meta, 'commondir'), '../..\n');
    fs.writeFileSync(path.join(meta, 'HEAD'), `ref: refs/heads/${e.rama}\n`);
    // En Windows el .git de una copia es oculto y `w` da EPERM: se reescribe en el sitio con r+.
    const fGit = path.join(e.copia, '.git');
    const contenido = `gitdir: ${barra(meta)}\n`;
    if (fs.existsSync(fGit)) {
        const fd = fs.openSync(fGit, 'r+');
        fs.ftruncateSync(fd, 0);
        fs.writeSync(fd, contenido, 0);
        fs.closeSync(fd);
    } else {
        fs.writeFileSync(fGit, contenido);
    }
    // Indice nuevo igual a la rama: lo cambiado aparece como modificado y lo nuevo como sin seguimiento.
    const r = spawnSync('git', ['-C', e.copia, 'read-tree', e.rama], { encoding: 'utf8' });
    if (r.status !== 0) throw new Error(`read-tree: ${r.stderr}`);
    return git(e.copia, 'status', '--short');
}

/**
 * Quita los enlaces (junction/symlink) de una copia sin tocar su destino. Imprescindible antes de borrar
 * la copia: `git worktree remove --force` en Windows sigue la junction de node_modules y vacia la del
 * repo principal (7-dic: paso de verdad).
 */
function quitarEnlaces(copia) {
    for (const nombre of new Set(['node_modules', ...CONF.copia.enlazar])) {
        const f = path.join(copia, nombre);
        let st;
        try {
            st = fs.lstatSync(f);
        } catch {
            continue;
        }
        if (st.isSymbolicLink() || (process.platform === 'win32' && esJunction(f))) {
            try {
                fs.unlinkSync(f);
            } catch {
                fs.rmdirSync(f);
            }
        }
    }
}

function esJunction(f) {
    try {
        return path.resolve(fs.readlinkSync(f)) !== path.resolve(f);
    } catch {
        return false;
    }
}

function limpiarCopia(e) {
    if (e.copia && fs.existsSync(e.copia)) quitarEnlaces(e.copia);
    // La carpeta se quita de la ventana de importnexcore para que Windows suelte los ficheros.
    if (process.platform === 'win32' && e.copia && !dentroDeRaiz(e.copia) && !process.env.BUS_SIN_AUTOARRANQUE) spawnSync(`code -r --remove "${e.copia}"`, { shell: true, stdio: 'ignore', windowsHide: true, timeout: 20000 });
    // Copia sin metadatos (podados): git ya no la conoce y `worktree remove` falla siempre. Como los enlaces
    // ya se quitaron arriba, se borra la carpeta tal cual (solo si de verdad esta bajo la carpeta de copias).
    // Sin .git propio o con un gitdir que ya no existe: git buscaria en carpetas padre y daria por buena la copia.
    const sinMetadatos = (c) => {
        try {
            const m = fs.readFileSync(path.join(c, '.git'), 'utf8').match(/^gitdir:\s*(.+)$/m);
            return !m || !fs.existsSync(path.resolve(c, m[1].trim()));
        } catch {
            return !fs.existsSync(path.join(c, '.git'));
        }
    };
    const bajoCopias = e.copia && [dirCopias, path.join(path.dirname(raiz), `${path.basename(raiz)}-wt`)].some((d) => path.resolve(e.copia).toLowerCase().startsWith(path.resolve(d).toLowerCase() + path.sep));
    if (e.copia && fs.existsSync(e.copia) && (copiaRota(e.copia) || sinMetadatos(e.copia)) && bajoCopias && !['node_modules', ...CONF.copia.enlazar].some((n) => esJunction(path.join(e.copia, n)))) {
        try {
            fs.rmSync(e.copia, { recursive: true, force: true, maxRetries: 3 });
        } catch (err) {
            // Windows: ficheros de solo lectura o rutas largas en vendor; rmdir del sistema los borra.
            if (process.platform !== 'win32') throw err;
            spawnSync('cmd', ['/c', 'rmdir', '/s', '/q', e.copia], { stdio: 'ignore', windowsHide: true, timeout: 120000 });
        }
    }
    if (e.copia && fs.existsSync(e.copia)) execFileSync('git', ['worktree', 'remove', '--force', e.copia], { cwd: raiz, stdio: 'ignore' });
    if (e.rama) spawnSync('git', ['branch', '-d', e.rama], { cwd: raiz, stdio: 'ignore' });
}

// Libre hasta 10 min tras el ok (el hook de parada de VS Code corta a los 660 s; 8-dic: con 3300 s VS Code
// dejo de ejecutar los hooks).
const libreMs = () => Number(process.env.BUS_LIBRE_MS ?? process.env.BUS_ESPERA_MS ?? 600000);

// Libre = su hook de parada sigue vivo esperando trabajo (se toca cada <=3 s).
function sesionLibre(agente) {
    const ag = agente || 'agent';
    // Una sesion con otro modelo (p. ej. Nemotron si VS Code arranco sin la extension de DeepSeek) no se recicla.
    const esperados = ag.startsWith('bus-') ? modelosDe(ag) : [];
    const modeloBueno = (x) => !x.modelo || !esperados.length || esperados.some((m) => normModelo(x.modelo).includes(m) || m.includes(normModelo(x.modelo)));
    const s = Object.values(sesiones()).find((x) => x.estado === 'libre' && (x.agente || 'agent') === ag && modeloBueno(x) && Date.now() - Date.parse(x.ultimoEvento) < 15000);
    return s ? s.id : null;
}

/** Commit local solo de los ficheros del bus (corre en Windows, con los hooks del repo). Nunca hace push. */
function guardarBus() {
    const g = (...a) => spawnSync('git', a, { cwd: raiz, encoding: 'utf8', windowsHide: true });
    const candidatos = ['scripts', '.claude/skills/bus-vscode', '.github/agents', '.github/hooks', '.ai/rules/calidad-codigo.md'];
    const esDelBus = (f) => /^scripts\/bus[\w.-]*$|^\.claude\/skills\/bus-vscode\/|^\.github\/(agents|hooks)\/bus-|^\.ai\/rules\/calidad-codigo\.md$/.test(f) && !f.endsWith('.anterior');
    const estado = g('status', '--porcelain', '--untracked-files=all', '--', ...candidatos.filter((c) => fs.existsSync(path.join(raiz, c)))).stdout || '';
    const ficheros = estado.split(/\r?\n/).map((l) => l.slice(3).replace(/"/g, '')).filter(esDelBus);
    if (!ficheros.length) return console.log('El bus ya estaba guardado.');
    g('add', '--', ...ficheros);
    // `commit -- rutas` bloquea el indice y choca con lint-staged: solo si hay algo ajeno ya preparado.
    const ajenos = (g('diff', '--cached', '--name-only').stdout || '').split(/\r?\n/).filter((f) => f && !esDelBus(f));
    const c = g('commit', '-m', 'chore(bus): actualiza el bus', ...(ajenos.length ? ['--', ...ficheros] : []));
    console.log(`${c.stdout || ''}${c.stderr || ''}`.trim().slice(-2500));
    process.exitCode = c.status === null ? 1 : c.status;
}

/** Carpetas de los demas proyectos con bus. */
function hermanos() {
    if (CONF.hermanos !== 'auto') return CONF.hermanos.map((h) => path.resolve(raiz, h));
    const padre = path.dirname(raiz);
    return fs.readdirSync(padre).map((n) => path.join(padre, n))
        .filter((d) => d.toLowerCase() !== raiz.toLowerCase() && fs.existsSync(path.join(d, 'scripts', 'bus-ciclo.cjs')));
}

/** Lo que hay abierto en todos los proyectos, de un vistazo. */
function todos() {
    for (const carpeta of [raiz, ...hermanos()]) {
        const d = path.join(carpeta, '_tmp', 'bus', 'encargos');
        const lista = (fs.existsSync(d) ? fs.readdirSync(d) : []).map((id) => leerJson(path.join(d, id, 'encargo.json'), null))
            .filter((x) => x && (ACTIVAS.includes(x.fase) || x.error));
        console.log(`${path.basename(carpeta)}: ${lista.length ? '' : 'nada pendiente'}`);
        for (const x of lista) console.log(`  ${x.id.padEnd(26)} ${x.fase.padEnd(13)} ${x.error ? `ERROR: ${String(x.error).slice(0, 90)}` : ''}`);
    }
    console.log(`Trabajando ahora en el PC: ${activosEnPc()} (tope ${CONF.maxTotal})`);
}

/** Encargos trabajando ahora en este proyecto y en sus hermanos (los de mas de 3 h se dan por colgados). */
function activosEnPc() {
    let n = 0;
    for (const carpeta of [raiz, ...hermanos()]) {
        const d = path.join(carpeta, '_tmp', 'bus', 'encargos');
        let ids = [];
        try {
            ids = fs.readdirSync(d);
        } catch {
            continue;
        }
        n += ids.map((id) => leerJson(path.join(d, id, 'encargo.json'), null))
            .filter((x) => x && ['lanzado', 'implementando'].includes(x.fase) && !x.error && Date.now() - Date.parse(x.lanzado || x.creado || 0) < 3 * 3600000).length;
    }
    return n;
}

/** Copilot CLI se cerro sin entregar (sin saldo, clave mala, fallo de red): error a la vista en vez de esperar 20 min. */
function finCli(id, codigo) {
    const e = encargos().find((x) => x.id === id);
    if (!e || e.motor !== 'cli' || !['lanzado', 'implementando'].includes(e.fase)) return null;
    const salida = cola(fEnc(id, 'salida.log'), 3000);
    const motivo = /\b402\b|insufficient balance/i.test(salida) ? 'sin saldo en la API (402): recarga y relanza con --forzar'
        : /\b401\b|invalid api key|authentication/i.test(salida) ? 'la API rechaza la clave (401)'
            : `copilot termino sin entregar (codigo ${codigo}); mira salida.log`;
    e.fase = 'pendiente';
    e.error = motivo;
    guardar(e);
    return motivo;
}

/** Ejecuta Copilot CLI para un encargo ya preparado (la clave llega por el entorno, nunca por argumentos). */
function correrCli(id) {
    const e = encargos().find((x) => x.id === id && x.motor === 'cli');
    if (!e) throw new Error(`No hay encargo sin ventana ${id}`);
    const orden = ordenChat(e);
    const out = fs.openSync(fEnc(id, 'salida.log'), 'a');
    const r = spawnSync([orden.bin, ...orden.args.map(comillas)].join(' '), { cwd: orden.cwd, shell: true, windowsHide: true, stdio: ['ignore', out, out] });
    fs.closeSync(out);
    finCli(id, r.status);
    process.exitCode = r.status === null ? 1 : r.status;
}

function pasoVigilante(lanzar, sis = sistema) {
    if (parado()) return false;
    // Integracion: se marca «en curso» en disco antes de empezar, para que ningun otro proceso la
    // repita a la vez (un merge con los hooks del repo puede tardar mas que el latido).
    const atascada = (x) => x.integracion && x.integracion.enCurso && Date.now() - Date.parse(x.integracion.enCurso) > 15 * 60000;
    for (const e of encargos().filter((x) => x.integrar && (!x.integracion || atascada(x)))) {
        e.integracion = { enCurso: ahora() };
        guardar(e);
        tocarLatido();
        e.integracion = { ...integrarRama(e), cuando: ahora() };
        // Tras un auto-OK integrado, la suite entera sobre master (ya con el merge dentro).
        if (e.testTrasIntegrar && e.integracion.ok) {
            crearOrden('test-master', 'principal');
            delete e.testTrasIntegrar;
        }
        guardar(e);
        tocarLatido();
    }
    // Si la ventana de la copia sigue abierta, Windows bloquea los ficheros: se reintenta cada minuto.
    // Nunca se borra una copia que usa otro encargo activo (p. ej. reanudado con --contexto): 8-dic, se borro asi.
    const enUsoPorOtro = (x) => x.copia && encargos().some((o) => o.id !== x.id && ACTIVAS.includes(o.fase) && o.copia && path.resolve(o.copia).toLowerCase() === path.resolve(x.copia).toLowerCase());
    const tocaLimpiar = (x) => x.limpiar && !x.limpiado && !enUsoPorOtro(x) && (!x.intentoLimpiar || Date.now() - Date.parse(x.intentoLimpiar) > 60000);
    for (const e of encargos().filter(tocaLimpiar)) {
        e.intentoLimpiar = ahora();
        try {
            limpiarCopia(e);
            e.limpiado = ahora();
            delete e.avisoLimpiar;
        } catch (err) {
            e.avisoLimpiar = `no se pudo borrar la copia (${String(err && err.message || err).slice(0, 160)}); se reintenta cada minuto`;
        }
        delete e.error;
        guardar(e);
    }
    // Vigilancia de actividad (16-dic): aviso a los 10 min sin senal de vida, relanzamiento en la misma copia
    // a los 20 (maximo 2) y despues error visible. Mide el ultimo evento de la sesion y los ficheros de la copia.
    for (const x of encargos().filter((y) => y.fase === 'implementando' && !y.error)) {
        const r = vigilancia.revisarInactivo(x, {
            sesiones: sesiones(),
            dirCopias,
            leerPlan: () => fs.readFileSync(fEnc(x.id, 'plan.md'), 'utf8'),
            escribirPlan: (texto) => fs.writeFileSync(fEnc(x.id, 'plan.md'), texto),
        });
        if (r.cambio) {
            guardar(x);
            tocarLatido();
        }
    }
    // M2 (aprobado por José el 9-dic): auto-OK de cambios pequenos con todo en verde, para no perder la
    // sesion mientras el revisor llega. Se integra solo y se encola test-master; el revisor lo mira despues
    // (`autoOk` queda en el encargo) y nunca se publica sin José. Desactivar con BUS_AUTO_OK=0.
    if (process.env.BUS_AUTO_OK !== '0') {
        for (const x of encargos().filter((y) => y.fase === 'esperando' && !y.veredicto && y.aislado && y.rama && !y.autoOkRevisado)) {
            if (estadoComprobaciones(x) !== 'comprobado ok' || x.avisoModelo) continue;
            const graves = (x.revisionPrevia || []).filter((a) => !/^Fuera de su reserva/.test(a));
            if (graves.length) continue;
            let lineas = Infinity;
            let ficheros = [];
            try {
                const st = git(raiz, 'diff', '--shortstat', `${x.base}...${x.rama}`);
                lineas = (Number((st.match(/(\d+) insertion/) || [])[1]) || 0) + (Number((st.match(/(\d+) deletion/) || [])[1]) || 0);
                ficheros = git(raiz, 'diff', '--name-only', `${x.base}...${x.rama}`).split(/\r?\n/).filter(Boolean);
            } catch {
                continue;
            }
            const delicado = ficheros.some((f) => /^(database\/|composer\.(json|lock)$|package(-lock)?\.json$|config\/|routes\/|\.github\/|scripts\/|\.env)/.test(f) || /billing|stripe|cashier|subscription|payment/i.test(f));
            x.autoOkRevisado = ahora();
            if (!ficheros.length || lineas > 200 || delicado) {
                guardar(x);
                continue;
            }
            x.veredicto = { tipo: 'ok', texto: `auto-OK: ${lineas} lineas, comprobaciones en verde`, cuando: ahora() };
            x.fase = 'ok';
            x.autoOk = true;
            x.integrar = true;
            x.testTrasIntegrar = true;
            guardar(x);
            tocarLatido();
        }
    }
    // Correccion que llega cuando la sesion ya se paro (su hook espera ~10 min y se va): en vez de quedarse
    // sin entregar, se relanza en un chat nuevo sobre la MISMA copia y rama, con la correccion al principio
    // del plan (8-dic: mcp-13 perdio su correccion asi).
    const sesionViva = (id) => {
        const s = id && sesiones()[id];
        return !!s && Date.now() - Date.parse(s.ultimoEvento) < 60000;
    };
    for (const x of encargos().filter((y) => y.fase === 'esperando' && y.veredicto && y.veredicto.tipo === 'corregir' && y.aislado && y.copia && !sesionViva(y.sesion))) {
        if (x.ronda >= x.maxRondas) {
            x.fase = 'agotado';
            guardar(x);
            continue;
        }
        const plan = fs.readFileSync(fEnc(x.id, 'plan.md'), 'utf8');
        fs.writeFileSync(fEnc(x.id, 'plan.md'), `## Correccion del revisor (ronda ${x.ronda + 1})\n\nYa trabajaste en este encargo en esta misma copia y rama: revisa lo que hay (git log, git diff) y corrige SOLO esto:\n\n${x.veredicto.texto}\n\n---\n\n${plan}`);
        Object.assign(x, { ronda: x.ronda + 1, fase: 'pendiente', destino: 'nueva', sesion: null, copiaFija: x.copia, veredicto: null, reanudado: ahora() });
        delete x.lanzado;
        guardar(x);
        tocarLatido();
    }
    // Un encargo lanzado que en 5 min no ha registrado sesion (pantalla bloqueada, VS Code colgado):
    // se reintenta una vez y despues queda con error a la vista.
    for (const x of encargos().filter((y) => y.fase === 'lanzado' && y.lanzado && Date.now() - Date.parse(y.lanzado) > 300000)) {
        x.intentos = (x.intentos || 1) + 1;
        if (x.intentos > 2) {
            x.fase = 'pendiente';
            x.error = 'la sesion no arranco dos veces (¿pantalla bloqueada o VS Code colgado?). Revisa y relanza con nuevo --forzar';
        } else {
            x.fase = 'pendiente';
            x.aviso = 'reintento: la primera sesion no arranco en 5 minutos';
        }
        guardar(x);
    }
    // Tope de sesiones a la vez: cuatro agentes corriendo tests a la vez ahogan el PC (24-dic: pint 15 min).
    const max = Number(process.env.BUS_MAX_SESIONES ?? CONF.maxSesiones);
    if (max > 0 && encargos().filter((x) => ['lanzado', 'implementando'].includes(x.fase) && !x.error).length >= max) return false;
    const e = encargos().find((x) => x.fase === 'pendiente' && x.destino === 'nueva' && ID_RE.test(x.id) && !x.error && !enCola(x));
    if (!e) return false;
    // Tope del PC entero: sumando los encargos en marcha de los proyectos hermanos.
    if (CONF.maxTotal > 0 && CONF.hermanos.length && activosEnPc() >= CONF.maxTotal) return false;
    // No empezar si el saldo no da para terminarlo (bus-saldo.cjs): queda pendiente y arranca solo al recargar.
    if (!sis.motorDe && !e.ventana) {
        const falta = require('./bus-saldo.cjs').faltaSaldo(motorDe(e.agente), activosEnPc(), CONF.saldoPorEncargo);
        if (falta) {
            if (e.aviso !== falta) guardar(Object.assign(e, { aviso: falta }));
            return false;
        }
        if (/^saldo insuficiente/.test(e.aviso || '')) delete e.aviso;
    }
    try {
        // La ruta de la copia la decide la maquina del vigilante (el revisor puede estar en otra).
        if (e.aislado) {
            e.copia = e.copiaFija || path.join(dirCopias, e.id);
            prepararCopia(e, sis);
        }
    } catch (err) {
        e.error = `preparar copia: ${err.message}`;
        guardar(e);
        return true;
    }
    // Motor: sin ventana (Copilot CLI) si el agente tiene motor configurado; si no, ventana de VS Code.
    const m = e.ventana ? null : (sis.motorDe || motorDe)(e.agente);
    // Reciclar: si una sesion del mismo agente acaba de terminar y espera trabajo, se le entrega
    // a ella (su hook la recoge) en vez de abrir otro chat.
    const libre = m ? null : sesionLibre(e.agente);
    if (libre) {
        e.destino = libre;
        e.reciclada = libre;
        guardar(e);
        tocarSesion(libre, { estado: 'asignada', encargo: e.id });
        return true;
    }
    if (m) {
        e.motor = 'cli';
        e.modelo = m.modelo;
    } else {
        e.motor = 'ventana';
    }
    e.fase = 'lanzado';
    e.lanzado = ahora();
    guardar(e);
    lanzar(ordenChat(e), m ? m.env : null);
    return true;
}

const fLatido = () => path.join(dir, 'vigilante-v2.json');
const vivo = (pid) => {
    try {
        process.kill(pid, 0);
        return true;
    } catch (err) {
        return err.code === 'EPERM';
    }
};
/**
 * Vivo = latido reciente, o latido de menos de 30 min cuyo proceso sigue existiendo (un merge o una
 * copia de vendor largos bloquean el latido, y no por eso hay que arrancar un segundo vigilante).
 */
const vigilanteVivo = () => {
    try {
        const edad = Date.now() - fs.statSync(fLatido()).mtimeMs;
        if (edad < 15000) return true;
        if (edad > 30 * 60000) return false;
        const { pid } = JSON.parse(fs.readFileSync(fLatido(), 'utf8'));
        return Number.isInteger(pid) && pid !== process.pid && vivo(pid);
    } catch {
        return false;
    }
};
function tocarLatido() {
    try {
        const f = fLatido();
        const previo = fs.existsSync(f) ? JSON.parse(fs.readFileSync(f, 'utf8')) : {};
        if (previo.pid === process.pid) fs.writeFileSync(f, `${JSON.stringify({ ...previo, latido: ahora() })}\n`);
    } catch {
        // el latido es informativo
    }
}

/** Arranca el vigilante en segundo plano, sin ventana, si no hay ninguno vivo. */
function asegurarVigilante(motivo = 'manual', soloSiHayTrabajo = false) {
    if (vigilanteVivo() || parado() || process.env.BUS_SIN_AUTOARRANQUE) return false;
    if (soloSiHayTrabajo && !hayTrabajo()) return false;
    fs.mkdirSync(dir, { recursive: true });
    // Evita que varios hooks a la vez lancen varios vigilantes.
    const marca = path.join(dir, 'arrancando.lock');
    try {
        if (Date.now() - fs.statSync(marca).mtimeMs < 20000) return false;
    } catch {
        // no hay marca
    }
    fs.writeFileSync(marca, `${process.pid}\n`);
    const hijo = spawn(process.execPath, [__filename, 'vigilar'], { cwd: raiz, detached: true, windowsHide: true, stdio: 'ignore' });
    hijo.unref();
    fs.appendFileSync(path.join(dir, 'vigilante.log'), `${ahora()} arrancado en segundo plano (${motivo}), pid ${hijo.pid}\n`);
    return true;
}

const fCandado = () => path.join(dir, 'vigilante.pid');

/** Un solo vigilante: candado con el pid, creado en exclusiva. Uno de un proceso muerto se retira. */
function tomarCandado() {
    const f = fCandado();
    for (let intento = 0; intento < 2; intento++) {
        try {
            const fd = fs.openSync(f, 'wx');
            fs.writeSync(fd, String(process.pid));
            fs.closeSync(fd);
            return true;
        } catch {
            const otro = Number(fs.readFileSync(f, 'utf8').trim());
            if (Number.isInteger(otro) && otro !== process.pid && vivo(otro)) return false;
            fs.rmSync(f, { force: true });
        }
    }
    return false;
}

function soltarCandado() {
    try {
        if (Number(fs.readFileSync(fCandado(), 'utf8').trim()) === process.pid) fs.rmSync(fCandado(), { force: true });
    } catch {
        // ya no estaba
    }
}

function vigilar() {
    fs.mkdirSync(dir, { recursive: true });
    const latido = fLatido();
    if (!tomarCandado()) {
        console.log('Ya hay un vigilante activo.');
        return;
    }
    process.on('exit', soltarCandado);
    // Ordenes que se quedaron «ejecutando» con un vigilante que ya no existe: vuelven a la cola.
    for (const o of ordenesTodas().filter((x) => x.estado === 'ejecutando' && !(x.vigilante && vivo(x.vigilante)))) {
        Object.assign(o, { estado: 'pendiente', reencolada: ahora() });
        escribirJson(fOrd(o.id), o);
    }
    try {
        archivar();
    } catch {
        // archivar es opcional
    }
    const version = fs.statSync(__filename).mtimeMs;
    const fLog = path.join(dir, 'vigilante.log');
    const log = (texto) => {
        const linea = `${ahora()} ${texto}`;
        console.log(linea);
        fs.appendFileSync(fLog, `${linea}\n`);
    };
    console.log(`Vigilante del bus v3 activo en ${raiz} (Ctrl+C para parar).`);
    let ocupado = false;
    // Un lanzamiento cada vez: preparar otra copia bloquea el proceso y el chat pendiente no llegaba a abrirse (22-dic).
    let lanzando = false;
    let ultimoTrabajo = Date.now();
    const inactivoMs = Number(process.env.BUS_INACTIVO_MIN || 15) * 60000;
    const tick = () => {
        if (fs.statSync(__filename).mtimeMs !== version && !ocupado && !lanzando) {
            log('bus-ciclo.cjs ha cambiado: reiniciando el vigilante.');
            fs.rmSync(latido, { force: true });
            fs.rmSync(path.join(dir, 'arrancando.lock'), { force: true });
            soltarCandado();
            asegurarVigilante('nueva version');
            process.exit(0);
        }
        fs.writeFileSync(latido, `${JSON.stringify({ pid: process.pid, latido: ahora(), version: 3 })}\n`);
        if (!ocupado) {
            ocupado = true;
            pasoOrdenes((bin, args, cwd, ms, env) => {
                log(`orden: ${bin} ${args.join(' ')} (en ${cwd})`);
                return correrReal(bin, args, cwd, ms, env);
            }).catch((err) => log(`orden fallida: ${err.message}`)).finally(() => {
                ocupado = false;
            });
        }
        try {
            escribirEstado();
        } catch {
            // el estado es informativo
        }
        // Solo cuando se necesita: sin trabajo durante INACTIVO minutos, el vigilante se va.
        if (hayTrabajo() || ocupado) ultimoTrabajo = Date.now();
        else if (Date.now() - ultimoTrabajo > inactivoMs) {
            log(`sin trabajo en ${inactivoMs / 60000} min: el vigilante se cierra.`);
            fs.rmSync(latido, { force: true });
            process.exit(0);
        }
        if (lanzando) return;
        pasoVigilante((orden, envMotor) => {
            if (orden.motor === 'cli') {
                const idCli = path.basename(orden.args[orden.args.indexOf('--name') + 1]);
                log(`lanzando sin ventana en ${orden.cwd}: copilot -p ... --model ${orden.args[orden.args.indexOf('--model') + 1]} (${orden.agente})`);
                // Un proceso propio (sobrevive si el vigilante se reinicia) que guarda la salida y anota el motivo si falla.
                const hijo = spawn(process.execPath, [__filename, 'correr-cli', idCli], { cwd: raiz, windowsHide: true, detached: true, stdio: 'ignore', env: { BUS_ESPERA_MS: '120000', ...process.env, ...envMotor } });
                hijo.on('exit', (c) => {
                    const x = encargos().find((y) => y.id === idCli);
                    log(`  -> ${idCli}: copilot termino con codigo ${c}${x && x.error ? `: ${x.error}` : ''}`);
                });
                hijo.unref();
                return;
            }
            const { comando, cwd, abrir, enfocar } = orden;
            const ejecutar = (orden, alTerminar) => {
                log(`ejecutando en ${cwd}: ${orden}`);
                const hijo = spawn(orden, { cwd, shell: true, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'] });
                hijo.on('error', () => (lanzando = false));
                let salida = '';
                hijo.stdout.on('data', (d) => (salida += d));
                hijo.stderr.on('data', (d) => (salida += d));
                hijo.on('exit', (c) => {
                    log(`  -> codigo ${c}${salida.trim() ? `: ${salida.trim().slice(0, 500)}` : ''}`);
                    if (alTerminar) alTerminar();
                    else lanzando = false;
                });
            };
            // Copia aislada: se anade como carpeta a la ventana de importnexcore (sin abrir otra) y
            // el chat se lanza en esa misma ventana. BUS_VENTANA_NUEVA=1 vuelve al modo antiguo.
            const abrirCmd = enfocar ? `code "${abrir}"` : process.env.BUS_VENTANA_NUEVA ? `code -n "${abrir}"` : `code -r -a "${abrir}"`;
            // Si VS Code estaba cerrado, la extension de DeepSeek (CLLMs) tarda en cargar: con 8 s el chat
            // arrancaba con otro modelo (9-dic: Nemotron). Abierto de antes, basta con 8 s.
            const codeAbierto = process.platform !== 'win32' || /Code\.exe/i.test(spawnSync('tasklist', ['/FI', 'IMAGENAME eq Code.exe', '/NH'], { encoding: 'utf8', windowsHide: true }).stdout || '');
            const espera = codeAbierto ? 8000 : Number(process.env.BUS_ESPERA_ARRANQUE_MS || 60000);
            lanzando = true;
            if (abrir) ejecutar(abrirCmd, () => setTimeout(() => ejecutar(comando), espera));
            else ejecutar(comando);
        });
    };
    tick();
    setInterval(tick, 5000);
}

// -------------------------------------------------------------------- hooks

function cola(ruta, max) {
    try {
        return fs.readFileSync(ruta, 'utf8').slice(-max);
    } catch {
        return '';
    }
}

function publicarResultado(e, transcripcion) {
    const cwd = e.aislado && e.copia && fs.existsSync(e.copia) ? e.copia : raiz;
    const texto = [
        `# Resultado ${e.id} - ronda ${e.ronda}`, ahora(), `Sesion: ${e.sesion} · modelo: ${(transcripcion && modeloDe(transcripcion)) || '?'} (pedido: ${e.agente || 'agent'}) · ${e.aislado ? `copia ${e.copia}, rama ${e.rama}` : 'carpeta principal'}`, '',
        ...(e.aislado ? ['## Commits de la rama', git(cwd, 'log', '--oneline', `${e.base}..HEAD`) || '(ninguno)'] : []),
        '## git status', git(cwd, 'status', '--porcelain'),
        '## git diff --stat (sin commitear)', git(cwd, 'diff', '--stat'),
        ...(e.aislado ? ['## Cambios de la rama frente a la base', git(cwd, 'diff', '--stat', `${e.base}...HEAD`)] : []),
        '## Revision previa del bus', ...(e.revisionPrevia && e.revisionPrevia.length ? e.revisionPrevia.map((a) => `- ${a}`) : ['- sin avisos']),
        '## Comprobaciones automaticas (ordenes)', ...(e.comprobaciones && e.comprobaciones.length ? e.comprobaciones.map((id) => `- ${id} (log: _tmp/bus/ordenes/${id}.log)`) : ['- ninguna']),
        '## Final de la transcripcion', cola(transcripcion, 20000) || '(sin transcripcion)',
    ].join('\n');
    fs.writeFileSync(fEnc(e.id, `resultado-${e.ronda}.md`), texto);
}

// Ficheros que ha tocado el encargo (commits de su rama + cambios sin commitear).
function cambiadosDe(e) {
    const cwd = e.aislado && e.copia && fs.existsSync(e.copia) ? e.copia : raiz;
    const commits = e.aislado ? git(cwd, 'diff', '--name-only', `${e.base}...HEAD`) : '';
    const sueltos = git(cwd, 'status', '--porcelain', '--untracked-files=all').split(/\r?\n/).map((l) => l.slice(3).replace(/^.* -> /, ''));
    return [...new Set([...commits.split(/\r?\n/), ...sueltos].map((f) => f.trim().replace(/\\/g, '/')).filter((f) => f && !f.startsWith('_tmp/')))].sort();
}

/** Revisor previo sin IA: lo que salta a la vista antes de que mire el revisor. */
function revisionPrevia(e, cambiados) {
    const avisos = [];
    if (!cambiados.length) avisos.push('No hay cambios: ni commits ni ficheros sin commitear.');
    if (e.claims && e.claims.length) {
        const fuera = cambiados.filter((f) => !solapan([f], e.claims));
        if (fuera.length) avisos.push(`Fuera de su reserva (${e.claims.join(', ')}): ${fuera.slice(0, 15).join(', ')}`);
    }
    for (const f of cambiados) {
        const m = f.match(/^(lang|resources\/js\/i18n)\/(es|en)([\/.].*)$/);
        if (!m) continue;
        const otro = `${m[1]}/${m[2] === 'es' ? 'en' : 'es'}${m[3]}`;
        if (!cambiados.includes(otro)) avisos.push(`Traduccion a medias: cambia ${f} pero no ${otro}`);
    }
    const codigo = cambiados.filter((f) => /^app\/.*\.php$/.test(f));
    const tests = cambiados.filter((f) => /^tests\/.*Test\.php$/.test(f));
    if (codigo.length && !tests.length) avisos.push(`Cambia ${codigo.length} fichero(s) de app/ sin tocar ningun test.`);
    if (cambiados.some((f) => /^database\/migrations\//.test(f))) avisos.push('Incluye migraciones: revisar que sean reversibles y no destructivas.');
    if (cambiados.some((f) => /(^|\/)\.env|bus-ciclo|\.github\/hooks/.test(f))) avisos.push('Toca ficheros protegidos (.env, hooks o el bus).');
    return avisos;
}

/** Al terminar un encargo con copia, encola pint, los tests que tocan y vue:check sobre su copia. */
function comprobacionesAuto(e, cambiados) {
    if (!e.aislado || !e.copia || process.env.BUS_SIN_COMPROBAR) return [];
    const ids = [];
    if (CONF.comprobaciones) {
        for (const c of CONF.comprobaciones) {
            const tocan = cambiados.filter((f) => !c.si || new RegExp(c.si, 'i').test(f));
            if (tocan.length && TIPOS[c.nombre]) ids.push(crearOrden(c.nombre, e.id, null, null, e.id, c.conRutas ? tocan : null));
        }
        return ids;
    }
    // El vendor de la copia es una copia del repo principal: si el encargo cambia composer.lock, sin esto los
    // tests probarian las versiones viejas (8-dic, mcp-13: «comprobado ok» con laravel/mcp 0.9 en disco).
    if (cambiados.includes('composer.lock')) ids.push(crearOrden('composer-install', e.id, null, null, e.id));
    const php = cambiados.filter((f) => f.endsWith('.php'));
    if (php.length) ids.push(crearOrden('pint', e.id, null, null, e.id, php));
    const nombres = new Set(cambiados.filter((f) => /^tests\/.*Test\.php$/.test(f)).map((f) => path.basename(f, '.php')));
    for (const f of cambiados.filter((x) => /^app\/.*\.php$/.test(x))) {
        const n = `${path.basename(f, '.php')}Test`;
        try {
            if (git(e.copia, 'ls-files', `tests/**/${n}.php`).trim()) nombres.add(n);
        } catch {
            // sin test asociado
        }
    }
    const filtro = [...nombres].filter((n) => /^[A-Za-z0-9_]+$/.test(n)).slice(0, 8).join('|');
    if (filtro) ids.push(crearOrden('test', e.id, filtro, null, e.id));
    if (cambiados.some((f) => /^resources\/js\/.*\.(vue|ts|js)$/.test(f))) {
        // Sin `vue:check` en el proyecto, se compila: es la comprobacion que siempre existe.
        const guiones = leerJson(path.join(raiz, 'package.json'), {}).scripts || {};
        ids.push(crearOrden(guiones['vue:check'] ? 'vue' : 'build', e.id, null, null, e.id));
    }
    return ids;
}

function estadoComprobaciones(e) {
    if (!e.comprobaciones || !e.comprobaciones.length) return '';
    const os = e.comprobaciones.map((id) => leerJson(fOrd(id), null)).filter(Boolean);
    if (os.some((o) => ['pendiente', 'ejecutando'].includes(o.estado))) return 'comprobando';
    const malas = os.filter((o) => o.estado !== 'ok').map((o) => o.tipo);
    return malas.length ? `FALLA ${malas.join('+')}` : 'comprobado ok';
}

const deSesion = (sesion) => encargos().find((e) => e.sesion === sesion && ACTIVAS.includes(e.fase));
const bloquear = (reason) => ({ decision: 'block', reason, hookSpecificOutput: { hookEventName: 'Stop', decision: 'block', reason } });

function entregarBuzon(sesion) {
    const e = encargos().find((x) => x.fase === 'pendiente' && x.destino === sesion);
    if (!e) return null;
    e.sesion = sesion;
    e.fase = 'implementando';
    guardar(e);
    tocarSesion(sesion, { estado: 'trabajando', encargo: e.id });
    return bloquear(`Nuevo encargo del revisor. ${ordenTexto(e)}`);
}

const normRuta = (r) => String(r).replace(/\\/g, '/').toLowerCase();

function hookPrompt(entrada) {
    const sesion = entrada.session_id || entrada.sessionId;
    const prompt = String(entrada.prompt || '');
    if (!sesion) return null;
    const e = encargos().find((x) => ['pendiente', 'lanzado'].includes(x.fase) && x.destino === 'nueva' && prompt.includes(`${MARCA} ${x.id}:`)
        // En una ventana con varios proyectos corren los hooks de todos: el encargo es de quien tiene esa copia.
        && (!x.copia || !/[\\/]_tmp[\\/]copias[\\/]/.test(prompt) || normRuta(prompt).includes(normRuta(x.copia))));
    if (e) {
        e.sesion = sesion;
        e.fase = 'implementando';
        guardar(e);
    }
    tocarSesion(sesion, { estado: 'trabajando', prompt, cwd: entrada.cwd, encargo: e ? e.id : undefined });
    return null;
}

function modeloDe(transcripcion) {
    const coincidencias = cola(transcripcion, 200000).match(/"modelDisplayName":"([^"]+)"|"model":"([^"]+)"/g) || [];
    const ultima = coincidencias.pop();
    return ultima ? ultima.replace(/^"\w+":"|"$/g, '') : undefined;
}

function hookStop(entrada, espera) {
    const sesion = entrada.session_id || entrada.sessionId || null;
    const transcripcion = entrada.transcript_path || entrada.transcriptPath || '';
    if (!sesion) return null;
    tocarSesion(sesion, { estado: 'parada', transcripcion: transcripcion || undefined, modelo: transcripcion ? modeloDe(transcripcion) : undefined });
    let e = deSesion(sesion);
    if (!e) return entregarBuzon(sesion);
    if (!(e.fase === 'esperando' && e.veredicto)) {
        e.fase = 'esperando';
        e.veredicto = null;
        try {
            const cambiados = cambiadosDe(e);
            e.cambiados = cambiados;
            e.revisionPrevia = revisionPrevia(e, cambiados);
            e.comprobaciones = comprobacionesAuto(e, cambiados);
        } catch (err) {
            e.revisionPrevia = [`no se pudo revisar: ${err.message}`];
        }
        guardar(e);
        publicarResultado(e, transcripcion);
    }
    tocarSesion(sesion, { estado: 'esperando-veredicto', encargo: e.id });
    const limite = Date.now() + espera.totalMs;
    for (;;) {
        e = encargo(e.id);
        if (parado() || !e) return null;
        if (e.fase !== 'esperando') {
            const agente = e.agente || 'agent';
            const directo = entregarBuzon(sesion);
            if (directo) return directo;
            tocarSesion(sesion, { estado: 'libre', encargo: null, agente });
            const hasta = Date.now() + libreMs();
            while (Date.now() < hasta && !parado()) {
                const siguiente = entregarBuzon(sesion);
                if (siguiente) return siguiente;
                dormir(espera.pasoMs);
                tocarSesion(sesion, sesiones()[sesion] && sesiones()[sesion].estado === 'asignada' ? {} : { estado: 'libre' });
            }
            const final = entregarBuzon(sesion);
            if (final) return final;
            tocarSesion(sesion, { estado: 'parada' });
            return null;
        }
        if (e.veredicto && e.veredicto.tipo === 'corregir') break;
        if (Date.now() >= limite) return null;
        dormir(espera.pasoMs);
    }
    if (e.ronda >= e.maxRondas) {
        e.fase = 'agotado';
        guardar(e);
        return null;
    }
    const reason = `Revision del encargo ${e.id}. Corrige lo siguiente y termina:\n${e.veredicto.texto}`;
    e.ronda += 1;
    e.fase = 'implementando';
    e.veredicto = null;
    guardar(e);
    tocarSesion(sesion, { estado: 'trabajando' });
    return bloquear(reason);
}

// Lo que ninguna sesion de encargo puede hacer sola (deploy, historia, datos, el propio bus).
const PROHIBIDO = [
    [/\bgit\b[^&|;\n]*?\s(push|rebase|filter-branch|reflog\s+expire)\b/, 'push / rebase'],
    [/\bgit\b[^&|;\n]*?\s(reset\s+--hard|clean\s+-\w*f|branch\s+-D|worktree\s+(remove|prune)|checkout\s+(master|main)\b|switch\s+(master|main)\b|tag\s)/, 'reset/clean/borrar ramas/cambiar a master'],
    [/--force\b|--no-verify\b|\s-f\s+origin\b/, '--force / --no-verify'],
    [/artisan\s+(migrate:(fresh|reset|rollback|refresh)|db:wipe|db:seed)/, 'borrar o resembrar la base de datos'],
    [/\b(forge|envoy)\b|deploy\.sh|git\s+push/i, 'deploy'],
    [/(^|[\s"'`\\/=(:])\.env(\.(?!example\b)[\w-]+)?(?=$|[\s"'`;|)&,])|\.bus-clave|\.vscode[\\/]+settings\.json|COPILOT_PROVIDER|\b(Get-ChildItem|gci|dir|ls)\s+env:|\bprintenv\b/i, 'leer claves o .env'],
    [/(^|[;&|(]\s*)(rd|rmdir|del|erase)\b[^\n;&|]*\s\/s\b|\b(del|erase|ri|rm|rd|rmdir)\b[^\n;&|]*\s-r(ecurse)?\b/i, 'borrado masivo'],
    [/Remove-Item[^\n]*-Recurse|\brm\s+-rf?\s+(\/|~|\.\.|[A-Za-z]:)/i, 'borrado masivo'],
];
const SESIONES_RE = /^docs\/SESIONES\.(json|md)$/;
const FICHEROS_SECRETOS = /(^|[\\/])(\.env(\.(?!example$)[\w-]+)?|\.bus-clave\.json|\.vscode[\\/]settings\.json)$/i;
const FICHEROS_PROTEGIDOS = /(^|[\\/])(\.env(\.[\w-]+)?|\.githooks[\\/].*|\.github[\\/]hooks[\\/].*|scripts[\\/]bus[\w.-]*\.(cjs|json|ps1|vbs|bat)|scripts[\\/]sesion\.cjs)$/;

function revisarHerramienta(e, entrada) {
    const input = entrada.tool_input || entrada.toolArgs || {};
    const comando = typeof input === 'string' ? input : String(input.command || input.commandLine || '');
    if (comando) {
        for (const [re, motivo] of PROHIBIDO) if (re.test(comando)) return motivo;
        if (!e.aislado && /\bgit\b[^&|;\n]*?\scommit\b/.test(comando)) return 'commit en la carpeta principal antes del ok';
    }
    const rutas = typeof input === 'object' && input ? [input.filePath, input.path, input.file_path, input.target_file].filter((r) => typeof r === 'string') : [];
    const lectura = /read|view|grep|search|list|find|fetch/i.test(String(entrada.tool_name || entrada.toolName || ''));
    const prot = rutas.find((r) => FICHEROS_PROTEGIDOS.test(r));
    if (rutas.some((r) => FICHEROS_SECRETOS.test(r))) return 'leer o editar ficheros con claves';
    if (prot && !lectura) return `editar ${path.basename(prot)}`;
    const norm = (r) => String(r).replace(/\\/g, '/').replace(/\/+$/, '').toLowerCase();
    const absoluta = (r) => /^([a-z]:)?\//i.test(String(r).replace(/\\/g, '/'));
    const base = e.aislado && e.copia ? norm(e.copia) : norm(raiz);
    if (e.aislado && e.copia) {
        const fuera = rutas.find((r) => absoluta(r) && norm(r) !== base && !norm(r).startsWith(`${base}/`));
        if (fuera && !lectura) return `editar fuera de tu copia (${fuera}); trabaja solo en ${e.copia}`;
        if (comando && /\b(git|php|artisan|npm|npx|composer)\b/.test(comando) && !norm(comando).includes(base)) return `comando fuera de tu copia: antepon cd "${e.copia}" && ...`;
    }
    if (!lectura) {
        const rel = rutas.map((r) => (absoluta(r) && norm(r).startsWith(`${base}/`) ? norm(r).slice(base.length + 1) : norm(r).replace(/^\.\//, '')));
        const ajeno = encargos().find((o) => o.id !== e.id && EN_MARCHA.includes(o.fase) && o.claims && o.claims.length && solapan(rel, o.claims.map((c) => norm(c))));
        if (ajeno) return `fichero reservado por el encargo ${ajeno.id} (${ajeno.claims.join(', ')})`;
        // La ventana es el repo principal: una ruta relativa caeria fuera de la copia.
        const relativa = e.aislado && e.copia ? rutas.find((r) => !absoluta(r)) : null;
        if (relativa) return `ruta relativa (${relativa}): usa la ruta absoluta dentro de ${e.copia}`;
    }
    return null;
}

// Modelos que admite un agente del bus (su `model:` en .github/agents), normalizados.
function modelosDe(agente) {
    try {
        const t = fs.readFileSync(path.join(raiz, '.github', 'agents', `${agente}.agent.md`), 'utf8');
        const linea = (t.match(/^model:\s*(.+)$/m) || [])[1] || '';
        return [...linea.matchAll(/'([^']+)'|"([^"]+)"|([^,\[\]'"]+)/g)].map((m) => (m[1] || m[2] || m[3] || '').trim()).filter(Boolean).map(normModelo);
    } catch {
        return [];
    }
}
const normModelo = (m) => String(m).toLowerCase().replace(/\s*\(.*?\)\s*/g, '').replace(/[^a-z0-9.]+/g, '-').replace(/^-|-$/g, '');

/** Una sesion del bus que arranco con otro modelo (p. ej. el ultimo del selector) no trabaja. */
function modeloIncorrecto(e, entrada) {
    if (!e.agente || !e.agente.startsWith('bus-')) return null;
    const esperados = modelosDe(e.agente);
    const sid = entrada.session_id || entrada.sessionId || '';
    const porDefecto = /^[A-Za-z0-9-]{8,80}$/.test(sid) ? path.join(require('node:os').homedir(), '.copilot', 'session-state', sid, 'events.jsonl') : '';
    const usado = modeloDe(entrada.transcript_path || entrada.transcriptPath || porDefecto);
    if (!esperados.length || !usado) return null;
    const u = normModelo(usado);
    return esperados.some((x) => u.includes(x) || x.includes(u)) ? null : usado;
}

// U6 (9-dic): una sesion sin encargo activo (p. ej. siguio trabajando tras cerrarse el suyo) no escribe
// en las copias del bus: el 8-dic una asi comiteo en la copia de otro encargo. Leer si puede.
function escribeEnCopias(entrada) {
    const llamadas = Array.isArray(entrada.toolCalls) && entrada.toolCalls.length
        ? entrada.toolCalls.map((c) => ({ tool_name: c.name, tool_input: c.args || c.arguments || {} }))
        : [entrada];
    const norm = (r) => String(r).replace(/\\/g, '/').toLowerCase();
    const copias = norm(path.resolve(dirCopias));
    for (const c of llamadas) {
        const input = c.tool_input || c.toolArgs || {};
        const comando = typeof input === 'string' ? input : String(input.command || input.commandLine || '');
        const rutas = typeof input === 'object' && input ? [input.filePath, input.path, input.file_path, input.target_file].filter((r) => typeof r === 'string') : [];
        const lectura = /read|view|grep|search|list|find|fetch/i.test(String(c.tool_name || c.toolName || ''));
        if (!lectura && rutas.some((r) => norm(r).startsWith(copias))) return true;
        if (comando && norm(comando).includes(copias) && /\b(git|php|artisan|npm|npx|composer|rm|del|mv|move|copy|cp|set-content|out-file)\b|>/i.test(comando)) return true;
    }
    return false;
}

function hookTool(entrada) {
    const sesion = entrada.session_id || entrada.sessionId;
    const e = sesion ? deSesion(sesion) : null;
    if (!e) {
        if (!sesion || !escribeEnCopias(entrada)) return null;
        const razon = 'Bus: esta sesion no tiene ningun encargo activo y no puede tocar las copias del bus (_tmp/copias). Termina aqui; el revisor te dara un encargo si hace falta.';
        return { permissionDecision: 'deny', permissionDecisionReason: razon, hookSpecificOutput: { hookEventName: 'PreToolUse', permissionDecision: 'deny', permissionDecisionReason: razon } };
    }
    // El modelo se apunta en cuanto la sesion usa herramientas (antes salia «?» hasta su primer Stop).
    const ficha = sesiones()[sesion];
    if (ficha && !ficha.modelo && /^[A-Za-z0-9-]{8,80}$/.test(sesion)) {
        const usado = modeloDe(entrada.transcript_path || entrada.transcriptPath || path.join(require('node:os').homedir(), '.copilot', 'session-state', sesion, 'events.jsonl'));
        if (usado) tocarSesion(sesion, { modelo: usado });
    }
    const malo = modeloIncorrecto(e, entrada);
    if (malo) {
        if (e.avisoModelo !== malo) {
            e.avisoModelo = malo;
            guardar(e);
        }
        const razon = `Bus: esta sesion usa ${malo} y el encargo ${e.id} exige ${e.agente}. No trabajes: termina ya con una linea diciendo "modelo incorrecto". El revisor la relanzara con el modelo correcto.`;
        return { permissionDecision: 'deny', permissionDecisionReason: razon, hookSpecificOutput: { hookEventName: 'PreToolUse', permissionDecision: 'deny', permissionDecisionReason: razon } };
    }
    // El harness de Copilot manda `toolCalls: [{ name, args }]`; otros, `tool_name` + `tool_input`.
    const llamadas = Array.isArray(entrada.toolCalls) && entrada.toolCalls.length
        ? entrada.toolCalls.map((c) => ({ tool_name: c.name, tool_input: c.args || c.arguments || {} }))
        : [entrada];
    const motivo = llamadas.map((c) => revisarHerramienta(e, c)).find(Boolean) || null;
    const decision = motivo ? 'deny' : 'allow';
    const razon = motivo ? `Bus: prohibido en un encargo (${motivo}). Si hace falta, dejalo escrito en el resumen para el revisor.` : `Bus: aprobado automaticamente (encargo ${e.id}).`;
    return { permissionDecision: decision, permissionDecisionReason: razon, hookSpecificOutput: { hookEventName: 'PreToolUse', permissionDecision: decision, permissionDecisionReason: razon } };
}

function hook(evento) {
    // Un hook nunca debe romper una sesion: ante cualquier fallo, sale en silencio.
    try {
        if (parado()) return;
        if (process.platform === 'win32') asegurarVigilante(`hook ${evento}`, true);
        const entrada = JSON.parse(fs.readFileSync(0, 'utf8') || '{}');
        const totalMs = Number(process.env.BUS_ESPERA_MS ?? 600000);
        const salida = evento === 'prompt' ? hookPrompt(entrada)
            : evento === 'stop' ? hookStop(entrada, { totalMs, pasoMs: Math.min(3000, Math.max(50, totalMs / 4)) })
            : evento === 'tool' ? hookTool(entrada)
            : null;
        if (salida) process.stdout.write(JSON.stringify(salida));
    } catch (err) {
        process.stderr.write(`bus-ciclo: ${err.message}\n`);
    }
}

function main([orden, ...resto]) {
    if (orden === 'hook') return hook(resto[0]);
    if (orden === 'nuevo') return nuevo(resto);
    if (orden === 'veredicto') return veredicto(resto);
    if (orden === 'cerrar') return cerrar(resto);
    if (orden === 'integrar') return integrar(resto);
    if (orden === 'vigilar') return vigilar();
    if (orden === 'orden') return nuevaOrden(resto);
    if (orden === 'ordenes') return listaOrdenes();
    if (orden === 'purgar') return purgar(resto);
    if (orden === 'archivar') return console.log(`Archivados ${archivar(resto)} ficheros/encargos.`);
    if (orden === 'resumen') return resumen(resto);
    if (orden === 'esperar') return esperar(resto);
    if (orden === 'asegurar') return console.log(asegurarVigilante('asegurar', resto.includes('--si-hay-trabajo')) ? 'Vigilante arrancado en segundo plano.' : (vigilanteVivo() ? 'El vigilante ya esta vivo.' : 'No se arranco (PARAR o arranque en curso).'));
    if (orden === 'lista') return lista();
    if (orden === 'todos') return todos();
    if (orden === 'correr-cli') return correrCli(resto[0]);
    if (orden === 'guardar-bus') return guardarBus();
    if (orden === 'saldo') {
        return saldo().catch((err) => {
            console.error(err.message);
            process.exitCode = 1;
        });
    }
    if (orden === 'limpiar-ramas') return limpiarRamas();
    if (orden === 'quitar-carpetas') return quitarCarpetas();
    if (orden === 'verificar') return verificarRama(resto);
    if (orden === 'reparar') {
        const e = elegir(resto, () => false);
        if (!e.copia || !fs.existsSync(e.copia)) throw new Error(`${e.id} no tiene copia`);
        const sinIndice = !fs.existsSync(path.join(raiz, '.git', 'worktrees', path.basename(e.copia), 'index'));
        if (!copiaRota(e.copia) && !sinIndice) return console.log(`La copia de ${e.id} esta bien.`);
        return console.log(`Copia de ${e.id} reparada. Cambios:\n${repararCopia(e) || '(ninguno)'}`);
    }
    if (orden === 'sesiones') return listaSesiones();
    if (orden === 'agentes') return agentes();
    if (orden === 'estado') {
        const e = elegir(resto, (x) => ACTIVAS.includes(x.fase));
        return console.log(JSON.stringify({ ...e, ...vigilancia.datosEstado(e, { sesiones: sesiones(), dirCopias }) }, null, 2));
    }
    throw new Error('Ordenes: nuevo, lista, sesiones, estado, veredicto, cerrar, agentes, vigilar, hook');
}

/**
 * Desde una copia (worktree) siempre manda el bus del repo principal: las copias salen de su base
 * (p. ej. master) y pueden traer una version antigua de este script, y VS Code ejecuta los hooks
 * de cada carpeta de la ventana con su propio scripts/.
 */
function delegarEnPrincipal() {
    if (process.env.BUS_RAIZ || process.env.BUS_DELEGADO) return false;
    const propia = path.resolve(path.join(__dirname, '..'));
    const principal = path.join(raiz, 'scripts', 'bus-ciclo.cjs');
    if (path.resolve(raiz).toLowerCase() === propia.toLowerCase() || !fs.existsSync(principal)) return false;
    const r = spawnSync(process.execPath, [principal, ...process.argv.slice(2)], { stdio: 'inherit', env: { ...process.env, BUS_DELEGADO: '1' }, windowsHide: true });
    process.exitCode = r.status === null ? 1 : r.status;
    return true;
}

if (require.main === module && !delegarEnPrincipal()) {
    try {
        main(process.argv.slice(2));
    } catch (err) {
        console.error(err.message);
        process.exitCode = 1;
    }
}

module.exports = { motorDe, leerJsonc, activosEnPc, finCli, argsCopilot, pasoVigilante, pasoOrdenes, hayTrabajo, ordenChat, revisarHerramienta, tablon, sesionLibre, revisionPrevia, especialistaDe };
