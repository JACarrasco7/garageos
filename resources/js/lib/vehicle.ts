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
  const extras: Partial<Record<'transmission' | 'registration_date', string>> = {};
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

  if (currentText('transmission') === '') {
    const transmission = textValue(data.transmission).toLowerCase();
    if (transmissionTypes[transmission]) extras.transmission = transmission;
  }

  if (currentText('registration_date') === '') {
    const registrationDate = textValue(data.registration_date);
    if (/^\d{4}-\d{2}-\d{2}$/.test(registrationDate)) extras.registration_date = registrationDate;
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
