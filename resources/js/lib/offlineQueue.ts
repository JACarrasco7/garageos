export const OFFLINE_SAVED_MESSAGE = 'Guardado en este móvil. Se enviará al volver la conexión'

export const OFFLINE_KINDS = ['km', 'expense', 'maintenance'] as const
export type OfflineKind = (typeof OFFLINE_KINDS)[number]
export type OfflineStatus = 'pending' | 'needs_confirmation' | 'rejected'

export interface OfflineVehicle {
  id: number
  name: string
  plate: string
}

export interface OfflineItem {
  id: string
  kind: OfflineKind
  vehicleId: number
  vehicleLabel: string
  payload: Record<string, unknown>
  createdAt: string
  status: OfflineStatus
  error: string | null
}

export interface StorageLike {
  getItem(key: string): string | null
  setItem(key: string, value: string): void
  removeItem(key: string): void
}

const PREFIX = 'garageos.offline'
export const ACTIVE_USER_STORAGE_KEY = `${PREFIX}.user`
export const vehiclesStorageKey = (userId: number) => `${PREFIX}.vehicles.${userId}`
export const queueStorageKey = (userId: number) => `${PREFIX}.queue.${userId}`

const readJson = <T>(storage: StorageLike, key: string, fallback: T): T => {
  try {
    const raw = storage.getItem(key)
    return raw ? (JSON.parse(raw) as T) : fallback
  } catch {
    return fallback
  }
}

export const browserIsOffline = (): boolean => typeof navigator !== 'undefined' && navigator.onLine === false

export const newOfflineId = (): string =>
  typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
    ? crypto.randomUUID()
    : `${Date.now()}-${Math.random().toString(36).slice(2)}`

export const activeUserId = (storage: StorageLike): number | null => {
  const saved = readJson<{ id?: unknown } | null>(storage, ACTIVE_USER_STORAGE_KEY, null)
  const id = Number(saved?.id)
  return Number.isInteger(id) && id > 0 ? id : null
}

export const rememberActiveUser = (storage: StorageLike, userId: number): void => {
  storage.setItem(ACTIVE_USER_STORAGE_KEY, JSON.stringify({ id: userId }))
}

export const forgetActiveUser = (storage: StorageLike): void => {
  storage.removeItem(ACTIVE_USER_STORAGE_KEY)
}

export const readVehicles = (storage: StorageLike, userId: number): OfflineVehicle[] => {
  const saved = readJson<unknown>(storage, vehiclesStorageKey(userId), [])

  if (!Array.isArray(saved)) return []

  return saved.flatMap((row) => {
    if (!row || typeof row !== 'object') return []

    const { id, name, plate } = row as Record<string, unknown>
    const vehicleId = Number(id)

    return Number.isInteger(vehicleId) && vehicleId > 0
      ? [{ id: vehicleId, name: String(name ?? ''), plate: String(plate ?? '') }]
      : []
  })
}

export const saveVehicles = (storage: StorageLike, userId: number, vehicles: OfflineVehicle[] | undefined): void => {
  if (vehicles === undefined) return

  const clean = vehicles.map((vehicle) => ({
    id: Number(vehicle.id),
    name: String(vehicle.name ?? ''),
    plate: String(vehicle.plate ?? ''),
  }))
  storage.setItem(vehiclesStorageKey(userId), JSON.stringify(clean))
}

const isKind = (value: unknown): value is OfflineKind => OFFLINE_KINDS.includes(value as OfflineKind)
const isStatus = (value: unknown): value is OfflineStatus =>
  value === 'pending' || value === 'needs_confirmation' || value === 'rejected'

