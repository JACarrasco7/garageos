import test from 'node:test'
import assert from 'node:assert/strict'
import { formatConsumption, formatDecimal } from '../../resources/js/lib/format.ts'

test('formatDecimal escribe la coma decimal como en español', () => {
  assert.equal(formatDecimal('5.6'), '5,6')
  assert.equal(formatDecimal(12.89, 2), '12,89')
  assert.equal(formatDecimal('7,25'), '7,3')
  assert.equal(formatDecimal(1234.5), '1.234,5')
})

test('formatConsumption añade la unidad con espacio y l/100 km', () => {
  assert.equal(formatConsumption('5.6'), '5,6 l/100 km')
  assert.equal(formatConsumption(5), '5 l/100 km')
  assert.equal(formatConsumption('7,5'), '7,5 l/100 km')
})
