import test from 'node:test'
import assert from 'node:assert/strict'
import { MAX_GPX_POINTS, gpxName, reducePoints } from '../../resources/js/lib/gpx.ts'

test('reducePoints reduces a long track to at most 25 points keeping start, end and shape', () => {
  const points = Array.from({ length: 1200 }, (_, index) => [
    40 + Math.sin(index / 25) * 0.4,
    -3 + index * 0.001,
  ])
  const reduced = reducePoints(points)

  assert.ok(reduced.length <= MAX_GPX_POINTS)
  assert.ok(reduced.length >= 2)
  assert.deepEqual(reduced[0], points[0])
  assert.deepEqual(reduced.at(-1), points.at(-1))
  assert.ok(reduced.some(([lat]) => lat > 40.3), 'conserva un punto de la curva')
})

test('reducePoints leaves a short track untouched and preserves a loop closure', () => {
  const short = [[37.1, -6.1], [37.2, -6.2], [37.3, -6.3]]
  assert.deepEqual(reducePoints(short), short)

  const loop = [[37.1, -6.1], [37.2, -6.1], [37.2, -6.2], [37.1, -6.2], [37.1, -6.1]]
  const reduced = reducePoints(loop, 3)
  assert.ok(reduced.length <= 3)
  assert.deepEqual(reduced[0], loop[0])
  assert.deepEqual(reduced.at(-1), loop.at(-1))
})

test('reducePoints needs at least two points as the limit', () => {
  assert.throws(() => reducePoints([[37.1, -6.1], [37.2, -6.2]], 1), RangeError)
})

test('gpxName prefers the track name, then the route and then metadata', () => {
  assert.equal(gpxName('<gpx><trk><name>  Sierra   de Aracena  </name></trk></gpx>', 150), 'Sierra de Aracena')
  assert.equal(gpxName('<gpx><rte><name>Ruta del río</name></rte></gpx>', 150), 'Ruta del río')
  assert.equal(gpxName('<gpx><metadata><name>Salida del club</name></metadata></gpx>', 150), 'Salida del club')
})

test('gpxName decodes entities and CDATA and supports namespaces', () => {
  assert.equal(gpxName('<gpx><trk><name>A &amp; B &lt;3</name></trk></gpx>', 150), 'A & B <3')
  assert.equal(gpxName('<gpx><trk><name><![CDATA[Curva & mirador]]></name></trk></gpx>', 150), 'Curva & mirador')
  assert.equal(gpxName('<gpx:gpx><gpx:trk><gpx:name>Costera</gpx:name></gpx:trk></gpx:gpx>', 150), 'Costera')
})

test('gpxName skips empty names and returns null without a usable name', () => {
  assert.equal(gpxName('<gpx><trk><name>   </name></trk><rte><name>Plan B</name></rte></gpx>', 150), 'Plan B')
  assert.equal(gpxName('<gpx><trk><name></name></trk></gpx>', 150), null)
  assert.equal(gpxName('<gpx><trk><name>Nombre</name></trk></gpx>', 150), 'Nombre')
  assert.equal(gpxName('<gpx><trk></trk></gpx>', 150), null)
})

test('gpxName truncates to the form limit and rejects invalid limits', () => {
  const long = `<gpx><trk><name>${'a'.repeat(200)}</name></trk></gpx>`
  assert.equal(gpxName(long, 150), 'a'.repeat(150))
  assert.throws(() => gpxName(long, 0), RangeError)
})