export const readQueue = (storage: StorageLike, userId: number): OfflineItem[] => {
  const saved = readJson<unknown>(storage, queueStorageKey(userId), [])

  if (!Array.isArray(saved)) return []

  return saved.flatMap((row) => {
    if (!row || typeof row !== 'object') return []

    const item = row as Partial<OfflineItem>
    const vehicleId = Number(item.vehicleId)

    if (
      typeof item.id !== 'string' ||
      !isKind(item.kind) ||
      !isStatus(item.status) ||
      !Number.isInteger(vehicleId) ||
      vehicleId <= 0 ||
      !item.payload ||
      typeof item.payload !== 'object'
    ) {
      return []
    }

    return [{
      id: item.id,
      kind: item.kind,
      vehicleId,
      vehicleLabel: String(item.vehicleLabel ?? ''),
      payload: item.payload as Record<string, unknown>,
      createdAt: String(item.createdAt ?? ''),
      status: item.status,
      error: typeof item.error === 'string' ? item.error : null,
    }]
  })
}

export const writeQueue = (storage: StorageLike, userId: number, items: OfflineItem[]): void => {
  storage.setItem(queueStorageKey(userId), JSON.stringify(items))
}

export const enqueueOfflineItem = (
  storage: StorageLike,
  userId: number,
  input: { kind: OfflineKind; vehicleId: number; vehicleLabel: string; payload: Record<string, unknown>; now?: Date },
): OfflineItem => {
  const item: OfflineItem = {
    id: newOfflineId(),
    kind: input.kind,
    vehicleId: input.vehicleId,
    vehicleLabel: input.vehicleLabel,
    payload: input.payload,
    createdAt: (input.now ?? new Date()).toISOString(),
    status: 'pending',
    error: null,
  }

  writeQueue(storage, userId, [...readQueue(storage, userId), item])

  return item
}

export const removeOfflineItem = (storage: StorageLike, userId: number, id: string): void => {
  writeQueue(storage, userId, readQueue(storage, userId).filter((item) => item.id !== id))
}

export const patchOfflineItem = (
  storage: StorageLike,
  userId: number,
  id: string,
  patch: Partial<Omit<OfflineItem, 'id'>>,
): OfflineItem | null => {
  let updated: OfflineItem | null = null
  const items = readQueue(storage, userId).map((item) => {
    if (item.id !== id) return item
    updated = { ...item, ...patch }
    return updated
  })
  writeQueue(storage, userId, items)

  return updated
}

export const confirmOfflineKm = (storage: StorageLike, userId: number, id: string): void => {
  const item = readQueue(storage, userId).find((candidate) => candidate.id === id)
  if (!item) return

  patchOfflineItem(storage, userId, id, {
    status: 'pending',
    error: null,
    payload: { ...item.payload, confirmar_km: true },
  })
}

export const correctOfflineItem = (storage: StorageLike, userId: number, id: string, payload: Record<string, unknown>): void => {
  patchOfflineItem(storage, userId, id, { status: 'pending', error: null, payload })
}

export const clearUserOfflineData = (storage: StorageLike, userId: number): void => {
  storage.removeItem(queueStorageKey(userId))
  storage.removeItem(vehiclesStorageKey(userId))
}

export interface OfflineResponse {
  status: number
  json?: () => Promise<unknown>
}

export interface OfflineRequestInit {
  method: string
  headers: Record<string, string>
  body: string
  credentials: 'same-origin'
  redirect: 'manual'
}

export type OfflineRequest = (url: string, init: OfflineRequestInit) => Promise<OfflineResponse>

export interface SyncQueueOptions {
  storage: StorageLike
  userId: number
  request: OfflineRequest
  xsrfToken: () => string | null
  isKmNotice?: (message: unknown) => boolean
}

const XSRF_COOKIE = 'XSRF-TOKEN'

/** El token de la cookie XSRF-TOKEN (codificado) es lo que Laravel espera en X-XSRF-TOKEN. */
export const xsrfTokenFromCookie = (cookie: string): string | null => {
  const prefix = `${XSRF_COOKIE}=`
  const entry = cookie
    .split(';')
    .map((part) => part.trim())
    .find((part) => part.startsWith(prefix))

  if (!entry) return null

  const raw = entry.slice(prefix.length)
  if (!raw) return null

  try {
    return decodeURIComponent(raw)
  } catch {
    return raw
  }
}

