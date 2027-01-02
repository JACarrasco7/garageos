import { reactive } from 'vue'
import { toast } from 'vue-sonner'
import {
  OFFLINE_SAVED_MESSAGE,
  activeUserId,
  browserIsOffline,
  clearUserOfflineData,
  confirmOfflineKm,
  correctOfflineItem,
  enqueueOfflineItem,
  forgetActiveUser,
  readQueue,
  readVehicles,
  rememberActiveUser,
  removeOfflineItem,
  saveVehicles,
  syncQueue,
  xsrfTokenFromCookie,
  type OfflineItem,
  type OfflineKind,
  type OfflineVehicle,
} from '@/lib/offlineQueue'

const state = reactive({
  userId: null as number | null,
  items: [] as OfflineItem[],
  vehicles: [] as OfflineVehicle[],
  syncing: false,
  authRequired: false,
})

const browserStorage = () => window.localStorage

const readXsrfToken = () => (typeof document === 'undefined' ? null : xsrfTokenFromCookie(document.cookie))

const refresh = () => {
  state.items = state.userId === null ? [] : readQueue(browserStorage(), state.userId)
  state.vehicles = state.userId === null ? [] : readVehicles(browserStorage(), state.userId)
}

export function useOfflineQueue() {
  const init = (userId: number, vehicles?: OfflineVehicle[]) => {
    if (state.userId !== userId) {
      state.userId = userId
      state.authRequired = false
    }

    rememberActiveUser(browserStorage(), userId)
    saveVehicles(browserStorage(), userId, vehicles)
    refresh()
  }

  const enqueue = (kind: OfflineKind, vehicleId: number, payload: Record<string, unknown>) => {
    const storage = browserStorage()
    const userId = state.userId ?? activeUserId(storage)
    if (userId === null) return null

    const vehicle = readVehicles(storage, userId).find((candidate) => candidate.id === vehicleId)
    const item = enqueueOfflineItem(storage, userId, {
      kind,
      vehicleId,
      vehicleLabel: vehicle ? `${vehicle.name} · ${vehicle.plate}` : `Coche #${vehicleId}`,
      payload,
    })

    if (state.userId !== userId) state.userId = userId
    refresh()

    return item
  }

  const saveOffline = (kind: OfflineKind, vehicleId: number, payload: Record<string, unknown>): boolean => {
    if (!enqueue(kind, vehicleId, payload)) {
      toast.error('No se ha podido guardar en este móvil. Inténtalo de nuevo.')
      return false
    }

    toast.success(OFFLINE_SAVED_MESSAGE)

    return true
  }

  const pendingCount = (): number => {
    const storage = browserStorage()

    if (state.userId !== null) return state.items.length

    const userId = activeUserId(storage)
    return userId === null ? 0 : readQueue(storage, userId).length
  }

  const sync = async () => {
    if (state.userId === null || state.syncing || browserIsOffline()) return null

    state.syncing = true

    try {
      const result = await syncQueue({
        storage: browserStorage(),
        userId: state.userId,
        request: (url, init) => fetch(url, init),
        xsrfToken: readXsrfToken,
      })

      state.authRequired = result.authRequired
      refresh()

      if (result.sent > 0) {
        toast.success(result.sent === 1 ? 'Se ha enviado 1 apunte guardado.' : `Se han enviado ${result.sent} apuntes guardados.`)
      }

      if (result.rejected + result.needsConfirmation > 0) {
        toast.error('Hay apuntes que necesitan tu revisión.')
      }

      return result
    } finally {
      state.syncing = false
    }
  }

  const discard = (id: string) => {
    if (state.userId === null) return

    removeOfflineItem(browserStorage(), state.userId, id)
    refresh()
  }

  const confirmKm = async (id: string) => {
    if (state.userId === null) return

    confirmOfflineKm(browserStorage(), state.userId, id)
    refresh()
    await sync()
  }

  const correct = async (id: string, payload: Record<string, unknown>) => {
    if (state.userId === null) return

    correctOfflineItem(browserStorage(), state.userId, id, payload)
    refresh()
    await sync()
  }

  const clearAll = () => {
    const storage = browserStorage()
    const userId = state.userId ?? activeUserId(storage)

    if (userId !== null) {
      clearUserOfflineData(storage, userId)
    }

    forgetActiveUser(storage)
    state.userId = null
    state.items = []
    state.vehicles = []
    state.authRequired = false
  }

  const reset = () => {
    state.userId = null
    state.items = []
    state.vehicles = []
    state.authRequired = false
  }

  return { state, init, enqueue, saveOffline, pendingCount, sync, discard, confirmKm, correct, clearAll, reset }
}
