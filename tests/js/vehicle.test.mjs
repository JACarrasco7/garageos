import test from 'node:test'
import assert from 'node:assert/strict'
import { mergeLookupData, plateFormatError, vinFormatError } from '../../resources/js/lib/vehicle.ts'

test('plateFormatError acepta las matrículas válidas con y sin separadores', () => {
  for (const plate of ['1234 BCD', '1234bcd', 'M-1234-AB', 'H1234AB', 'CD1234AB', 'OI1234']) {
    assert.equal(plateFormatError(plate), null, plate)
  }
})

test('plateFormatError rechaza con el texto del servidor lo que no tiene formato', () => {
  assert.equal(plateFormatError('!!!'), 'La matrícula no tiene un formato válido.')
  assert.equal(plateFormatError('12'), 'La matrícula no tiene un formato válido.')
  assert.equal(plateFormatError('????'), 'La matrícula no tiene un formato válido.')
  assert.equal(plateFormatError('12345678901'), 'La matrícula no puede tener más de 10 caracteres.')
})

test('plateFormatError deja pasar lo dudoso para que lo confirme el servidor y no marca vacío', () => {
  assert.equal(plateFormatError('AB-123-CD'), null)
  assert.equal(plateFormatError('1234BCD9'), null)
  assert.equal(plateFormatError(''), null)
  assert.equal(plateFormatError('   '), null)
})

test('vinFormatError valida 17 caracteres sin I, O ni Q y es opcional', () => {
  const invalid = 'El bastidor debe tener 17 caracteres y no puede llevar I, O ni Q.'
  assert.equal(vinFormatError('wvwzzz1kzaw000001'), null)
  assert.equal(vinFormatError(''), null)
  assert.equal(vinFormatError('   '), null)
  assert.equal(vinFormatError('ABC'), invalid)
  assert.equal(vinFormatError('WVWZZZ1KZAW00000I'), invalid)
  assert.equal(vinFormatError('WVWZZZ1KZAW00000O'), invalid)
  assert.equal(vinFormatError('WVWZZZ1KZAW00000Q'), invalid)
  assert.equal(vinFormatError('WVW-ZZZ-1KZAW-000001'), 'El bastidor no puede tener más de 17 caracteres.')
})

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
