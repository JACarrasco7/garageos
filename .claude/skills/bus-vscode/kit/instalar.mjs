#!/usr/bin/env node
// Instala o actualiza el bus en un proyecto. Uso:
//   node instalar.mjs <carpeta> [--nombre x] [--base rama] [--modelos "'A','b'"] [--actualizar] [--doctor]
import fs from 'node:fs';
import path from 'node:path';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const kit = path.dirname(fileURLToPath(import.meta.url));
const argv = process.argv.slice(2);
const opcion = (n) => { const i = argv.indexOf(`--${n}`); return i === -1 ? undefined : argv[i + 1]; };
const destino = path.resolve(argv.find((a, i) => !a.startsWith('--') && !['--nombre', '--base', '--modelos', '--clave'].includes(argv[i - 1])) || '.');
const en = (...p) => path.join(destino, ...p);
const hay = (...p) => fs.existsSync(en(...p));
const leer = (f) => { try { return fs.readFileSync(f, 'utf8'); } catch { return ''; } };
const git = (...a) => spawnSync('git', a, { cwd: destino, encoding: 'utf8' });
const avisos = [];

if (!fs.existsSync(destino)) fallar(`No existe la carpeta ${destino}`);
if (git('rev-parse', '--show-toplevel').status !== 0) fallar('No es un repositorio git. Haz antes: git init && git add -A && git commit -m "base"');
if (git('rev-parse', '--verify', '--quiet', 'HEAD').status !== 0) fallar('El repositorio no tiene ningun commit: haz el primero.');

function fallar(m) { console.error(`ERROR: ${m}`); process.exit(1); }

// ---------------------------------------------------------------- tipo de proyecto
function detectar() {
    const pkg = hay('package.json') ? JSON.parse(leer(en('package.json')) || '{}') : null;
    const guion = (n) => pkg && pkg.scripts && pkg.scripts[n];
    const comp = [];
    const conf = { copia: { copiar: [], enlazar: [], ficheros: ['.env', '.env.local'] } };
    const tipos = [];
    if (pkg) {
        tipos.push('node');
        conf.copia.enlazar.push('node_modules');
        for (const [nombre, script] of [['lint', 'lint'], ['tipos', guion('typecheck') ? 'typecheck' : 'vue:check'], ['tests', 'test']]) {
            if (guion(script) && !/no test specified/.test(guion(script))) comp.push({ nombre, si: '\\.(js|jsx|ts|tsx|vue|svelte|astro|cjs|mjs)$', cmd: ['npm', 'run', script], min: 15 });
        }
    }
    if (hay('artisan')) {
        tipos.unshift('laravel');
        conf.copia.copiar.push('vendor');
        // Las comprobaciones de Laravel van dentro del bus (pint, tests de lo tocado, vue:check).
        return { tipos, conf, comprobaciones: null };
    }
    if (hay('pyproject.toml') || hay('requirements.txt')) {
        tipos.push('python');
        conf.copia.enlazar.push('.venv');
        comp.push({ nombre: 'pytest', si: '\\.py$', cmd: ['python', '-m', 'pytest', '-q'], min: 20 });
    }
    if (hay('pubspec.yaml')) {
        tipos.push('flutter');
        comp.push({ nombre: 'analyze', si: '\\.dart$', cmd: ['flutter', 'analyze'], min: 10 });
        if (hay('test')) comp.push({ nombre: 'fluttertest', si: '\\.dart$', cmd: ['flutter', 'test'], min: 20 });
    }
    if (hay('composer.json') && !hay('artisan')) { tipos.push('php'); conf.copia.copiar.push('vendor'); }
    if (hay('go.mod')) { tipos.push('go'); comp.push({ nombre: 'gotest', si: '\\.go$', cmd: ['go', 'test', './...'], min: 15 }); }
    if (hay('Cargo.toml')) { tipos.push('rust'); comp.push({ nombre: 'cargotest', si: '\\.rs$', cmd: ['cargo', 'test'], min: 20 }); }
    if (!tipos.length) tipos.push('generico');
    if (!comp.length) avisos.push('No he encontrado tests ni lint: añade "comprobaciones" en scripts/bus.config.json o el revisor tendrá que probar a mano.');
    return { tipos, conf, comprobaciones: comp, verificar: comp.map((c) => c.cmd) };
}

