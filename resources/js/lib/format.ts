/** Fecha local de hoy en AAAA-MM-DD, para los campos de fecha. */
export const today = () => new Date().toLocaleDateString('sv-SE')

/** Acepta AAAA-MM-DD y las fechas con hora que manda Laravel. */
export const formatDate = (date: string) =>
  new Date(date.length === 10 ? `${date}T00:00:00` : date).toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' })

/** Fecha en palabras, como en el diseño: «12 nov 2026». */
export const formatDateWords = (date: string) =>
  new Date(date.length === 10 ? `${date}T00:00:00` : date).toLocaleDateString('es-ES', { day: 'numeric', month: 'short', year: 'numeric' });

/** Número con separadores de miles, sin unidad. */
export const formatNumber = (value: number) => value.toLocaleString('es-ES', { useGrouping: 'always' } as Intl.NumberFormatOptions);

export const formatKm = (km: number) => `${formatNumber(km)} km`;

const toNumber = (value: number | string) => Number(typeof value === 'string' ? value.replace(',', '.') : value);

/** Número con separadores de miles y coma decimal, como se escribe en España. */
export const formatDecimal = (value: number | string, decimals = 1) =>
  toNumber(value).toLocaleString('es-ES', { maximumFractionDigits: decimals, useGrouping: 'always' } as Intl.NumberFormatOptions);

export const formatConsumption = (value: number | string) => `${formatDecimal(value)} l/100 km`;

export const euros = (amount: number | string) =>
  Number(amount).toLocaleString('es-ES', {
    style: 'currency',
    currency: 'EUR',
    useGrouping: 'always',
  } as Intl.NumberFormatOptions)
