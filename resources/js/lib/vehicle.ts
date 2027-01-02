export const dataOriginFields = ['brand', 'model', 'year', 'fuel_type', 'power_hp', 'engine_cc', 'emissions_co2'] as const

export type DataOriginField = (typeof dataOriginFields)[number]

export type DataOrigin = 'catalogo' | 'usuario' | 'papeles' | 'matricula'

export const fuelTypes: Record<string, string> = {
  gasolina: 'Gasolina',
  diesel: 'Diésel',
  hibrido: 'Híbrido',
  electrico: 'Eléctrico',
  glp: 'GLP',
}

export const transmissionTypes: Record<string, string> = {
  manual: 'Manual',
  automatico: 'Automático',
  cvt: 'CVT',
}

export const driveTypes: Record<string, string> = {
  fwd: 'Delantera',
  rwd: 'Trasera',
  '4wd': '4x4',
  awd: 'Total',
}

export const lookupExtraFields = [
  'transmission',
  'registration_date',
  'technical_variant',
  'engine_code',
  'cylinders',
  'fiscal_power',
  'kerb_weight',
  'gross_weight',
  'tire_size_standard',
  'doors',
  'seats',
] as const

export type LookupExtraField = (typeof lookupExtraFields)[number]

const lookupNumericFields: readonly LookupExtraField[] = [
  'cylinders',
  'fiscal_power',
  'kerb_weight',
  'gross_weight',
  'doors',
  'seats',
]

export interface EngineVariant {
  fuel_type: string
  engine_cc: number | null
  power_kw: number
  power_cv: number
  co2: number | null
  year_from: number
  year_to: number | null
  commercial_name: string | null
  sources: string[]
}

export const fuelLabel = (fuel: string) => (fuelTypes[fuel] ?? fuel).toLowerCase()

const textValue = (raw: unknown) => (raw === null || raw === undefined ? '' : String(raw).trim());

export const mergeLookupData = (
  current: Record<string, unknown>,
  origins: Partial<Record<DataOriginField, DataOrigin>>,
  data: Record<string, unknown>,
  validFuels: Record<string, string> = fuelTypes,
) => {
  const values: Partial<Record<DataOriginField, string>> = {};
  const applied: Partial<Record<DataOriginField, string>> = {};
  const extras: Partial<Record<LookupExtraField, string>> = {};
  const currentText = (field: string) => textValue(current[field]);

  for (const field of dataOriginFields) {
    const raw = data[field];
    if (raw === null || raw === undefined) continue;
    const value = String(raw).trim();
    if (value === '') continue;
    if (field === 'fuel_type' && !validFuels[value]) continue;

    const currentValue = currentText(field);
    if (currentValue !== '' && origins[field] !== 'matricula') continue;

    values[field] = value;
    applied[field] = value;
  }

  for (const field of lookupExtraFields) {
    if (currentText(field) !== '') continue;
    const value = textValue(data[field]);
    if (value === '') continue;

    if (field === 'transmission') {
      const transmission = value.toLowerCase();
      if (transmissionTypes[transmission]) extras.transmission = transmission;
      continue;
    }

    if (field === 'registration_date') {
      if (/^\d{4}-\d{2}-\d{2}$/.test(value)) extras.registration_date = value;
      continue;
    }

    if (lookupNumericFields.includes(field) && !(Number(value) > 0)) continue;

    extras[field] = value;
  }

  return { values, applied, extras };
};

export const engineLiters = (cc: number) => (cc / 1000).toFixed(1)

export const engineDescription = (fuel: string | null, cc: number | null, powerHp: number | null) => {
  const parts: string[] = []
  if (powerHp) parts.push(`${powerHp} CV`)
  if (cc) parts.push(fuel ? `${engineLiters(cc)} ${fuelLabel(fuel)}` : engineLiters(cc))
  else if (fuel) parts.push(fuelLabel(fuel))
  return parts.join(' · ')
}

// Mismo formato que comprueba el servidor (VehicleFieldChecker) y texto de sus errores.
const PLATE_FORMATS = [/^\d{4}[A-Z]{3}$/, /^[A-Z]{1,2}\d{4}[A-Z]{1,2}$/, /^(?:[EHPCRST]\d{4}[A-Z]{2}|(?:CD|CC|OI)\d{4}[A-Z]{0,2})$/]
const PLATE_LOOSE_FORMAT = /^[A-Z0-9]{4,10}$/
const PLATE_MAX_LENGTH = 10
const VIN_MAX_LENGTH = 17

export const VIN_PATTERN = /^[A-HJ-NPR-Z0-9]{17}$/

export const plateFormatError = (raw: string): string | null => {
  const plate = raw.toUpperCase().replace(/[\s\-.]/g, '')
  if (plate === '') return null
  if (plate.length > PLATE_MAX_LENGTH) return `La matrícula no puede tener más de ${PLATE_MAX_LENGTH} caracteres.`
  // Las que no son españolas pero parecen matrícula son «dudosas»: el servidor pide confirmarlas.
  if (PLATE_FORMATS.some((pattern) => pattern.test(plate)) || PLATE_LOOSE_FORMAT.test(plate)) return null
  return 'La matrícula no tiene un formato válido.'
}

export const vinFormatError = (raw: string): string | null => {
  const vin = raw.trim().toUpperCase()
  if (vin === '' || VIN_PATTERN.test(vin)) return null
  if (vin.length > VIN_MAX_LENGTH) return `El bastidor no puede tener más de ${VIN_MAX_LENGTH} caracteres.`
  return 'El bastidor debe tener 17 caracteres y no puede llevar I, O ni Q.'
}

export const engineKey = (engine: EngineVariant) => `${engine.fuel_type}|${engine.engine_cc ?? ''}|${engine.power_kw}`

export const engineLabel = (engine: EngineVariant) => {
  const fuel = fuelLabel(engine.fuel_type)
  const size = engine.engine_cc ? `${engineLiters(engine.engine_cc)} ${fuel}` : fuel
  const years = engine.year_to === null
    ? `desde ${engine.year_from}`
    : engine.year_to === engine.year_from
      ? `${engine.year_from}`
      : `${engine.year_from}–${engine.year_to}`
  return `${engine.power_cv} CV · ${size} · ${years}`
}