// ---------------------------------------------------------------- copiar
function poner(origen, rel, { propio = true, texto } = {}) {
    const dest = en(...rel.split('/'));
    const nuevo = texto ?? fs.readFileSync(origen, 'utf8');
    if (fs.existsSync(dest)) {
        if (leer(dest) === nuevo) return;
        if (!propio) return void avisos.push(`${rel} ya existía: no lo toco.`);
        if (!argv.includes('--actualizar')) return void avisos.push(`${rel} es distinto del kit: usa --actualizar (guarda copia .anterior).`);
        fs.copyFileSync(dest, `${dest}.anterior`);
    }
    fs.mkdirSync(path.dirname(dest), { recursive: true });
    fs.writeFileSync(dest, nuevo);
    console.log(`+ ${rel}`);
}

const det = detectar();
for (const d of [...det.conf.copia.copiar, ...det.conf.copia.enlazar]) if (git('ls-files', d).stdout.trim()) avisos.push(`${d}/ está dentro de git: sácalo (git rm -r --cached ${d}) o las copias irán lentas.`);
const nombre = (opcion('nombre') || path.basename(destino)).toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-|-$/g, '') || 'proyecto';
const ramaActual = git('rev-parse', '--abbrev-ref', 'HEAD').stdout.trim();
const base = opcion('base') || ['main', 'master'].find((r) => git('rev-parse', '--verify', '--quiet', `refs/heads/${r}`).status === 0) || ramaActual;

