'use strict';

/**
 * Vigilancia de actividad de los encargos del bus (16-dic-2026).
 *
 * Modulo sin efectos sobre el estado del bus: calcula la ultima senal de vida de un encargo
 * (ultimo evento de su sesion y ultima modificacion de su copia) y decide si hay que avisar,
 * relanzar o marcar error. `scripts/bus-ciclo.cjs` lo usa en `pasoVigilante`, `lista`,
 * `escribirEstado` y `estado`.
 */

const fs = require('node:fs');
const path = require('node:path');
const { execFileSync, spawnSync } = require('node:child_process');

const AVISO_INACTIVIDAD_MS = 10 * 60000;
const RELANZAR_INACTIVIDAD_MS = 20 * 60000;
const MAX_RELANZAMIENTOS_INACTIVIDAD = 2;
const IGNORAR_EN_COPIA = new Set(['node_modules', 'vendor', '.git', 'storage', '.phpunit.cache', 'public/build', 'bootstrap/cache']);

/** Ruta de la copia del encargo (aunque todavia no se haya preparado). */
function copiaDe(e, dirCopias) {
    if (!e.aislado) {
        return null;
    }
    return e.copia || e.copiaFija || path.join(dirCopias, e.id);
}

const cacheCopias = new Map();

/**
 * Momento (ms) de la ultima modificacion de ficheros de la copia. Se saltan las carpetas pesadas o
 * generadas y los enlaces para no leer ni seguir nada ajeno a la copia. `ttlMs` (0 por defecto)
 * reutiliza el ultimo escaneo durante ese tiempo para no recorrer la copia en cada latido.
 */
function ultimaModificacionCopia(copia, ttlMs = 0) {
    if (!copia) {
        return null;
    }
    if (ttlMs > 0) {
        const guardado = cacheCopias.get(copia);
        if (guardado && Date.now() - guardado.cuando < ttlMs) {
            return guardado.mtime;
        }
    }
    const mtime = escanearCopia(copia);
    if (ttlMs > 0) {
        cacheCopias.set(copia, { cuando: Date.now(), mtime });
    }
    return mtime;
}

function escanearCopia(copia) {
    let raizSt;
    try {
        raizSt = fs.lstatSync(copia);
    } catch {
        return null;
    }
    if (!raizSt.isDirectory() || raizSt.isSymbolicLink()) {
        return null;
    }
    let max = raizSt.mtimeMs;
    const pila = [[copia, '']];
    while (pila.length) {
        const [d, rel] = pila.pop();
        let entradas;
        try {
            entradas = fs.readdirSync(d, { withFileTypes: true });
        } catch {
            continue;
        }
        for (const ent of entradas) {
            const relHijo = rel ? `${rel}/${ent.name}` : ent.name;
            if (IGNORAR_EN_COPIA.has(relHijo)) {
                continue;
            }
            const p = path.join(d, ent.name);
            let st;
            try {
                st = fs.lstatSync(p);
            } catch {
                continue;
            }
            if (st.isSymbolicLink()) {
                continue;
            }
            if (st.mtimeMs > max) {
                max = st.mtimeMs;
            }
            if (st.isDirectory()) {
                pila.push([p, relHijo]);
            }
        }
    }
    return max;
}

const minutosDesde = (ms, ahoraMs = Date.now()) => (Number.isFinite(ms) ? Math.max(0, Math.floor((ahoraMs - ms) / 60000)) : null);

/** Ultimo evento de la sesion, ultima modificacion de la copia y edad de la senal de vida mas reciente. */
function vistaActividad(e, { sesiones = {}, dirCopias = '', ahoraMs = Date.now(), ttlCopiaMs = 0, copiaSoloSiParadaMin = 0 } = {}) {
    const s = e.sesion ? sesiones[e.sesion] : null;
    const eventoMs = s && s.ultimoEvento && Number.isFinite(Date.parse(s.ultimoEvento)) ? Date.parse(s.ultimoEvento) : null;
    const copia = copiaDe(e, dirCopias);
    // Recorrer la copia son miles de lstat sincronos (hasta 100 s con el disco cargado): el vigilante solo lo
    // hace si la sesion lleva un rato sin dar senales.
    const eventoReciente = eventoMs !== null && ahoraMs - eventoMs < copiaSoloSiParadaMin * 60000;
    const copiaMs = copia && !eventoReciente ? ultimaModificacionCopia(copia, ttlCopiaMs) : null;
    const marcas = [eventoMs, copiaMs].filter((ms) => Number.isFinite(ms));
    const ultimaMs = marcas.length ? Math.max(...marcas) : null;
    return {
        ultimoEvento: s && s.ultimoEvento ? s.ultimoEvento : null,
        copia,
        copiaUltimaModificacion: copiaMs === null ? null : new Date(copiaMs).toISOString(),
        eventoHaceMin: minutosDesde(eventoMs, ahoraMs),
        copiaHaceMin: minutosDesde(copiaMs, ahoraMs),
        ultimaMs,
        sinActividadMin: minutosDesde(ultimaMs, ahoraMs),
    };
}