export interface SyncQueueResult {
  sent: number
  rejected: number
  needsConfirmation: number
  pending: number
  authRequired: boolean
}

export const offlineEndpoint = (item: OfflineItem): string => {
  switch (item.kind) {
    case 'km':
      return `/vehicles/${item.vehicleId}/km`
    case 'expense':
      return `/vehicles/${item.vehicleId}/expenses`
    case 'maintenance':
      return `/vehicles/${item.vehicleId}/maintenance`
  }
}

const defaultKmNotice = (message: unknown): boolean =>
  typeof message === 'string' &&
  (message.startsWith('Has puesto ') || message.startsWith('Es menos que los ')) &&
  (message.endsWith('¿Es correcto?') || message.endsWith('¿Guardar de todas formas?'))

const messagesFrom = (payload: unknown): string[] => {
  if (!payload || typeof payload !== 'object') return []

  const record = payload as Record<string, unknown>
  const errors = record.errors
  const messages: string[] = []

  if (errors && typeof errors === 'object') {
    for (const value of Object.values(errors as Record<string, unknown>)) {
      const list = Array.isArray(value) ? value : [value]
      for (const entry of list) {
        if (typeof entry === 'string' && entry.trim()) messages.push(entry)
      }
    }
  }

  if (!messages.length && typeof record.message === 'string' && record.message.trim()) {
    messages.push(record.message)
  }

  return messages
}

const readBody = async (response: OfflineResponse): Promise<unknown> => {
  try {
    return response.json ? await response.json() : null
  } catch {
    return null
  }
}

export const syncQueue = async (options: SyncQueueOptions): Promise<SyncQueueResult> => {
  const { storage, userId } = options
  const isKmNotice = options.isKmNotice ?? defaultKmNotice
  const result: SyncQueueResult = { sent: 0, rejected: 0, needsConfirmation: 0, pending: 0, authRequired: false }
  let items = readQueue(storage, userId)

  for (const item of [...items]) {
    if (item.status !== 'pending') continue

    const token = options.xsrfToken()

    let response: OfflineResponse
    try {
      response = await options.request(offlineEndpoint(item), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          ...(token ? { 'X-XSRF-TOKEN': token } : {}),
        },
        body: JSON.stringify({ ...item.payload, _idempotency_key: item.id }),
        credentials: 'same-origin',
        redirect: 'manual',
      })
    } catch {
      break
    }

    // Solo una redirección del servidor confirma el guardado. Un 200 puede ser un portal cautivo.
    if (response.status === 0 || (response.status >= 300 && response.status < 400)) {
      items = items.filter((candidate) => candidate.id !== item.id)
      writeQueue(storage, userId, items)
      result.sent++
      continue
    }

    if (response.status >= 200 && response.status < 300) break

    if (response.status === 401 || response.status === 419) {
      result.authRequired = true
      break
    }

    if (response.status === 409 || response.status === 429 || response.status >= 500) break

    const messages = messagesFrom(await readBody(response))
    const reject = (error: string) => {
      items = items.map((candidate) => (candidate.id === item.id ? { ...candidate, status: 'rejected' as const, error } : candidate))
      writeQueue(storage, userId, items)
      result.rejected++
    }

    if (response.status === 422) {
      const notice = messages.find((message) => isKmNotice(message))
      if (notice) {
        items = items.map((candidate) =>
          candidate.id === item.id ? { ...candidate, status: 'needs_confirmation' as const, error: notice } : candidate,
        )
        writeQueue(storage, userId, items)
        result.needsConfirmation++
        continue
      }
      reject(messages[0] ?? 'El servidor no ha aceptado estos datos.')
      continue
    }

    if (response.status === 403) {
      reject('No tienes permiso para guardar en este coche.')
      continue
    }

    if (response.status === 404 || response.status === 410) {
      reject('Ese coche ya no está en tu garaje.')
      continue
    }

    reject(messages[0] ?? `El servidor ha rechazado el apunte (${response.status}).`)
  }

  result.pending = items.filter((item) => item.status === 'pending').length

  return result
}
