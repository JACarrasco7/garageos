const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync, spawn } = require('node:child_process');

const SCRIPT = path.join(__dirname, 'bus-ciclo.cjs');

function repo(t) {
    const raiz = fs.mkdtempSync(path.join(os.tmpdir(), 'ciclo-'));
    t.after(() => fs.rmSync(raiz, { recursive: true, force: true }));
    fs.writeFileSync(path.join(raiz, 'p.md'), 'responde HOLA\n');
    const env = { ...process.env, BUS_RAIZ: raiz, BUS_ESPERA_MS: '0', BUS_SIN_AUTOARRANQUE: '1' };
    const run = (args, entrada, extra = {}) =>
        spawnSync(process.execPath, [SCRIPT, ...args], { cwd: raiz, encoding: 'utf8', input: entrada ? JSON.stringify(entrada) : '', env: { ...env, ...extra } });
    const bus = path.join(raiz, '_tmp', 'bus');
    const estado = (id = 'x1') => JSON.parse(fs.readFileSync(path.join(bus, 'encargos', id, 'encargo.json'), 'utf8'));
    const sesiones = () => JSON.parse(fs.readFileSync(path.join(bus, 'sesiones.json'), 'utf8'));
    return { raiz, bus, env, run, estado, sesiones };
}

function asignado(t, id = 'x1', sesion = 'S') {
    const r = repo(t);
    r.run(['nuevo', '--id', id, '--plan', 'p.md', '--rondas', '1', '--en-sitio']);
    r.run(['hook', 'prompt'], { session_id: sesion, prompt: `BUS-PLAN ${id}: lee el plan` });
    return r;
}

const vigilante = (r) => {
    const codigo = `const m=require(${JSON.stringify(SCRIPT)});const l=[];const sis={copiarDir(){},enlazarDir(){}};while(m.pasoVigilante(o=>l.push(o),sis));console.log(JSON.stringify(l))`;
    return JSON.parse(spawnSync(process.execPath, ['-e', codigo], { encoding: 'utf8', env: r.env }).stdout);
};

test('sin encargo los hooks no bloquean nada', (t) => {
    const r = repo(t);
    for (const h of ['prompt', 'stop', 'tool']) {
        const out = r.run(['hook', h], { session_id: 'S' });
        assert.strictEqual(out.status, 0);
        assert.strictEqual(out.stdout, '');
    }
});

test('solo la sesion que recibe el plan queda asignada y todas quedan registradas', (t) => {
    const r = repo(t);
    r.run(['nuevo', '--id', 'x1', '--plan', 'p.md', '--en-sitio']);
    r.run(['hook', 'prompt'], { session_id: 'OTRA', prompt: 'hola mundo' });
    assert.strictEqual(r.estado().sesion, null);
    r.run(['hook', 'prompt'], { session_id: 'S', prompt: 'BUS-PLAN x1: lee' });
    assert.strictEqual(r.estado().sesion, 'S');
    assert.strictEqual(r.run(['hook', 'stop'], { session_id: 'OTRA' }).stdout, '');
    assert.strictEqual(r.estado().fase, 'implementando');
    const s = r.sesiones();
    assert.strictEqual(s.OTRA.titulo, 'hola mundo');
    assert.strictEqual(s.OTRA.estado, 'parada');
    assert.strictEqual(s.S.encargo, 'x1');
});

test('stop publica el resultado y entrega despues la correccion, con limite de rondas', (t) => {
    const r = asignado(t);
    assert.strictEqual(r.run(['hook', 'stop'], { session_id: 'S' }).stdout, '');
    assert.strictEqual(r.estado().fase, 'esperando');
    assert.ok(fs.existsSync(path.join(r.bus, 'encargos', 'x1', 'resultado-0.md')));
    r.run(['veredicto', 'corregir', '--texto', 'responde ADIOS']);
    const out = JSON.parse(r.run(['hook', 'stop'], { session_id: 'S' }).stdout);
    assert.strictEqual(out.decision, 'block');
    assert.match(out.reason, /ADIOS/);
    assert.strictEqual(r.estado().ronda, 1);
    r.run(['hook', 'stop'], { session_id: 'S' });
    r.run(['veredicto', 'corregir', '--texto', 'otra']);
    assert.strictEqual(r.run(['hook', 'stop'], { session_id: 'S' }).stdout, '');
    assert.strictEqual(r.estado().fase, 'agotado');
});

test('el veredicto llega mientras el hook espera', async (t) => {
    const r = asignado(t);
    const hijo = spawn(process.execPath, [SCRIPT, 'hook', 'stop'], { env: { ...r.env, BUS_ESPERA_MS: '8000' } });
    let out = '';
    hijo.stdout.on('data', (d) => (out += d));
    hijo.stdin.end(JSON.stringify({ session_id: 'S' }));
    while (r.estado().fase !== 'esperando') await new Promise((ok) => setTimeout(ok, 50));
    r.run(['veredicto', 'corregir', '--texto', 'en vivo']);
    await new Promise((ok) => hijo.on('close', ok));
    assert.match(out, /en vivo/);
});

test('ok cierra el ciclo y PARAR lo desactiva', (t) => {
    const r = asignado(t);
    r.run(['hook', 'stop'], { session_id: 'S' });
    r.run(['veredicto', 'ok']);
    assert.strictEqual(r.estado().fase, 'ok');
    assert.strictEqual(r.run(['hook', 'stop'], { session_id: 'S' }).stdout, '');
    const s = asignado(t);
    fs.writeFileSync(path.join(s.bus, 'PARAR'), '');
    s.run(['hook', 'stop'], { session_id: 'S' });
    assert.strictEqual(s.estado().fase, 'implementando');
});

test('tool aprueba solo en la sesion del encargo y frena lo peligroso', (t) => {
    const r = asignado(t);
    const llamada = (sesion, command) => r.run(['hook', 'tool'], { session_id: sesion, tool_input: { command } }).stdout;
    assert.match(llamada('S', 'git push origin master'), /deny/);
    assert.match(llamada('S', 'git commit -m x'), /deny/);
    assert.match(llamada('S', 'git merge --continue'), /"allow"/);
    assert.match(llamada('S', 'php artisan migrate:fresh'), /deny/);
    assert.match(llamada('S', 'git reset --hard HEAD~1'), /deny/);
    assert.strictEqual(llamada('OTRA', 'git push'), '');
    const editar = (filePath) => r.run(['hook', 'tool'], { session_id: 'S', tool_name: 'editFile', tool_input: { filePath } }).stdout;
    assert.match(editar('C:/repo/.env'), /deny/);
    assert.match(editar('C:/repo/scripts/bus-ciclo.cjs'), /deny/);
    assert.match(editar('C:/repo/app/Models/Car.php'), /"allow"/);
    const copilot = (command) => r.run(['hook', 'tool'], { sessionId: 'S', toolCalls: [{ name: 'powershell', args: { command } }] }).stdout;
    assert.match(copilot('git push origin bus/x'), /deny/, 'formato toolCalls del harness de Copilot');
    assert.match(copilot('git status'), /"allow"/);
});

