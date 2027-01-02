import test from 'node:test'
import assert from 'node:assert/strict'
import {
  GAUGE_CENTER_X,
  GAUGE_CENTER_Y,
  GAUGE_RADIUS,
  GAUGE_START,
  GAUGE_SWEEP,
  gaugeNeedle,
  gaugePoint,
  gaugeProgressPath,
  gaugeTrackPath,
  historyLinkLabel,
  itvDaysLeft,
  itvDaysText,
  oilProgress,
  oilRemainingKm,
} from '../../resources/js/lib/vehicleHero.ts'

const distance = (point) => Math.hypot(point.x - GAUGE_CENTER_X, point.y - GAUGE_CENTER_Y)

test('sin intervalo de aceite no hay arco recorrido ni aguja ni km restantes', () => {
  assert.equal(oilProgress(50000, null), null)
  assert.equal(oilRemainingKm(50000, null), null)
  assert.equal(gaugeProgressPath(null), null)
  assert.equal(gaugeNeedle(null), null)
})

test('el tramo recorrido y los km restantes salen del intervalo real de aceite', () => {
  const oil = { lastKm: 50000, nextKm: 65000 }

  assert.equal(oilProgress(53000, oil), 0.2)
  assert.equal(oilRemainingKm(53000, oil), 12000)
  assert.equal(oilProgress(70000, oil), 1)
  assert.equal(oilProgress(40000, oil), 0)
  assert.equal(oilRemainingKm(70000, oil), -5000)
})

test('el arco es de 270 grados abierto por abajo y la aguja no pisa la cifra', () => {
  const start = gaugePoint(GAUGE_START, GAUGE_RADIUS)
  const end = gaugePoint(GAUGE_START + GAUGE_SWEEP, GAUGE_RADIUS)

  assert.equal(GAUGE_SWEEP, 270)
  assert.ok(start.y > GAUGE_CENTER_Y && end.y > GAUGE_CENTER_Y)
  assert.ok(start.x < GAUGE_CENTER_X && end.x > GAUGE_CENTER_X)
  assert.match(gaugeTrackPath(), /A 96 96 0 1 1/)

  assert.equal(gaugeProgressPath(0), null)
  assert.match(gaugeProgressPath(0.5), / 0 0 1 /)
  assert.match(gaugeProgressPath(0.9), / 0 1 1 /)

  const needle = gaugeNeedle(0.5)
  assert.ok(needle !== null)
  assert.ok(distance(needle.from) >= 78, 'la aguja empieza fuera de la cifra central')
  assert.ok(distance(needle.to) > GAUGE_RADIUS)
})

test('el enlace a los trabajos concierta con la cantidad', () => {
  assert.equal(historyLinkLabel(1), 'Ver el trabajo')
  assert.equal(historyLinkLabel(2), 'Ver los 2 trabajos')
  assert.equal(historyLinkLabel(12), 'Ver los 12 trabajos')
})

test('los días de ITV se cuentan desde hoy y se explican en castellano', () => {
  assert.equal(itvDaysLeft(null, '2026-12-30'), null)
  assert.equal(itvDaysText(null), null)
  assert.equal(itvDaysLeft('2027-01-09', '2026-12-30'), 10)
  assert.equal(itvDaysLeft('2026-12-30', '2026-12-30'), 0)
  assert.equal(itvDaysLeft('2026-12-29', '2026-12-30'), -1)

  assert.equal(itvDaysText(10), 'Faltan 10 días')
  assert.equal(itvDaysText(1), 'Falta 1 día')
  assert.equal(itvDaysText(0), 'Vence hoy')
  assert.equal(itvDaysText(-1), 'Vencida ayer')
  assert.equal(itvDaysText(-5), 'Vencida hace 5 días')
})
