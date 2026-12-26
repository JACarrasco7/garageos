/** Google Maps calcula la carretera real entre los puntos. Admite 9 paradas intermedias. */
export const googleMapsUrl = (points: [number, number][]) => {
  const text = (point: [number, number]) => point.join(',')
  const middle = points.slice(1, -1)
  const step = Math.max(1, middle.length / 9)
  const stops = Array.from({ length: Math.min(9, middle.length) }, (_, index) => middle[Math.floor(index * step)])
  const query = new URLSearchParams({
    api: '1',
    travelmode: 'driving',
    origin: text(points[0]),
    destination: text(points[points.length - 1]),
  })
  if (stops.length) query.set('waypoints', stops.map(text).join('|'))

  return `https://www.google.com/maps/dir/?${query}`
}

export const formatDateTime = (value: string) =>
  new Date(value).toLocaleString('es-ES', { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' })