if (!argv.includes('--doctor')) {
    for (const f of fs.readdirSync(path.join(kit, 'scripts')).filter((x) => !x.endsWith('.test.cjs'))) poner(path.join(kit, 'scripts', f), `scripts/${f}`);
    if (!hay('scripts', 'bus.config.json')) {
        const c = { nombre, base, maxSesiones: 1, hermanos: 'auto', maxTotal: 2, diasArchivo: 3, comprobaciones: det.comprobaciones, verificar: det.verificar ?? null, publicar: null, ordenes: {}, copia: det.conf.copia };
        poner(null, 'scripts/bus.config.json', { texto: `${JSON.stringify(c, null, 2)}\n` });
    }
    if (!hay('scripts', 'bus-motores.json')) {
        // Motor sin ventana: se hereda del primer proyecto vecino que lo tenga activo (misma ruta relativa a la clave).
        const padre = path.dirname(destino);
        const vecino = fs.readdirSync(padre).map((n) => path.join(padre, n, 'scripts', 'bus-motores.json')).find((f) => /"activo":\s*true/.test(leer(f)) && /"clave":\s*"\.\.\//.test(leer(f)));
        const clave = opcion('clave');
        const texto = clave || !vecino
            ? `${JSON.stringify({ 'bus-deepseek-flash': { tipo: 'openai', base: 'https://api.deepseek.com/v1', modelo: 'deepseek-flash', clave: clave || '', activo: !!clave } }, null, 2)}\n`
            : leer(vecino);
        poner(null, 'scripts/bus-motores.json', { texto });
        if (!clave && !vecino) avisos.push('Sin motor: indica --clave "ruta/fichero.json#campo" para trabajar sin ventana (nunca la clave en si).');
    }
    const modelos = opcion('modelos') || "'DeepSeek-V4.1-Flash (CLLMs)', 'DeepSeek-V4.1-Flash', 'deepseek-flash'";
    const agente = leer(path.join(kit, 'plantillas', 'trabajador.agent.md')).replaceAll('{{AGENTE}}', 'bus-deepseek-flash').replace('{{MODELOS}}', modelos).replace('{{NOMBRE}}', nombre);
    poner(null, '.github/agents/bus-deepseek-flash.agent.md', { texto: agente, propio: false });
    poner(null, '.github/hooks/bus-ciclo.json', { texto: `${JSON.stringify({ version: 1, hooks: Object.fromEntries([['UserPromptSubmit', 'prompt', 20], ['PreToolUse', 'tool', 20], ['Stop', 'stop', 660]].map(([ev, a, t]) => [ev, [{ type: 'command', command: `node scripts/bus-ciclo.cjs hook ${a}`, timeoutSec: t }]])) }, null, 4)}\n` });
    poner(path.join(kit, 'plantillas', 'calidad-codigo.md'), '.ai/rules/calidad-codigo.md', { propio: false });
    const skill = path.join(kit, '..', 'SKILL.md');
    if (fs.existsSync(skill)) {
        poner(skill, '.claude/skills/bus-vscode/SKILL.md');
        const copiar = (dir, rel) => { for (const e of fs.readdirSync(dir, { withFileTypes: true })) e.isDirectory() ? copiar(path.join(dir, e.name), `${rel}/${e.name}`) : poner(path.join(dir, e.name), `${rel}/${e.name}`); };
        copiar(kit, '.claude/skills/bus-vscode/kit');
    }
    const gi = leer(en('.gitignore'));
    const faltan = ['_tmp/', '.env', '*.anterior', ...det.conf.copia.copiar.map((d) => `${d}/`), ...det.conf.copia.enlazar].filter((l) => !gi.split(/\r?\n/).some((x) => x.trim().replace(/^\//, '').replace(/\/$/, '') === l.replace(/\/$/, '')));
    if (faltan.length) { fs.writeFileSync(en('.gitignore'), `${gi}${gi && !gi.endsWith('\n') ? '\n' : ''}${faltan.join('\n')}\n`); console.log(`+ .gitignore: ${faltan.join(' ')}`); }
}

// ---------------------------------------------------------------- doctor
const orden = (bin) => spawnSync(process.platform === 'win32' ? 'where' : 'which', [bin], { encoding: 'utf8' }).status === 0;
console.log(`\nProyecto: ${nombre} · tipo: ${det.tipos.join('+')} · rama base: ${base}`);
for (const [ok, texto] of [
    [hay('scripts', 'bus-ciclo.cjs'), 'bus instalado en scripts/'],
    [hay('scripts', 'bus.config.json'), 'scripts/bus.config.json'],
    [hay('.github', 'hooks', 'bus-ciclo.json'), 'hooks de VS Code'],
    [hay('.github', 'agents', 'bus-deepseek-flash.agent.md'), 'agente trabajador'],
    [git('check-ignore', '-q', '_tmp/x').status === 0, '_tmp/ ignorado por git'],
    [orden('git') && orden('node'), 'git y node'],
    [orden('code'), 'comando `code` de VS Code (solo para el modo con ventana; mirar en tu PC)'],
    [orden('copilot'), 'Copilot CLI para trabajar sin ventana (mirar en tu PC): npm i -g @github/copilot'],
    [/"activo":\s*true/.test(leer(en('scripts', 'bus-motores.json'))), 'motor sin ventana activo (scripts/bus-motores.json)'],
]) console.log(`${ok ? 'OK  ' : 'FALTA'} ${texto}`);
if (git('status', '--porcelain').stdout.trim()) avisos.push('Hay cambios sin commitear: commitea el bus antes del primer encargo (las copias parten del último commit).');
for (const a of avisos) console.log(`AVISO ${a}`);
console.log('\nFalta en tu PC, una sola vez: doble clic en scripts\\bus-instalar.bat. Con el motor activo no hace falta abrir VS Code.');
