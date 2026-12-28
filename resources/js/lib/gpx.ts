export type Point = [number, number]

export const MAX_GPX_POINTS = 25
export const GPX_MAX_BYTES = 5 * 1024 * 1024

export class GpxImportError extends Error {
  constructor(message: string) {
    super(message)
    this.name = 'GpxImportError'
  }
}

const samePoint = (a: Point, b: Point) => a[0] === b[0] && a[1] === b[1]

const segmentDistanceSquared = (point: Point, start: Point, end: Point) => {
  let x1 = start[0]
  let y1 = start[1]
  const x2 = end[0]
  const y2 = end[1]
  const dx = x2 - x1
  const dy = y2 - y1

  if (dx !== 0 || dy !== 0) {
    const t = ((point[0] - x1) * dx + (point[1] - y1) * dy) / (dx * dx + dy * dy)
    if (t > 1) {
      x1 = x2
      y1 = y2
    } else if (t > 0) {
      x1 += dx * t
      y1 += dy * t
    }
  }

  const px = point[0] - x1
  const py = point[1] - y1

  return px * px + py * py
}

const simplify = (points: Point[], toleranceSquared: number) => {
  const keep = new Uint8Array(points.length)
  keep[0] = 1
  keep[points.length - 1] = 1
  const stack: [number, number][] = [[0, points.length - 1]]

  while (stack.length) {
    const [first, last] = stack.pop() as [number, number]
    let maxDistance = 0
    let index = -1

    for (let i = first + 1; i < last; i++) {
      const distance = segmentDistanceSquared(points[i], points[first], points[last])
      if (distance > maxDistance) {
        maxDistance = distance
        index = i
      }
    }

    if (index !== -1 && maxDistance > toleranceSquared) {
      keep[index] = 1
      stack.push([first, index], [index, last])
    }
  }

  return points.filter((_, index) => keep[index] === 1)
}

/**
 * Reduce el trazado a `maxPoints` conservando inicio, fin y la forma de las curvas.
 */
export const reducePoints = (points: Point[], maxPoints = MAX_GPX_POINTS): Point[] => {
  if (!Number.isInteger(maxPoints) || maxPoints < 2) {
    throw new RangeError('maxPoints debe ser al menos 2')
  }

  const unique = points
    .map(([lat, lng]) => [lat, lng] as Point)
    .filter((point, index, list) => index === 0 || !samePoint(point, list[index - 1]))

  if (unique.length <= maxPoints) return unique

  const start = unique[0]
  const end = unique[unique.length - 1]
  let maxDistance = 0
  for (let i = 1; i < unique.length - 1; i++) {
    maxDistance = Math.max(maxDistance, segmentDistanceSquared(unique[i], start, end))
  }

  let low = 0
  let high = maxDistance
  let result = [start, end]

  for (let iteration = 0; iteration < 40 && low < high; iteration++) {
    const middle = (low + high) / 2
    const candidate = simplify(unique, middle)
    if (candidate.length > maxPoints) {
      low = middle
    } else {
      high = middle
      result = candidate
    }
  }

  return result
}

const rawCoordinate = (value: string | null) => {
  if (value === null || value.trim() === '') return Number.NaN
  return Number(value)
}

const XML_ENTITIES: Record<string, string> = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'" }

const decodeXmlEntities = (value: string) =>
  value.replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (match, entity: string) => {
    if (!entity.startsWith('#')) return XML_ENTITIES[entity] ?? match

    const hex = entity[1].toLowerCase() === 'x'
    const code = Number.parseInt(entity.slice(hex ? 2 : 1), hex ? 16 : 10)
    return Number.isInteger(code) && code >= 1 && code <= 0x10ffff ? String.fromCodePoint(code) : ''
  })

const decodeXmlText = (value: string) =>
  value.replace(/<!\[CDATA\[([\s\S]*?)\]\]>|([^<]+)/g, (_, cdata: string | undefined, text: string | undefined) =>
    cdata !== undefined ? cdata : decodeXmlEntities(text ?? ''),
  )

const gpxElementName = (content: string, element: string): string | null => {
  const blocks = content.matchAll(
    new RegExp(`<((?:[\\w.-]+:)?)${element}\\b[^>]*>([\\s\\S]*?)<\\/\\1${element}>`, 'gi'),
  )

  for (const [, prefix, body] of blocks) {
    const match = new RegExp(`<${prefix}name\\b[^>]*>([\\s\\S]*?)<\\/${prefix}name>`, 'i').exec(body)
    if (!match) continue

    const name = decodeXmlText(match[1]).replace(/\s+/g, ' ').trim()
    if (name) return name
  }

  return null
}

/**
 * Devuelve el nombre del GPX (track, ruta o metadata), limpio y recortado a `maxLength`.
 */
export const gpxName = (content: string, maxLength: number): string | null => {
  if (!Number.isInteger(maxLength) || maxLength < 1) {
    throw new RangeError('maxLength debe ser al menos 1')
  }

  for (const element of ['trk', 'rte', 'metadata']) {
    const name = gpxElementName(content, element)
    if (name) return name.slice(0, maxLength).trim()
  }

  return null
}

/**
 * Lee un GPX en el navegador y devuelve sus puntos como [latitud, longitud].
 */
export const parseGpx = (content: string): Point[] => {
  if (!content.trim()) throw new GpxImportError('El archivo está vacío.')

  const document = new DOMParser().parseFromString(content, 'application/xml')
  const hasParseError = document.getElementsByTagName('parsererror').length > 0 ||
    document.getElementsByTagNameNS('*', 'parsererror').length > 0
  if (hasParseError || document.documentElement?.localName?.toLowerCase() !== 'gpx') {
    throw new GpxImportError('No se pudo leer el archivo. Comprueba que sea un GPX válido.')
  }

  let nodes = Array.from(document.getElementsByTagNameNS('*', 'trkpt'))
  if (!nodes.length) nodes = Array.from(document.getElementsByTagNameNS('*', 'rtept'))
  if (!nodes.length) {
    throw new GpxImportError('El GPX no tiene puntos de ruta. Debe incluir un recorrido con trkpt o rtept.')
  }

  const points: Point[] = []
  for (const node of nodes) {
    const lat = rawCoordinate(node.getAttribute('lat'))
    const lng = rawCoordinate(node.getAttribute('lon'))
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
      throw new GpxImportError('El GPX tiene puntos con coordenadas que no son válidas.')
    }
    if (!points.length || !samePoint(points[points.length - 1], [lat, lng])) points.push([lat, lng])
  }

  if (points.length < 2) {
    throw new GpxImportError('El GPX necesita al menos dos puntos distintos para dibujar una ruta.')
  }

  return points
}