function horaLocal(ms) {
    const d = new Date(ms);
    return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
}

function avisoInactividad(ultimaMs) {
    return `sesion sin actividad desde ${horaLocal(ultimaMs)}`;
}

/**
 * Decide que hacer ante una edad de inactividad (ms) y los relanzamientos ya hechos:
 *  - ninguna: por debajo de 10 min.
 *  - aviso: entre 10 y 20 min (solo se marca `aviso`).
 *  - relanzar: a partir de 20 min, si quedan relanzamientos (devuelve `relanzamiento` 1 o 2).
 *  - error: ya se relanzo el maximo de veces sin exito.
 */
function accionInactividad(edadMs, relanzamientos = 0) {
    if (!Number.isFinite(edadMs) || edadMs <= AVISO_INACTIVIDAD_MS) {
        return { accion: 'ninguna' };
    }
    if (edadMs < RELANZAR_INACTIVIDAD_MS) {
        return { accion: 'aviso' };
    }
    if (relanzamientos >= MAX_RELANZAMIENTOS_INACTIVIDAD) {
        return { accion: 'error' };
    }
    return { accion: 'relanzar', relanzamiento: relanzamientos + 1 };
}

/**
 * Aplica la vigilancia a un encargo: si esta en «implementando» sin error y lleva sin actividad,
 * marca `aviso`, lo relanza en la misma copia y rama (copiaFija) o, tras el maximo de relanzamientos,
 * lo deja parado con `error` visible. Muta `e` y devuelve `{ cambio, accion? }`.
 */
function revisarInactivo(e, opciones = {}) {
    if (e.fase !== 'implementando' || e.error) {
        return { cambio: false };
    }
    const { sesiones = {}, dirCopias = '', leerPlan, escribirPlan } = opciones;
    const ahoraMs = opciones.ahoraMs === undefined ? Date.now() : opciones.ahoraMs;
    // Con sesion activa de verdad (evento reciente) no hace falta recorrer la copia.
    const s = e.sesion ? sesiones[e.sesion] : null;
    const eventoMs = s && s.ultimoEvento && Number.isFinite(Date.parse(s.ultimoEvento)) ? Date.parse(s.ultimoEvento) : null;
    if (eventoMs !== null && ahoraMs - eventoMs <= AVISO_INACTIVIDAD_MS) {
        if (e.aviso && e.aviso.startsWith('sesion sin actividad')) {
            delete e.aviso;
            return { cambio: true };
        }
        return { cambio: false };
    }
    // En produccion se reutiliza el escaneo de la copia unos segundos; con ahoraMs fijo (pruebas), no.
    const ttlCopiaMs = opciones.ahoraMs === undefined ? 600000 : 0;
    const v = vistaActividad(e, { sesiones, dirCopias, ahoraMs, ttlCopiaMs, copiaSoloSiParadaMin: ttlCopiaMs ? 10 : 0 });
    if (v.ultimaMs === null) {
        return { cambio: false };
    }
    const edadMs = ahoraMs - v.ultimaMs;
    const res = accionInactividad(edadMs, Number(e.relanzamientosInactividad || 0));
    if (res.accion === 'ninguna') {
        if (e.aviso && e.aviso.startsWith('sesion sin actividad')) {
            delete e.aviso;
            return { cambio: true };
        }
        return { cambio: false };
    }
    const aviso = avisoInactividad(v.ultimaMs);
    if (res.accion === 'aviso') {
        if (e.aviso === aviso) {
            return { cambio: false };
        }
        e.aviso = aviso;
        return { cambio: true, accion: 'aviso' };
    }
    if (res.accion === 'error') {
        const error = `${aviso}: se relanzo ${MAX_RELANZAMIENTOS_INACTIVIDAD} veces sin exito`;
        if (e.fase === 'parado' && e.error === error) {
            return { cambio: false };
        }
        delete e.aviso;
        e.fase = 'parado';
        e.error = error;
        return { cambio: true, accion: 'error' };
    }
    const plan = typeof leerPlan === 'function' ? leerPlan() : null;
    const nota = '## Aviso del vigilante: la sesion anterior estuvo sin actividad\n\nYa hay trabajo hecho en esta misma copia y rama (revisa `git status` y `git log`). Continua SOLO lo que falte y termina.\n\n---\n\n';
    if (typeof escribirPlan === 'function' && typeof plan === 'string' && !plan.startsWith(nota)) {
        escribirPlan(nota + plan);
    }
    Object.assign(e, {
        fase: 'pendiente',
        destino: 'nueva',
        sesion: null,
        copiaFija: e.copia || e.copiaFija,
        relanzamientosInactividad: res.relanzamiento,
        aviso: `${aviso}; relanzado (${res.relanzamiento}/${MAX_RELANZAMIENTOS_INACTIVIDAD})`,
        reanudado: new Date(ahoraMs).toISOString(),
    });
    delete e.lanzado;
    delete e.intentos;
    delete e.avisoModelo;
    return { cambio: true, accion: 'relanzar' };
}