test('varios encargos a la vez: una sesion nueva por encargo, cada uno con su agente', (t) => {
    const r = repo(t);
    assert.strictEqual(r.run(['nuevo', '--id', 'a"&calc', '--plan', 'p.md']).status, 1);
    assert.strictEqual(r.run(['nuevo', '--id', 'a1', '--plan', 'p.md', '--agente', 'x;rm']).status, 1);
    r.run(['nuevo', '--id', 'a1', '--plan', 'p.md', '--agente', 'importnex-auditor', '--en-sitio']);
    r.run(['nuevo', '--id', 'b2', '--plan', 'p.md', '--en-sitio']);
    const lanzadas = vigilante(r);
    assert.strictEqual(lanzadas.length, 2);
    assert.match(lanzadas[0].comando, /^code chat -r -m importnex-auditor "BUS-PLAN a1: lee _tmp\/bus\/encargos\/a1\/plan.md/);
    assert.match(lanzadas[1].comando, /^code chat -r -m bus-deepseek-flash "BUS-PLAN b2: /, 'modelo por defecto');
    assert.strictEqual(vigilante(r).length, 0);
    r.run(['hook', 'prompt'], { session_id: 'SA', prompt: 'BUS-PLAN a1: lee' });
    r.run(['hook', 'prompt'], { session_id: 'SB', prompt: 'BUS-PLAN b2: lee' });
    assert.strictEqual(r.estado('a1').sesion, 'SA');
    assert.strictEqual(r.estado('b2').sesion, 'SB');
    r.run(['hook', 'stop'], { session_id: 'SA' });
    r.run(['hook', 'stop'], { session_id: 'SB' });
    assert.strictEqual(r.run(['veredicto', 'ok']).status, 1, 'con dos esperando exige --id');
    r.run(['veredicto', 'ok', '--id', 'b2']);
    assert.strictEqual(r.estado('b2').fase, 'ok');
    assert.strictEqual(r.estado('a1').fase, 'esperando');
});

test('buzon: un encargo para una sesion existente se entrega al terminar su turno, por id corto', (t) => {
    const r = repo(t);
    r.run(['hook', 'prompt'], { session_id: 'abcd1234-ffff', prompt: 'arreglar el login' });
    assert.strictEqual(r.run(['nuevo', '--id', 'm1', '--plan', 'p.md', '--sesion', 'zzzz']).status, 1);
    r.run(['nuevo', '--id', 'm1', '--plan', 'p.md', '--sesion', 'abcd']);
    assert.strictEqual(r.estado('m1').destino, 'abcd1234-ffff');
    assert.strictEqual(vigilante(r).length, 0, 'el vigilante no abre sesion nueva para el buzon');
    assert.strictEqual(r.run(['hook', 'stop'], { session_id: 'OTRA' }).stdout, '');
    const out = JSON.parse(r.run(['hook', 'stop'], { session_id: 'abcd1234-ffff' }).stdout);
    assert.strictEqual(out.decision, 'block');
    assert.match(out.reason, /BUS-PLAN m1: lee _tmp\/bus\/encargos\/m1\/plan.md/);
    assert.strictEqual(r.estado('m1').fase, 'implementando');
});

test('tras el ok, la misma sesion recoge el siguiente encargo de su buzon', (t) => {
    const r = asignado(t);
    r.run(['nuevo', '--id', 'x2', '--plan', 'p.md', '--sesion', 'S', '--forzar']);
    r.run(['hook', 'stop'], { session_id: 'S' });
    r.run(['veredicto', 'ok', '--id', 'x1']);
    const out = JSON.parse(r.run(['hook', 'stop'], { session_id: 'S' }).stdout);
    assert.match(out.reason, /BUS-PLAN x2/);
    assert.strictEqual(r.estado('x2').sesion, 'S');
});

test('migra el estado.json del bus v1 sin perder la sesion asignada', (t) => {
    const r = repo(t);
    fs.mkdirSync(r.bus, { recursive: true });
    fs.writeFileSync(path.join(r.bus, 'estado.json'), JSON.stringify({ id: 'viejo', fase: 'implementando', sesion: 'S', ronda: 0, maxRondas: 3, veredicto: null }));
    fs.writeFileSync(path.join(r.bus, 'plan.md'), 'plan viejo');
    r.run(['hook', 'stop'], { session_id: 'S' });
    assert.strictEqual(r.estado('viejo').fase, 'esperando');
    assert.ok(fs.existsSync(path.join(r.bus, 'encargos', 'viejo', 'resultado-0.md')));
    assert.ok(!fs.existsSync(path.join(r.bus, 'estado.json')));
});

function repoGit(t) {
    const r = repo(t);
    const copias = fs.mkdtempSync(path.join(os.tmpdir(), 'copias-'));
    t.after(() => fs.rmSync(copias, { recursive: true, force: true }));
    const g = (...a) => spawnSync('git', ['-c', 'user.name=t', '-c', 'user.email=t@t', ...a], { cwd: r.raiz, encoding: 'utf8' });
    g('init', '-q', '-b', 'trabajo');
    fs.writeFileSync(path.join(r.raiz, '.gitignore'), '_tmp/\n.env\nvendor/\nnode_modules/\n');
    fs.writeFileSync(path.join(r.raiz, '.env'), 'APP=1\n');
    fs.mkdirSync(path.join(r.raiz, 'vendor'));
    g('add', '.');
    g('commit', '-q', '-m', 'base');
    Object.assign(r.env, { BUS_COPIAS: copias, GIT_AUTHOR_NAME: 't', GIT_AUTHOR_EMAIL: 't@t', GIT_COMMITTER_NAME: 't', GIT_COMMITTER_EMAIL: 't@t' });
    return { ...r, g, copias };
}

test('aislado: cada encargo tiene su copia y su rama, con .env y el plan dentro', (t) => {
    const r = repoGit(t);
    r.run(['nuevo', '--id', 'au1', '--plan', 'p.md', '--agente', 'bus-nemotron']);
    const e = r.estado('au1');
    assert.strictEqual(e.aislado, true);
    assert.strictEqual(e.base, 'trabajo');
    assert.strictEqual(e.rama, 'bus/au1');
    const [l] = vigilante(r);
    assert.strictEqual(l.abrir, l.cwd);
    assert.ok(l.comando.startsWith(`code chat -r -m bus-nemotron "BUS-PLAN au1: lee ${path.join(r.copias, 'au1', '_tmp', 'encargo', 'plan.md')}`), 'ruta absoluta del plan');
    assert.match(l.comando, /Trabaja SOLO dentro de/);
    assert.strictEqual(l.cwd, path.join(r.copias, 'au1'));
    assert.ok(fs.existsSync(path.join(l.cwd, '_tmp', 'encargo', 'plan.md')));
    assert.ok(fs.existsSync(path.join(l.cwd, '.env')));
    assert.match(r.g('-C', l.cwd, 'rev-parse', '--abbrev-ref', 'HEAD').stdout, /bus\/au1/);
    r.run(['hook', 'prompt'], { session_id: 'W', prompt: 'BUS-PLAN au1: lee' });
    const tool = (command) => r.run(['hook', 'tool'], { session_id: 'W', tool_input: { command } }).stdout;
    assert.match(tool(`cd "${l.cwd}" && git commit -m "auditoria"`), /"allow"/, 'en su copia puede commitear');
    assert.match(tool('git commit -m "auditoria"'), /fuera de tu copia/, 'sin cd a su copia commitearia en el repo principal');
    assert.match(tool('git push origin bus/au1'), /deny/);
    r.g('-C', l.cwd, 'commit', '-q', '--allow-empty', '-m', 'informe');
    r.run(['hook', 'stop'], { session_id: 'W' });
    assert.match(fs.readFileSync(path.join(r.bus, 'encargos', 'au1', 'resultado-0.md'), 'utf8'), /informe/);
    assert.strictEqual(r.run(['integrar', '--id', 'au1']).status, 1, 'no se integra antes del ok');
    r.run(['veredicto', 'ok', '--id', 'au1']);
    r.run(['integrar', '--id', 'au1']);
    vigilante(r);
    assert.strictEqual(r.estado('au1').integracion.ok, true);
    assert.match(r.g('log', '--oneline', '-1').stdout, /Merge bus\/au1/);
    r.run(['cerrar', '--id', 'au1']);
    vigilante(r);
    assert.ok(!fs.existsSync(l.cwd), 'el vigilante borra la copia');
    assert.ok(r.estado('au1').limpiado);
});

test('claims: un encargo que toca lo mismo que otro en marcha espera en cola', (t) => {
    const r = repo(t);
    r.run(['nuevo', '--id', 'c1', '--plan', 'p.md', '--en-sitio', '--claims', 'app/Services']);
    r.run(['nuevo', '--id', 'c2', '--plan', 'p.md', '--en-sitio', '--claims', 'app/Services/Finance/X.php']);
    r.run(['nuevo', '--id', 'c3', '--plan', 'p.md', '--en-sitio', '--claims', 'resources/js']);
    const primeras = vigilante(r).map((x) => x.comando);
    assert.strictEqual(primeras.length, 2);
    assert.ok(primeras.some((c) => c.includes('c1')) && primeras.some((c) => c.includes('c3')));
    assert.strictEqual(r.estado('c2').fase, 'pendiente');
    r.run(['hook', 'prompt'], { session_id: 'S1', prompt: 'BUS-PLAN c1: lee' });
    r.run(['hook', 'stop'], { session_id: 'S1' });
    r.run(['veredicto', 'ok', '--id', 'c1']);
    const luego = vigilante(r);
    assert.strictEqual(luego.length, 1);
    assert.match(luego[0].comando, /c2/);
});

test('vigia: un encargo lanzado que no arranca se reintenta una vez y despues queda con error', (t) => {
    const r = repo(t);
    r.run(['nuevo', '--id', 'v1', '--plan', 'p.md', '--en-sitio']);
    assert.strictEqual(vigilante(r).length, 1);
    const atrasar = () => {
        const e = r.estado('v1');
        e.lanzado = new Date(Date.now() - 6 * 60000).toISOString();
        fs.writeFileSync(path.join(r.bus, 'encargos', 'v1', 'encargo.json'), JSON.stringify(e));
    };
    atrasar();
    assert.strictEqual(vigilante(r).length, 1, 'reintenta');
    assert.match(r.estado('v1').aviso, /reintento/);
    atrasar();
    assert.strictEqual(vigilante(r).length, 0, 'no insiste una tercera vez');
    assert.match(r.estado('v1').error, /no arranco/);
});

test('el registro de sesiones apunta el modelo real que uso la sesion', (t) => {
    const r = asignado(t);
    const tr = path.join(r.raiz, 'events.jsonl');
    fs.writeFileSync(tr, '{"model":"otro"}\n{"modelDisplayName":"DeepSeek-V4-Flash-Vision-Exp","model":"deepseek-v4-flash-vision-exp"}\n');
    r.run(['hook', 'stop'], { session_id: 'S', transcript_path: tr });
    assert.match(r.sesiones().S.modelo, /deepseek-v4-flash-vision-exp/i);
    assert.match(fs.readFileSync(path.join(r.bus, 'encargos', 'x1', 'resultado-0.md'), 'utf8'), /modelo: deepseek/i);
});

test('orden sesiones-viejas (M9): acepta las horas como filtro y rechaza caracteres raros', (t) => {
    const r = repo(t);
    assert.strictEqual(r.run(['orden', 'sesiones-viejas', '--filtro', '48 ; borrar']).status, 1);
    assert.strictEqual(r.run(['orden', 'sesiones-viejas', '--filtro', '48']).status, 0);
});

test('ordenes: lista cerrada, validacion y ejecucion de una en una con su log', async (t) => {
    const r = repo(t);
    assert.strictEqual(r.run(['orden', 'push']).status, 1, 'push no es una orden');
    assert.strictEqual(r.run(['orden', 'test', '--filtro', 'x; rm -rf /']).status, 1);
    assert.strictEqual(r.run(['orden', 'build', '--filtro', 'Finance']).status, 1, 'filtro solo en test');
    assert.strictEqual(r.run(['orden', 'test', '--en', 'no-existe']).status, 1);
    assert.strictEqual(r.run(['orden', 'test', '--filtro', 'FinanceSummary']).status, 0);
    const codigo = `const m=require(${JSON.stringify(SCRIPT)});const v=[];
        m.pasoOrdenes(async (bin,args,cwd)=>{v.push([bin,...args].join(' '));return {codigo:0,salida:'Tests: 3 passed'};})
        .then((hizo)=>m.pasoOrdenes(async()=>({codigo:0,salida:''})).then((otra)=>console.log(JSON.stringify({hizo,otra,v,trabajo:m.hayTrabajo()}))));`;
    const out = JSON.parse(spawnSync(process.execPath, ['-e', codigo], { encoding: 'utf8', env: r.env }).stdout);
    assert.deepStrictEqual(out.v, ['php artisan test --compact --filter=FinanceSummary']);
    assert.strictEqual(out.hizo, true);
    assert.strictEqual(out.otra, false, 'no queda nada en cola');
    assert.strictEqual(out.trabajo, false, 'sin trabajo, el vigilante puede irse');
    const dirOrd = path.join(r.bus, 'ordenes');
    const json = JSON.parse(fs.readFileSync(path.join(dirOrd, fs.readdirSync(dirOrd).find((f) => f.endsWith('.json'))), 'utf8'));
    assert.strictEqual(json.estado, 'ok');
    assert.match(fs.readFileSync(path.join(dirOrd, `${json.id}.log`), 'utf8'), /3 passed/);
});

test('purgar borra solo lo terminado y antiguo', (t) => {
    const r = repo(t);
    r.run(['nuevo', '--id', 'viejo', '--plan', 'p.md', '--en-sitio']);
    r.run(['nuevo', '--id', 'vivo', '--plan', 'p.md', '--en-sitio']);
    const e = r.estado('viejo');
    Object.assign(e, { fase: 'ok', actualizado: '2026-01-01T00:00:00Z' });
    fs.writeFileSync(path.join(r.bus, 'encargos', 'viejo', 'encargo.json'), JSON.stringify(e));
    r.run(['purgar', '--dias', '7']);
    assert.ok(!fs.existsSync(path.join(r.bus, 'encargos', 'viejo')));
    assert.ok(fs.existsSync(path.join(r.bus, 'encargos', 'vivo')), 'un pendiente no se toca');
});

test('publicar exige confirmacion expresa y no se puede sobre otra copia', (t) => {
    const r = repo(t);
    assert.strictEqual(r.run(['orden', 'publicar']).status, 1);
    assert.strictEqual(r.run(['orden', 'publicar', '--confirmado', 'si']).status, 1, 'confirmacion demasiado vaga');
    assert.strictEqual(r.run(['orden', 'publicar', '--confirmado', 'José en el chat el 7-dic 00:38']).status, 0);
});

test('integrar en una base que no es la rama del repo principal usa una copia temporal', (t) => {
    const r = repoGit(t);
    r.g('branch', 'master');
    r.g('checkout', '-q', '-b', 'otra');
    r.run(['nuevo', '--id', 'it1', '--plan', 'p.md', '--base', 'master']);
    const [l] = vigilante(r);
    r.g('-C', l.cwd, 'commit', '-q', '--allow-empty', '-m', 'trabajo');
    r.run(['hook', 'prompt'], { session_id: 'W', prompt: 'BUS-PLAN it1: lee' });
    r.run(['hook', 'stop'], { session_id: 'W' });
    r.run(['veredicto', 'ok', '--id', 'it1']);
    r.run(['integrar', '--id', 'it1']);
    vigilante(r);
    assert.strictEqual(r.estado('it1').integracion.ok, true, JSON.stringify(r.estado('it1').integracion));
    assert.match(r.g('log', '--oneline', '-1', 'master').stdout, /Merge bus\/it1/);
    assert.match(r.g('rev-parse', '--abbrev-ref', 'HEAD').stdout, /otra/, 'el repo principal no cambia de rama');
});

test('motor sin ventana: copilot -p con modelo, sin preguntas y con denegaciones; mismo contexto sigue en la misma copia', (t) => {
    const r = repo(t);
    fs.mkdirSync(path.join(r.raiz, 'scripts'), { recursive: true });
    fs.mkdirSync(path.join(r.raiz, '.vscode'), { recursive: true });
    fs.writeFileSync(path.join(r.raiz, 'scripts', 'bus-motores.json'), JSON.stringify({ 'bus-deepseek-vision': { tipo: 'openai', base: 'https://x/v1', modelo: 'deepseek-v4-flash-vision-exp', clave: '.vscode/settings.json#k' } }));
    fs.writeFileSync(path.join(r.raiz, '.vscode', 'settings.json'), JSON.stringify({ k: 'SECRETO' }));
    r.run(['nuevo', '--id', 'm1', '--plan', 'p.md', '--en-sitio', '--contexto', 'finanzas', '--agente', 'bus-deepseek-vision']);
    const codigo = `const m=require(${JSON.stringify(SCRIPT)});const l=[];m.pasoVigilante((o,env)=>l.push({o,env}));console.log(JSON.stringify(l))`;
    const [{ o, env }] = JSON.parse(spawnSync(process.execPath, ['-e', codigo], { encoding: 'utf8', env: r.env }).stdout);
    assert.strictEqual(o.motor, 'cli');
    assert.strictEqual(o.bin, 'copilot');
    const a = o.args.join(' ');
    assert.match(a, /^-p BUS-PLAN m1: lee _tmp\/bus\/encargos\/m1\/plan.md/);
    assert.match(a, /--model deepseek-v4-flash-vision-exp/);
    assert.match(a, /--allow-all-tools/);
    assert.match(a, /--no-ask-user/);
    assert.match(a, /--deny-tool=shell\(git push\)/);
    assert.match(a, /--trust-folder/, 'sin esto no se cargan los hooks del repo');
    assert.doesNotMatch(a, /--session-id|--resume/, 'incompatibles con --trust-folder');
    assert.strictEqual(env.COPILOT_PROVIDER_API_KEY, 'SECRETO');
    assert.ok(!JSON.stringify(r.estado('m1')).includes('SECRETO'), 'la clave no se guarda en el bus');
    // la sesion trabaja y termina
    const uuid = 'sesion-m1';
    r.run(['hook', 'prompt'], { session_id: uuid, prompt: 'BUS-PLAN m1: lee' });
    assert.strictEqual(r.run(['nuevo', '--id', 'm2', '--plan', 'p.md', '--en-sitio', '--contexto', 'finanzas']).status, 1, 'no se encola en un contexto ocupado');
    r.run(['hook', 'stop'], { session_id: uuid });
    r.run(['veredicto', 'ok', '--id', 'm1']);
    r.run(['nuevo', '--id', 'm2', '--plan', 'p.md', '--en-sitio', '--contexto', 'finanzas', '--agente', 'bus-deepseek-vision']);
    const [{ o: o2 }] = JSON.parse(spawnSync(process.execPath, ['-e', codigo], { encoding: 'utf8', env: r.env }).stdout);
    assert.match(o2.args.join(' '), /BUS-PLAN m2/);
    assert.strictEqual(r.estado('m2').continua, 'm1');
});

test('U6: una sesion sin encargo activo no escribe en las copias del bus, pero lee', (t) => {
    const r = repo(t);
    const copia = path.join(r.raiz, '_tmp', 'copias', 'otro');
    const tool = (entrada) => r.run(['hook', 'tool'], { session_id: 'Z', ...entrada }).stdout;
    assert.match(tool({ tool_name: 'edit_file', tool_input: { filePath: path.join(copia, 'app', 'x.php') } }), /"deny".*ningun encargo activo/);
    assert.match(tool({ tool_input: { command: `cd "${copia}" && git commit -m x` } }), /"deny"/);
    assert.match(tool({ toolCalls: [{ name: 'powershell', args: { command: `cd "${copia}"; git add .` } }] }), /"deny"/);
    assert.strictEqual(tool({ tool_name: 'read_file', tool_input: { filePath: path.join(copia, 'app', 'x.php') } }), '', 'leer si');
    assert.strictEqual(tool({ tool_name: 'edit_file', tool_input: { filePath: path.join(r.raiz, 'app', 'x.php') } }), '', 'fuera de las copias, sin bus no se bloquea');
    assert.strictEqual(tool({ tool_input: { command: `dir "${copia}"` } }), '', 'mirar una copia con dir no escribe');
});

test('no pisarse: tablon en el plan, reservas de otros y frontera de la copia', (t) => {
    const r = repoGit(t);
    r.run(['nuevo', '--id', 'ca', '--plan', 'p.md', '--claims', 'app/Finance']);
    r.run(['nuevo', '--id', 'cb', '--plan', 'p.md', '--claims', 'app/Trips']);
    const [la, lb] = vigilante(r);
    assert.ok(la && lb, 'reservas distintas: las dos arrancan');
    const plan = fs.readFileSync(path.join(lb.cwd, '_tmp', 'encargo', 'plan.md'), 'utf8');
    assert.match(plan, /otras sesiones en marcha/);
    assert.match(plan, /- ca \(lanzado\).*reserva: app\/Finance/);
    r.run(['hook', 'prompt'], { session_id: 'A', prompt: 'BUS-PLAN ca: lee' });
    r.run(['hook', 'prompt'], { session_id: 'B', prompt: 'BUS-PLAN cb: lee' });
    const edita = (ruta) => r.run(['hook', 'tool'], { session_id: 'B', tool_name: 'edit_file', tool_input: { filePath: ruta } }).stdout;
    assert.match(edita(path.join(lb.cwd, 'app', 'Trips', 'T.php')), /"allow"/);
    assert.match(edita(path.join(lb.cwd, 'app', 'Finance', 'F.php')), /reservado por el encargo ca/);
    assert.match(edita('app/Finance/F.php'), /reservado por el encargo ca/);
    assert.match(edita('app/Trips/T.php'), /ruta relativa/, 'una ruta relativa caeria en el repo principal');
    assert.match(edita(path.join(la.cwd, 'app', 'Trips', 'T.php')), /fuera de tu copia/);
    assert.match(edita(path.join(r.raiz, 'app', 'x.php')), /fuera de tu copia/);
    assert.match(r.run(['hook', 'tool'], { session_id: 'B', tool_name: 'read_file', tool_input: { filePath: path.join(r.raiz, 'app', 'x.php') } }).stdout, /"allow"/, 'leer fuera si se puede');
});

test('reciclar: la sesion que termina queda libre y recibe el siguiente encargo sin abrir otro chat', async (t) => {
    const r = repoGit(t);
    r.run(['nuevo', '--id', 's1', '--plan', 'p.md', '--agente', 'bus-nemotron']);
    vigilante(r);
    r.run(['hook', 'prompt'], { session_id: 'W', prompt: 'BUS-PLAN s1: lee' });
    const hijo = spawn(process.execPath, [SCRIPT, 'hook', 'stop'], { env: { ...r.env, BUS_ESPERA_MS: '8000' } });
    let out = '';
    hijo.stdout.on('data', (d) => (out += d));
    hijo.stdin.end(JSON.stringify({ session_id: 'W' }));
    while (r.estado('s1').fase !== 'esperando') await new Promise((ok) => setTimeout(ok, 50));
    r.run(['veredicto', 'ok', '--id', 's1']);
    while (r.sesiones().W.estado !== 'libre') await new Promise((ok) => setTimeout(ok, 50));
    r.run(['nuevo', '--id', 's2', '--plan', 'p.md', '--agente', 'bus-nemotron']);
    assert.deepStrictEqual(vigilante(r), [], 'no se abre otro chat');
    assert.strictEqual(r.estado('s2').destino, 'W');
    await new Promise((ok) => hijo.on('close', ok));
    assert.match(out, /BUS-PLAN s2: lee .*plan\.md/);
    assert.strictEqual(r.estado('s2').fase, 'implementando');
    assert.strictEqual(r.estado('s2').sesion, 'W');
});

test('al terminar: revision previa y comprobaciones automaticas sobre la copia', (t) => {
    const r = repoGit(t);
    fs.mkdirSync(path.join(r.raiz, 'tests', 'Feature'), { recursive: true });
    fs.writeFileSync(path.join(r.raiz, 'tests', 'Feature', 'CobroServiceTest.php'), '<?php');
    r.g('add', '.');
    r.g('commit', '-q', '-m', 'tests');
    r.run(['nuevo', '--id', 'ck', '--plan', 'p.md', '--claims', 'app/Services,lang']);
    const [l] = vigilante(r);
    for (const [f, c] of [['app/Services/CobroService.php', '<?php'], ['app/Otro.php', '<?php'], ['lang/es/dinero.php', '<?php'], ['resources/js/Pages/X.vue', '<template/>']]) {
        fs.mkdirSync(path.dirname(path.join(l.cwd, f)), { recursive: true });
        fs.writeFileSync(path.join(l.cwd, f), c);
    }
    r.g('-C', l.cwd, 'add', '.');
    r.g('-C', l.cwd, 'commit', '-q', '-m', 'cambios');
    r.run(['hook', 'prompt'], { session_id: 'K', prompt: 'BUS-PLAN ck: lee' });
    r.run(['hook', 'stop'], { session_id: 'K' });
    const e = r.estado('ck');
    const avisos = e.revisionPrevia.join('\n');
    assert.match(avisos, /Fuera de su reserva.*app\/Otro\.php/);
    assert.match(avisos, /Traduccion a medias: cambia lang\/es\/dinero\.php pero no lang\/en\/dinero\.php/);
    assert.match(avisos, /sin tocar ningun test/);
    assert.match(avisos, /Toca ficheros protegidos|^/);
    const ordenes = e.comprobaciones.map((id) => JSON.parse(fs.readFileSync(path.join(r.bus, 'ordenes', `${id}.json`), 'utf8')));
    assert.deepStrictEqual(ordenes.map((o) => o.tipo).sort(), ['pint', 'test', 'vue']);
    assert.deepStrictEqual(ordenes.find((o) => o.tipo === 'pint').rutas.sort(), ['app/Otro.php', 'app/Services/CobroService.php', 'lang/es/dinero.php']);
    assert.strictEqual(ordenes.find((o) => o.tipo === 'test').filtro, 'CobroServiceTest');
    assert.ok(ordenes.every((o) => o.en === 'ck'));
    assert.match(fs.readFileSync(path.join(r.bus, 'encargos', 'ck', 'resultado-0.md'), 'utf8'), /Revision previa del bus[\s\S]*Traduccion a medias[\s\S]*Comprobaciones automaticas/);
    assert.match(r.run(['lista']).stdout, /ck .*\[comprobando\]/);
});

test('reglas aprendidas, reglas del repo y especialista entran en el plan', (t) => {
    const r = repoGit(t);
    fs.mkdirSync(path.join(r.raiz, '.ai', 'rules'), { recursive: true });
    fs.writeFileSync(path.join(r.raiz, '.ai', 'rules', 'index.md'), '| Applies to | Rule file |\n| --- | --- |\n| resources/js/** | .ai/rules/js.md |\n| app/Services/Trips/** | .ai/rules/trips.md |\n');
    fs.mkdirSync(path.join(r.raiz, '.github', 'agents'), { recursive: true });
    fs.writeFileSync(path.join(r.raiz, '.github', 'agents', 'importnex-frontend.agent.md'), '---\nmodel: sonnet\n---\n\n# Frontend\n\n> **Bus de sesiones (obligatorio):** usa sesion.cjs\n\nUsa siempre tokens del design system.\n');
    r.run(['nuevo', '--id', 'r1', '--plan', 'p.md', '--en-sitio']);
    r.run(['hook', 'prompt'], { session_id: 'R', prompt: 'BUS-PLAN r1: lee' });
    r.run(['hook', 'stop'], { session_id: 'R' });
    const v = r.run(['veredicto', 'corregir', '--id', 'r1', '--texto', 'faltan las claves en ingles', '--regla', 'Toda clave nueva de lang/es va tambien en lang/en']);
    assert.match(v.stdout, /Regla aprendida/);
    r.run(['veredicto', 'ok', '--id', 'r1', '--regla', 'Toda clave nueva de lang/es va tambien en lang/en']);
    const aprendido = fs.readFileSync(path.join(r.raiz, '.ai', 'rules', 'bus-aprendido.md'), 'utf8');
    assert.strictEqual(aprendido.split('Toda clave nueva').length - 1, 1, 'no duplica');
    assert.match(fs.readFileSync(path.join(r.raiz, '.ai', 'rules', 'index.md'), 'utf8'), /bus-aprendido\.md/);
    const out = r.run(['nuevo', '--id', 'r2', '--plan', 'p.md', '--claims', 'resources/js/Pages/Dinero']);
    assert.match(out.stdout, /Especialista: importnex-frontend/);
    const [l] = vigilante(r);
    const plan = fs.readFileSync(path.join(l.cwd, '_tmp', 'encargo', 'plan.md'), 'utf8');
    assert.match(plan, /Reglas del repo que te tocan.*\.ai\/rules\/js\.md/);
    assert.doesNotMatch(plan, /trips\.md/);
    assert.match(plan, /Reglas aprendidas[\s\S]*Toda clave nueva de lang\/es/);
    assert.match(plan, /Guia del especialista \(importnex-frontend\)[\s\S]*tokens del design system/);
    assert.doesNotMatch(plan, /model: sonnet|Bus de sesiones \(obligatorio\)/);
    assert.strictEqual(r.estado('r2').agente, 'bus-deepseek-flash', 'modelo por defecto');
});

test('modelo incorrecto: una sesion del bus con otro modelo no puede usar herramientas', (t) => {
    const r = repo(t);
    fs.mkdirSync(path.join(r.raiz, '.github', 'agents'), { recursive: true });
    fs.writeFileSync(path.join(r.raiz, '.github', 'agents', 'bus-deepseek-vision.agent.md'), "---\nname: bus-deepseek-vision\nmodel: ['DeepSeek-V4-Flash-Vision-Exp (CLLMs)', 'DeepSeek-V4-Flash-Vision-Exp']\n---\n");
    r.run(['nuevo', '--id', 'mo', '--plan', 'p.md', '--en-sitio', '--agente', 'bus-deepseek-vision']);
    r.run(['hook', 'prompt'], { session_id: 'M', prompt: 'BUS-PLAN mo: lee' });
    const tr = path.join(r.raiz, 't.jsonl');
    fs.writeFileSync(tr, '{"modelDisplayName":"Claude Haiku 5.5"}\n');
    const out = r.run(['hook', 'tool'], { session_id: 'M', transcript_path: tr, tool_input: { command: 'ls' } }).stdout;
    assert.match(out, /deny/);
    assert.match(out, /Claude Haiku 5\.5/);
    assert.strictEqual(r.estado('mo').avisoModelo, 'Claude Haiku 5.5');
    assert.match(r.run(['lista']).stdout, /MODELO INCORRECTO: Claude Haiku 5\.5/);
    fs.writeFileSync(tr, '{"modelDisplayName":"DeepSeek-V4-Flash-Vision-Exp"}\n');
    assert.match(r.run(['hook', 'tool'], { session_id: 'M', transcript_path: tr, tool_input: { command: 'ls' } }).stdout, /"allow"/);
});

test('reparar: una copia cuyo registro de git se perdio se recupera sin perder los cambios', (t) => {
    const r = repoGit(t);
    r.run(['nuevo', '--id', 'rp', '--plan', 'p.md']);
    const [l] = vigilante(r);
    fs.writeFileSync(path.join(l.cwd, 'p.md'), 'cambiado\n');
    fs.writeFileSync(path.join(l.cwd, 'nuevo.txt'), 'x\n');
    fs.rmSync(path.join(r.raiz, '.git', 'worktrees', 'rp'), { recursive: true, force: true });
    assert.notStrictEqual(r.g('-C', l.cwd, 'status').status, 0, 'rota');
    const out = r.run(['reparar', '--id', 'rp']).stdout;
    assert.match(out, /reparada/);
    assert.match(out, /M p\.md/);
    assert.match(out, /\?\? nuevo\.txt/);
    assert.match(r.g('-C', l.cwd, 'rev-parse', '--abbrev-ref', 'HEAD').stdout, /bus\/rp/);
    assert.strictEqual(r.g('-C', l.cwd, 'commit', '-q', '-am', 'ok').status, 0);
});

test('integrar descarta docs/SESIONES.* de la rama del encargo', (t) => {
    const r = repoGit(t);
    fs.mkdirSync(path.join(r.raiz, 'docs'), { recursive: true });
    fs.writeFileSync(path.join(r.raiz, 'docs', 'SESIONES.md'), 'base\n');
    r.g('add', '.');
    r.g('commit', '-q', '-m', 'sesiones');
    r.run(['nuevo', '--id', 'ss', '--plan', 'p.md']);
    const [l] = vigilante(r);
    fs.writeFileSync(path.join(l.cwd, 'docs', 'SESIONES.md'), 'de la copia\n');
    fs.writeFileSync(path.join(l.cwd, 'hecho.txt'), 'si\n');
    r.g('-C', l.cwd, 'add', '.');
    r.g('-C', l.cwd, 'commit', '-q', '-m', 'trabajo');
    r.run(['hook', 'prompt'], { session_id: 'Z', prompt: 'BUS-PLAN ss: lee' });
    r.run(['hook', 'stop'], { session_id: 'Z' });
    r.run(['veredicto', 'ok', '--id', 'ss']);
    r.run(['integrar', '--id', 'ss']);
    vigilante(r);
    assert.strictEqual(r.estado('ss').integracion.ok, true, JSON.stringify(r.estado('ss').integracion));
    assert.strictEqual(r.g('show', 'trabajo:hecho.txt').stdout, 'si\n');
    assert.strictEqual(r.g('show', 'trabajo:docs/SESIONES.md').stdout, 'base\n');
});

test('desde una copia, el script delega en el bus del repo principal', (t) => {
    const r = repoGit(t);
    r.run(['nuevo', '--id', 'dl', '--plan', 'p.md']);
    const [l] = vigilante(r);
    fs.mkdirSync(path.join(l.cwd, 'scripts'), { recursive: true });
    fs.writeFileSync(path.join(l.cwd, 'scripts', 'bus-ciclo.cjs'), "console.log('VIEJO')\n");
    fs.mkdirSync(path.join(r.raiz, 'scripts'), { recursive: true });
    fs.copyFileSync(SCRIPT, path.join(r.raiz, 'scripts', 'bus-ciclo.cjs'));
    fs.copyFileSync(path.join(path.dirname(SCRIPT), 'bus-vigilancia.cjs'), path.join(r.raiz, 'scripts', 'bus-vigilancia.cjs'));
    // La copia del repo principal es la actual: ejecutada desde la copia vieja via su ruta, delega.
    const env = { ...r.env };
    delete env.BUS_RAIZ;
    const viejo = path.join(l.cwd, 'scripts', 'bus-ciclo-real.cjs');
    fs.copyFileSync(SCRIPT, viejo);
    // En una copia real de git, bus-ciclo.cjs y su modulo de vigilancia viajan juntos.
    fs.copyFileSync(path.join(path.dirname(SCRIPT), 'bus-vigilancia.cjs'), path.join(l.cwd, 'scripts', 'bus-vigilancia.cjs'));
    const out = spawnSync(process.execPath, [viejo, 'lista'], { cwd: l.cwd, encoding: 'utf8', env });
    assert.match(out.stdout, /dl /, out.stderr);
});

test('cerrar una copia quita el enlace de node_modules sin vaciar el del repo principal', (t) => {
    const r = repoGit(t);
    fs.mkdirSync(path.join(r.raiz, 'node_modules', 'paquete'), { recursive: true });
    fs.writeFileSync(path.join(r.raiz, 'node_modules', 'paquete', 'index.js'), '1');
    const codigo = `const m=require(${JSON.stringify(SCRIPT)});const l=[];while(m.pasoVigilante(o=>l.push(o)));console.log(JSON.stringify(l))`;
    r.run(['nuevo', '--id', 'nm', '--plan', 'p.md']);
    const [l] = JSON.parse(spawnSync(process.execPath, ['-e', codigo], { encoding: 'utf8', env: r.env }).stdout);
    assert.ok(fs.lstatSync(path.join(l.cwd, 'node_modules')).isSymbolicLink());
    r.run(['cerrar', '--id', 'nm', '--forzar']);
    spawnSync(process.execPath, ['-e', codigo], { encoding: 'utf8', env: r.env });
    assert.ok(!fs.existsSync(l.cwd), 'copia borrada');
    assert.ok(fs.existsSync(path.join(r.raiz, 'node_modules', 'paquete', 'index.js')), 'node_modules principal intacto');
});

// ------------------------------------------------------------------ vigilancia de actividad (16-dic)

function conSesionParada(t, minutos) {
    const r = asignado(t);
    const s = r.sesiones();
    s.S.ultimoEvento = new Date(Date.now() - minutos * 60000).toISOString();
    fs.writeFileSync(path.join(r.bus, 'sesiones.json'), JSON.stringify(s));
    return r;
}

test('vigilancia: 15 min sin eventos avisa en el encargo y en lista, sin tocar la fase', (t) => {
    const r = conSesionParada(t, 15);
    vigilante(r);
    assert.strictEqual(r.estado().fase, 'implementando');
    assert.match(r.estado().aviso, /sesion sin actividad desde/);
    assert.match(r.run(['lista']).stdout, /⚠ sin actividad hace 1[5-6] min/);
    assert.match(r.run(['estado', '--id', 'x1']).stdout, /"sinActividadHaceMin": 1[5-6]/);
});

test('vigilancia: 25 min sin eventos relanza el encargo en un chat nuevo', (t) => {
    const r = conSesionParada(t, 25);
    vigilante(r);
    const e = r.estado();
    assert.strictEqual(e.relanzamientosInactividad, 1);
    assert.notStrictEqual(e.sesion, 'S');
    assert.match(fs.readFileSync(path.join(r.bus, 'encargos', 'x1', 'plan.md'), 'utf8'), /Aviso del vigilante/);
});

test('vigilancia: actividad reciente no avisa y quita un aviso anterior', (t) => {
    const r = conSesionParada(t, 15);
    vigilante(r);
    assert.ok(r.estado().aviso);
    const s = r.sesiones();
    s.S.ultimoEvento = new Date().toISOString();
    fs.writeFileSync(path.join(r.bus, 'sesiones.json'), JSON.stringify(s));
    vigilante(r);
    assert.strictEqual(r.estado().aviso, undefined);
});

test('vigilancia: un encargo en implementando mantiene vivo al vigilante (hayTrabajo)', (t) => {
    const r = asignado(t);
    const out = spawnSync(process.execPath, ['-e', `console.log(require(${JSON.stringify(SCRIPT)}).hayTrabajo())`], { encoding: 'utf8', env: r.env });
    assert.strictEqual(out.stdout.trim(), 'true');
});

test('nuevo --forzar sobre el mismo id no borra la carpeta y rehace el encargo', (t) => {
    const r = repo(t);
    r.run(['nuevo', '--id', 'x1', '--plan', 'p.md', '--en-sitio']);
    fs.writeFileSync(path.join(r.bus, 'encargos', 'x1', 'resultado-0.md'), 'viejo');
    fs.writeFileSync(path.join(r.raiz, 'p.md'), 'plan nuevo\n');
    const out = r.run(['nuevo', '--id', 'x1', '--plan', 'p.md', '--en-sitio', '--forzar']);
    assert.strictEqual(out.status, 0, out.stderr);
    assert.strictEqual(r.estado().fase, 'pendiente');
    assert.strictEqual(fs.readFileSync(path.join(r.bus, 'encargos', 'x1', 'plan.md'), 'utf8'), 'plan nuevo\n');
    assert.ok(!fs.existsSync(path.join(r.bus, 'encargos', 'x1', 'resultado-0.md')));
});

test('tope de sesiones: no lanza mas que maxSesiones a la vez', (t) => {
    const r = repo(t);
    for (const id of ['a1', 'a2', 'a3']) r.run(['nuevo', '--id', id, '--plan', 'p.md', '--en-sitio']);
    assert.strictEqual(vigilante(r).length, 2);
    assert.strictEqual(r.estado('a3').fase, 'pendiente');
});

test('config propia: comando del proyecto como orden, y confirmacion si la pide', (t) => {
    const r = repo(t);
    fs.mkdirSync(path.join(r.raiz, 'scripts'));
    fs.writeFileSync(path.join(r.raiz, 'scripts', 'bus.config.json'), JSON.stringify({ ordenes: { desplegar: { cmd: ['echo', 'x'], confirmar: true } } }));
    assert.strictEqual(r.run(['orden', 'desplegar']).status, 1);
    assert.strictEqual(r.run(['orden', 'desplegar', '--confirmado', 'Jose lo pide hoy']).status, 0);
});

test('archivar aparta lo terminado y lista no lo ensena', (t) => {
    const r = asignado(t);
    r.run(['hook', 'stop'], { session_id: 'S' });
    r.run(['veredicto', 'ok']);
    assert.match(r.run(['archivar', '--dias', '-1']).stdout, /Archivados 1/);
    assert.ok(fs.existsSync(path.join(r.bus, 'archivo', 'encargos', 'x1', 'encargo.json')));
});

test('ficheros con claves: bloqueados por comando y por ruta; la plantilla .env.example si se lee', (t) => {
    const r = asignado(t);
    const tool = (entrada) => r.run(['hook', 'tool'], { session_id: 'S', ...entrada }).stdout;
    for (const command of ['Get-Content .env', 'cat .env.local', 'gc .vscode\\settings.json', 'del /s /q src', 'ri node_modules -r', 'rd node_modules /s /q']) {
        assert.match(tool({ tool_input: { command } }), /"deny"/, command);
    }
    assert.match(tool({ tool_name: 'view', tool_input: { path: 'C:/repo/.env' } }), /"deny"/);
    for (const command of ['Get-Content .env.example', 'npm run test', 'Get-Content src/environment.ts', 'git rm src/viejo.ts', 'rg "process.env.PORT" src']) {
        assert.match(tool({ tool_input: { command } }), /"allow"/, command);
    }
});

test('los ajustes con comentarios y comas finales se leen', (t) => {
    const r = repo(t);
    const f = path.join(r.raiz, 'a.json');
    fs.writeFileSync(f, '\uFEFF{\n // nota "x"\n "u": "https://a/b", /* c */ "k": "v\\"1,}",\n "l": [1,2,],\n}');
    assert.deepStrictEqual(require(SCRIPT).leerJsonc(f, null), { u: 'https://a/b', k: 'v"1,}', l: [1, 2] });
});

test('tope del PC: cuenta los encargos en marcha de los proyectos hermanos', (t) => {
    const r = repo(t);
    const h = repo(t);
    fs.mkdirSync(path.join(r.raiz, 'scripts'), { recursive: true });
    fs.writeFileSync(path.join(r.raiz, 'scripts', 'bus.config.json'), JSON.stringify({ hermanos: [path.relative(r.raiz, h.raiz)], maxTotal: 1 }));
    const otro = path.join(h.bus, 'encargos', 'z');
    fs.mkdirSync(otro, { recursive: true });
    const poner = (d) => fs.writeFileSync(path.join(otro, 'encargo.json'), JSON.stringify({ id: 'z', lanzado: new Date().toISOString(), ...d }));
    poner({ fase: 'implementando' });
    r.run(['nuevo', '--id', 'x1', '--plan', 'p.md', '--en-sitio']);
    assert.strictEqual(vigilante(r).length, 0, 'espera a que acabe el otro proyecto');
    poner({ fase: 'esperando' });
    assert.strictEqual(vigilante(r).length, 1);
});

test('sin ventana: si copilot se cierra sin entregar, el encargo queda con el motivo a la vista', (t) => {
    const r = repo(t);
    r.run(['nuevo', '--id', 'x1', '--plan', 'p.md', '--en-sitio']);
    fs.writeFileSync(path.join(r.bus, 'encargos', 'x1', 'encargo.json'), JSON.stringify({ ...r.estado(), motor: 'cli', fase: 'lanzado' }));
    fs.writeFileSync(path.join(r.bus, 'encargos', 'x1', 'salida.log'), 'Error: 402 Insufficient Balance');
    spawnSync(process.execPath, ['-e', `require(${JSON.stringify(SCRIPT)}).finCli('x1',1)`], { env: r.env });
    assert.match(r.estado().error, /sin saldo/);
});
