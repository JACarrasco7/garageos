import test from 'node:test'
import assert from 'node:assert/strict'
import { mergeLookupData } from '../../resources/js/lib/vehicle.ts'

test('mergeLookupData rellena los campos vacíos y les pone origen matrícula', () => {
  const { values, applied } = mergeLookupData(
    { brand: '', model: ' ', year: '', fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '' },
    {},
    { brand: 'Seat', model: 'León', year: 2019, fuel_type: 'diesel', power_hp: 150, engine_cc: 1968, emissions_co2: 120 },
  )

  assert.deepEqual(values, {
    brand: 'Seat',
    model: 'León',
    year: '2019',
    fuel_type: 'diesel',
    power_hp: '150',
    engine_cc: '1968',
    emissions_co2: '120',
  })
  assert.deepEqual(applied, values)
})

test('mergeLookupData no pisa lo que ha escrito el usuario', () => {
  const { values } = mergeLookupData(
    { brand: 'Seat', model: '', year: 2018, fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '' },
    { brand: 'usuario', year: 'usuario' },
    { brand: 'Volkswagen', model: 'Golf', year: 2019, fuel_type: 'diesel', power_hp: 150 },
  )

  assert.deepEqual(values, {
    model: 'Golf',
    fuel_type: 'diesel',
    power_hp: '150',
  })
})

test('mergeLookupData sí refresca lo que ya venía de la consulta de matrícula', () => {
  const { values, applied } = mergeLookupData(
    { brand: 'Seat', model: '', year: '', fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '' },
    { brand: 'matricula' },
    { brand: 'Volkswagen' },
  )

  assert.deepEqual(values, { brand: 'Volkswagen' })
  assert.deepEqual(applied, { brand: 'Volkswagen' })
})

test('mergeLookupData ignora campos vacíos, desconocidos o con combustible inválido', () => {
  const { values } = mergeLookupData(
    { brand: '', model: '', year: '', fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '' },
    {},
    { brand: '', model: null, year: undefined, fuel_type: 'carbon', power_hp: '150', color: 'Rojo' },
  )

  assert.deepEqual(values, { power_hp: '150' })
})

test('mergeLookupData rellena cambio y fecha de matriculación solo si están vacíos y sin origen', () => {
  const { values, applied, extras } = mergeLookupData(
    { brand: '', model: '', year: '', fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '', transmission: '', registration_date: '' },
    {},
    { brand: 'Seat', transmission: 'manual', registration_date: '2019-05-17' },
  )

  assert.deepEqual(values, { brand: 'Seat' })
  assert.deepEqual(applied, { brand: 'Seat' })
  assert.deepEqual(extras, { transmission: 'manual', registration_date: '2019-05-17' })
})

test('mergeLookupData no pisa el cambio ni la fecha de matriculación que ya tenía el formulario', () => {
  const { values, extras } = mergeLookupData(
    { brand: '', model: '', year: '', fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '', transmission: 'cvt', registration_date: '2020-01-01' },
    {},
    { brand: 'Seat', transmission: 'manual', registration_date: '2019-05-17' },
  )

  assert.deepEqual(values, { brand: 'Seat' })
  assert.deepEqual(extras, {})
})

test('mergeLookupData ignora cambio desconocido o fecha de matriculación inválida', () => {
  const { extras } = mergeLookupData(
    { brand: '', model: '', year: '', fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '', transmission: '', registration_date: '' },
    {},
    { transmission: 'doble embrague', registration_date: '17/05/2019' },
  )

  assert.deepEqual(extras, {})
})

test('mergeLookupData rellena los datos técnicos nuevos solo si están vacíos', () => {
  const { values, extras } = mergeLookupData(
    {
      brand: '', model: '', year: '', fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '',
      transmission: '', registration_date: '', technical_variant: '', engine_code: '', cylinders: '',
      fiscal_power: '', kerb_weight: '', gross_weight: '', tire_size_standard: '', doors: '3', seats: '',
    },
    {},
    {
      brand: 'Volkswagen', technical_variant: '1.9 TDI', engine_code: 'BKC', cylinders: 4,
      fiscal_power: 12.89, kerb_weight: 1325, gross_weight: 1840, tire_size_standard: '205/55 R16', doors: 5, seats: 5,
    },
  )

  assert.deepEqual(values, { brand: 'Volkswagen' })
  assert.deepEqual(extras, {
    technical_variant: '1.9 TDI',
    engine_code: 'BKC',
    cylinders: '4',
    fiscal_power: '12.89',
    kerb_weight: '1325',
    gross_weight: '1840',
    tire_size_standard: '205/55 R16',
    seats: '5',
  })
})

test('mergeLookupData ignora ceros y vacíos en los datos técnicos', () => {
  const { extras } = mergeLookupData(
    {
      brand: '', model: '', year: '', fuel_type: '', power_hp: '', engine_cc: '', emissions_co2: '',
      technical_variant: '', engine_code: '', cylinders: '', fiscal_power: '', kerb_weight: '',
      gross_weight: '', tire_size_standard: '', doors: '', seats: '',
    },
    {},
    {
      cylinders: 0, fiscal_power: '', kerb_weight: '0', gross_weight: null, tire_size_standard: '   ',
      doors: 0, seats: undefined, engine_code: '  ',
    },
  )

  assert.deepEqual(extras, {})
})