/** Campos que anade `estado --id X`: edad del ultimo evento y de la ultima modificacion de la copia. */
function datosEstado(e, opciones = {}) {
    const v = vistaActividad(e, opciones);
    return {
        ultimoEvento: v.ultimoEvento,
        ultimoEventoHaceMin: v.eventoHaceMin,
        copiaUltimaModificacion: v.copiaUltimaModificacion,
        copiaHaceMin: v.copiaHaceMin,
        sinActividadHaceMin: v.sinActividadMin,
    };
}

/** Texto «sin actividad hace N min» para `lista` y `ESTADO.md` ('' si no se puede medir). */
function textoActividad(minutos) {
    return minutos === null || minutos === undefined ? '' : `sin actividad hace ${minutos} min`;
}

// ------------------------------------------------------------------ avisos por Telegram (21-dic-2026)
// Nadie se enteraba de que un encargo habia terminado hasta que alguien miraba el bus (21-dic:
// ~40 min esperando revision). Esto avisa al movil una vez por transicion, con `php artisan
// bus:avisar`, y apunta lo avisado en `_tmp/bus/avisados.json`.

/** Ordenes cuyo fallo se avisa al movil: publicar (deploy), migraciones en prod y tests. */
const TIPOS_ORDEN_AVISO = new Set(['publicar', 'migrar-prod', 'test']);

/** Codigo de salida de `php artisan bus:avisar` cuando Telegram no esta configurado. */
const CODIGO_AVISO_SIN_CONFIGURAR = 2;

/**
 * Transiciones que piden aviso y que aun no estan en `avisados` (el mapa de
 * `_tmp/bus/avisados.json`). Devuelve `[{ clave, texto }]`.
 */
function avisosDeTransicion(encargos = [], ordenes = [], avisados = {}) {
    const nuevos = [];
    const anotar = (clave, texto) => {
        if (!Object.prototype.hasOwnProperty.call(avisados || {}, clave)) {
            nuevos.push({ clave, texto });
        }
    };
    for (const e of encargos || []) {
        if (!e || !e.id) {
            continue;
        }
        if (e.fase === 'esperando' && !e.veredicto) {
            // La ronda empieza en 0: si se usa la ronda tal cual, corregir (r0 -> r1) vuelve a avisar.
            anotar(`encargo:${e.id}:esperando:r${e.ronda ?? 0}`, `Encargo ${e.id} terminado, listo para revisar`);
        }
        // Un encargo ya integrado no necesita que nadie lo integre: no se avisa «listo para integrar».
        if (e.fase === 'ok' && !(e.integracion && e.integracion.ok === true)) {
            anotar(`encargo:${e.id}:ok`, `Encargo ${e.id}: veredicto OK, listo para integrar`);
        }
        if (e.integracion && e.integracion.ok === false) {
            anotar(`encargo:${e.id}:integracion-fallida:${e.integracion.cuando || ''}`, `Integración de ${e.id} fallida: hay que completarla a mano`);
        }
    }
    for (const o of ordenes || []) {
        if (!o || !o.id || o.estado !== 'fallo' || !TIPOS_ORDEN_AVISO.has(o.tipo)) {
            continue;
        }
        anotar(`orden:${o.id}:fallo`, `Orden ${o.tipo}: FALLÓ (${o.id})`);
    }
    return nuevos;
}

