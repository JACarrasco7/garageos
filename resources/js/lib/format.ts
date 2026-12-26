/** Fecha local de hoy en AAAA-MM-DD, para los campos de fecha. */
export const today = () => new Date().toLocaleDateString('sv-SE')

/** Acepta AAAA-MM-DD y las fechas con hora que manda Laravel. */
export const formatDate = (date: string) =>
  new Date(date.length === 10 ? `${date}T00:00:00` : date).toLocaleDateString('es-ES')

export const formatKm = (km: number) => `${km.toLocaleString('es-ES', { useGrouping: 'always' } as Intl.NumberFormatOptions)} km`

export const euros = (amount: number | string) =>
  Number(amount).toLocaleString('es-ES', {
    style: 'currency',
    currency: 'EUR',
    useGrouping: 'always',
  } as Intl.NumberFormatOptions)
