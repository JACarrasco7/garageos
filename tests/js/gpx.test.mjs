import test from 'node:test'
import assert from 'node:assert/strict'
import { MAX_GPX_POINTS, reducePoints } from '../../resources/js/lib/gpx.ts'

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