function leerJsonSeguro(ruta, defecto) {
    try {
        return JSON.parse(fs.readFileSync(ruta, 'utf8'));
    } catch {
        return defecto;
    }
}

function escribirJsonSeguro(ruta, datos) {
    fs.mkdirSync(path.dirname(ruta), { recursive: true });
    const tmp = `${ruta}.${process.pid}.tmp`;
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

function leerEncargosBus(dirBus) {
    try {
        return fs.readdirSync(path.join(dirBus, 'encargos'), { withFileTypes: true })
            .filter((d) => d.isDirectory())
            .map((d) => leerJsonSeguro(path.join(dirBus, 'encargos', d.name, 'encargo.json'), null))
            .filter(Boolean);
    } catch {
        return [];
    }
}

function leerOrdenesBus(dirBus) {
    try {
        return fs.readdirSync(path.join(dirBus, 'ordenes'))
            .filter((f) => f.endsWith('.json'))
            .map((f) => leerJsonSeguro(path.join(dirBus, 'ordenes', f), null))
            .filter(Boolean);
    } catch {
        return [];
    }
}

const idDeClaveAviso = (clave) => {
    const m = /^(?:encargo|orden):([^:]+):/.exec(String(clave));

    return m ? m[1] : null;
};

/** Quita claves de encargos u ordenes que ya no existen (purgados) para que el fichero no crezca. */
function limpiarAvisados(avisados, encargos = [], ordenes = []) {
    const ids = new Set([...(encargos || []).map((e) => e && e.id), ...(ordenes || []).map((o) => o && o.id)].filter(Boolean));
    const limpio = {};
    for (const [clave, valor] of Object.entries(avisados || {})) {
        const id = idDeClaveAviso(clave);
        if (id === null || ids.has(id)) {
            limpio[clave] = valor;
        }
    }

    return limpio;
}

/**
 * Estado que `ejecutar(texto)` puede devolver (los tests inyectan un ejecutor falso):
 *  - `true` o `0`: aviso enviado.
 *  - `CODIGO_AVISO_SIN_CONFIGURAR` (2): Telegram no esta configurado; NO se da por avisado.
 *  - `false` o cualquier otro numero: fallo; tampoco se da por avisado.
 */
function estadoDeEjecucion(r) {
    if (r === true || r === 0) {
        return 'enviado';
    }
    if (r === CODIGO_AVISO_SIN_CONFIGURAR) {
        return 'sin-configurar';
    }

    return 'fallo';
}

/**
 * Ejecuta una pasada de avisos sobre `dir` (`_tmp/bus`): lee encargos y ordenes, mira que
 * transiciones no se han avisado aun, llama a `ejecutar(texto)` por cada una y apunta en
 * `avisados.json` solo las que salieron bien. La primera vez (sin `avisados.json`)
 * apunta lo que ya hay sin avisar, para no soltar de golpe avisos de encargos viejos.
 * Si Telegram no esta configurado (codigo 2) no se apunta nada y se deja un aviso
 * (`avisos-sin-configurar.txt`) para no repetirlo en el log cada pasada; se quita en
 * cuanto hay un envio correcto. Devuelve `{ inicial, marcados, enviados, fallidos,
 * sinConfigurar, avisoSinConfigurar }`.
 */
function pasoAvisos({ dir, ejecutar, ahora = () => new Date().toISOString() } = {}) {
    if (!dir || !fs.existsSync(dir)) {
        return { inicial: false, marcados: 0, enviados: [], fallidos: [], sinConfigurar: [], avisoSinConfigurar: false };
    }
    const f = path.join(dir, 'avisados.json');
    const fSinConfigurar = path.join(dir, 'avisos-sin-configurar.txt');
    const existe = fs.existsSync(f);
    const guardado = leerJsonSeguro(f, {});
    const avisados = guardado && typeof guardado === 'object' && !Array.isArray(guardado) ? { ...guardado } : {};
    const encargos = leerEncargosBus(dir);
    const ordenes = leerOrdenesBus(dir);
    const res = { inicial: !existe, marcados: 0, enviados: [], fallidos: [], sinConfigurar: [], avisoSinConfigurar: false };

    if (!existe) {
        for (const { clave } of avisosDeTransicion(encargos, ordenes, avisados)) {
            avisados[clave] = { cuando: ahora(), inicial: true };
            res.marcados += 1;
        }
        escribirJsonSeguro(f, limpiarAvisados(avisados, encargos, ordenes));

        return res;
    }

    for (const { clave, texto } of avisosDeTransicion(encargos, ordenes, avisados)) {
        let estado = 'fallo';
        try {
            estado = estadoDeEjecucion(typeof ejecutar === 'function' ? ejecutar(texto) : false);
        } catch {
            estado = 'fallo';
        }
        if (estado === 'sin-configurar') {
            res.sinConfigurar.push(clave);
            continue;
        }
        if (estado !== 'enviado') {
            res.fallidos.push(clave);
            continue;
        }
        avisados[clave] = { cuando: ahora(), texto };
        res.enviados.push(clave);
        escribirJsonSeguro(f, limpiarAvisados(avisados, encargos, ordenes));
    }

    const avisadoAntes = fs.existsSync(fSinConfigurar);
    if (res.sinConfigurar.length && !avisadoAntes) {
        res.avisoSinConfigurar = true;
        try {
            fs.writeFileSync(fSinConfigurar, `${ahora()}\n`);
        } catch {
            // sin marca: se repetira el aviso en el log, no se pierde nada
        }
    } else if (!res.sinConfigurar.length && avisadoAntes) {
        try {
            fs.rmSync(fSinConfigurar, { force: true });
        } catch {
            // se quitara en la siguiente pasada
        }
    }

    return res;
}

function raizDelRepo() {
    try {
        const comun = execFileSync('git', ['rev-parse', '--path-format=absolute', '--git-common-dir'], {
            cwd: path.resolve(__dirname, '..'), encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'],
        }).trim();

        return path.dirname(path.resolve(comun));
    } catch {
        return path.resolve(__dirname, '..');
    }
}

/** Manda el aviso con `php artisan bus:avisar "<texto>"` en la raiz del repo (sin shell: respeta los acentos). Devuelve su codigo de salida. */
function ejecutarBusAvisar(raiz, texto) {
    const r = spawnSync('php', ['artisan', 'bus:avisar', String(texto)], {
        cwd: raiz, encoding: 'utf8', windowsHide: true, timeout: 30000, stdio: ['ignore', 'pipe', 'pipe'],
    });

    return typeof r.status === 'number' ? r.status : 1;
}

if (require.main === module) {
    const raiz = path.resolve(process.env.BUS_RAIZ || raizDelRepo());
    const res = pasoAvisos({
        dir: path.join(raiz, '_tmp', 'bus'),
        ejecutar: (texto) => ejecutarBusAvisar(raiz, texto),
    });
    if (res.inicial) {
        console.log(`Avisos del bus: primera pasada; apuntadas ${res.marcados} transiciones sin avisar.`);
    } else {
        if (res.enviados.length || res.fallidos.length) {
            console.log(`Avisos del bus: ${res.enviados.length} enviados, ${res.fallidos.length} fallidos.${res.fallidos.length ? ` Fallidos: ${res.fallidos.join(', ')}` : ''}`);
        }
        if (res.avisoSinConfigurar) {
            console.log(`Avisos del bus: Telegram no está configurado; ${res.sinConfigurar.length} aviso(s) quedan pendientes para cuando se configure (no se vuelve a repetir este aviso).`);
        }
    }
    process.exitCode = res.fallidos.length ? 1 : 0;
}

module.exports = {
    AVISO_INACTIVIDAD_MS,
    RELANZAR_INACTIVIDAD_MS,
    MAX_RELANZAMIENTOS_INACTIVIDAD,
    copiaDe,
    ultimaModificacionCopia,
    minutosDesde,
    vistaActividad,
    horaLocal,
    avisoInactividad,
    accionInactividad,
    revisarInactivo,
    datosEstado,
    textoActividad,
    TIPOS_ORDEN_AVISO,
    CODIGO_AVISO_SIN_CONFIGURAR,
    avisosDeTransicion,
    limpiarAvisados,
    pasoAvisos,
    ejecutarBusAvisar,
};
