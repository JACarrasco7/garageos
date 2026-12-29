'use strict';
// No empezar un encargo si el saldo de DeepSeek no da para terminarlo. Ajuste: "saldoPorEncargo" (USD) en bus.config.json.
const { spawnSync } = require('node:child_process');
let cache = { cuando: 0, usd: null };

function consultar(clave) {
    if (Date.now() - cache.cuando < 60000) return cache.usd;
    const r = spawnSync(process.execPath, [__filename, 'consultar'], { encoding: 'utf8', timeout: 15000, windowsHide: true, env: { ...process.env, BUS_SALDO_CLAVE: clave } });
    const usd = /^-?\d+(\.\d+)?$/.test((r.stdout || '').trim()) ? Number(r.stdout.trim()) : null;
    cache = { cuando: Date.now(), usd };
    return usd;
}

/** '' si se puede empezar; si no, el motivo. Si no se puede saber el saldo, no bloquea. */
function faltaSaldo(motor, enMarcha, porEncargo = 0.6) {
    const env = (motor && motor.env) || {};
    if (!/^https:\/\/api\.deepseek\.com\//.test(env.COPILOT_PROVIDER_BASE_URL || '')) return '';
    const usd = consultar(env.COPILOT_PROVIDER_API_KEY);
    const hace = porEncargo * (enMarcha + 1);
    if (usd === null || usd >= hace) return '';
    return `saldo insuficiente: quedan ${usd.toFixed(2)} USD y hacen falta ${hace.toFixed(2)}. No se empieza; recarga DeepSeek`;
}

module.exports = { faltaSaldo };

if (require.main === module && process.argv[2] === 'consultar') {
    fetch('https://api.deepseek.com/user/balance', { headers: { Authorization: `Bearer ${process.env.BUS_SALDO_CLAVE}` } })
        .then((r) => r.json())
        .then((j) => {
            const b = (j.balance_infos || []).find((x) => x.currency === 'USD');
            if (b) process.stdout.write(String(j.is_available ? b.total_balance : 0));
        })
        .catch(() => {});
}
