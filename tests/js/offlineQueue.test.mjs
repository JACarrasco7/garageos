import test from 'node:test'
import assert from 'node:assert/strict'
import {
  activeUserId,
  clearUserOfflineData,
  confirmOfflineKm,
  enqueueOfflineItem,
  forgetActiveUser,
  queueStorageKey,
  readQueue,
  readVehicles,
  rememberActiveUser,
  saveVehicles,
  syncQueue,
  vehiclesStorageKey,
  writeQueue,
  xsrfTokenFromCookie,
} from '../../resources/js/lib/offlineQueue.ts'

const memoryStorage = () => {
  const data = new Map()
  return {
    getItem: (key) => (data.has(key) ? data.get(key) : null),
    setItem: (key, value) => data.set(key, String(value)),
    removeItem: (key) => data.delete(key),
    dump: () => Object.fromEntries(data),
  }
}

const jsonResponse = (status, body = null) => ({
  status,
  json: async () => body,
})

const runSync = (storage, userId, request, xsrfToken = () => 'token-1') =>
  syncQueue({ storage, userId, request, xsrfToken: typeof xsrfToken === 'function' ? xsrfToken : () => xsrfToken })

test('guardar un apunte lo deja pendiente en la cola del usuario con su identificador', () => {
  const storage = memoryStorage()
  const now = new Date('2027-01-02T10:00:00.000Z')

  const item = enqueueOfflineItem(storage, 7, {
    kind: 'km',
    vehicleId: 3,
    vehicleLabel: 'Seat León · 1234BCD',
    payload: { km: 120000, recorded_at: '2027-01-02' },
    now,
  })

  assert.equal(item.status, 'pending')
  assert.equal(item.id.length > 10, true)
  assert.equal(readQueue(storage, 7).length, 1)
  assert.equal(readQueue(storage, 7)[0].payload.km, 120000)
  assert.deepEqual(readQueue(storage, 8), [])
})

test('la lista de coches guarda solo id, nombre y matrícula', () => {
  const storage = memoryStorage()

  saveVehicles(storage, 7, [{ id: 3, name: 'Seat León', plate: '1234BCD', owner: 'privado', km: 999 }])
  rememberActiveUser(storage, 7)

  assert.deepEqual(readVehicles(storage, 7), [{ id: 3, name: 'Seat León', plate: '1234BCD' }])
  assert.equal(activeUserId(storage), 7)
  assert.equal(JSON.stringify(storage.dump()).includes('privado'), false)
  assert.equal(storage.getItem(vehiclesStorageKey(7)) !== null, true)
})

test('si la lista de coches aún no ha llegado no se borra la guardada; una lista vacía real sí se guarda', () => {
  const storage = memoryStorage()

  saveVehicles(storage, 7, [{ id: 3, name: 'Seat León', plate: '1234BCD' }])
  saveVehicles(storage, 7, undefined)

  assert.deepEqual(readVehicles(storage, 7), [{ id: 3, name: 'Seat León', plate: '1234BCD' }])

  saveVehicles(storage, 7, [])

  assert.deepEqual(readVehicles(storage, 7), [])
  assert.equal(storage.getItem(vehiclesStorageKey(7)), '[]')
})

test('la cola pendiente se envía aunque la lista de coches aún no haya llegado', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat León', payload: { km: 1000, recorded_at: '2027-01-01' } })

  saveVehicles(storage, 7, undefined)

  const result = await runSync(storage, 7, async () => jsonResponse(302))

  assert.equal(result.sent, 1)
  assert.deepEqual(readQueue(storage, 7), [])
})

test('enviar un apunte usa la ruta de siempre con su clave y lo quita de la cola', async () => {
  const storage = memoryStorage()
  const item = enqueueOfflineItem(storage, 7, {
    kind: 'expense',
    vehicleId: 3,
    vehicleLabel: 'Seat León · 1234BCD',
    payload: { category: 'combustible', amount: 60, spent_at: '2027-01-02' },
  })
  const calls = []

  const result = await runSync(storage, 7, async (url, init) => {
    calls.push({ url, init })
    return jsonResponse(302)
  })

  assert.equal(result.sent, 1)
  assert.equal(result.pending, 0)
  assert.deepEqual(readQueue(storage, 7), [])
  assert.equal(calls[0].url, '/vehicles/3/expenses')
  assert.equal(calls[0].init.method, 'POST')
  assert.equal(calls[0].init.credentials, 'same-origin')
  assert.equal(calls[0].init.headers['X-XSRF-TOKEN'], 'token-1')
  assert.equal(JSON.parse(calls[0].init.body)._idempotency_key, item.id)
  assert.equal(JSON.parse(calls[0].init.body).amount, 60)
})

test('si el servidor rechaza por validación no se borra ni se reintenta: queda con el motivo', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, {
    kind: 'expense',
    vehicleId: 3,
    vehicleLabel: 'Seat León',
    payload: { category: 'combustible', amount: -5, spent_at: '2099-01-01' },
  })
  let calls = 0

  const result = await runSync(storage, 7, async () => {
    calls++
    return jsonResponse(422, {
      message: 'Los datos no son válidos.',
      errors: { amount: ['El importe debe ser mayor que cero.'], spent_at: ['La fecha no puede ser futura.'] },
    })
  })

  const [saved] = readQueue(storage, 7)
  assert.equal(calls, 1)
  assert.equal(result.rejected, 1)
  assert.equal(result.sent, 0)
  assert.equal(saved.status, 'rejected')
  assert.equal(saved.error, 'El importe debe ser mayor que cero.')

  const again = await runSync(storage, 7, async () => {
    calls++
    return jsonResponse(302)
  })
  assert.equal(calls, 1)
  assert.equal(again.sent, 0)
  assert.equal(readQueue(storage, 7).length, 1)
})

test('un coche que ya no es suyo queda rechazado con motivo y sin borrar', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: { km: 1000, recorded_at: '2027-01-01' } })
  enqueueOfflineItem(storage, 7, { kind: 'maintenance', vehicleId: 4, vehicleLabel: 'Audi', payload: { type: 'aceite' } })

  const result = await runSync(storage, 7, async (url) =>
    url.includes('/vehicles/3/') ? jsonResponse(403, { message: 'No tienes permiso.' }) : jsonResponse(404, {}),
  )

  assert.equal(result.rejected, 2)
  assert.deepEqual(
    readQueue(storage, 7).map((item) => [item.status, item.error]),
    [
      ['rejected', 'No tienes permiso para guardar en este coche.'],
      ['rejected', 'Ese coche ya no está en tu garaje.'],
    ],
  )
})

test('el aviso de kilómetros queda pendiente de confirmar a mano y se reenvía confirmado', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: { km: 120000, recorded_at: '2027-01-02' } })
  const notice = 'Has puesto 120.000 km y el coche tenía 100.000. ¿Es correcto?'
  const bodies = []

  const first = await runSync(storage, 7, async (url, init) => {
    bodies.push({ url, body: JSON.parse(init.body) })
    return bodies.length === 1
      ? jsonResponse(422, { errors: { km: [notice] } })
      : jsonResponse(302)
  })

  const [waiting] = readQueue(storage, 7)
  assert.equal(first.needsConfirmation, 1)
  assert.equal(waiting.status, 'needs_confirmation')
  assert.equal(waiting.error, notice)

  const untouched = await runSync(storage, 7, async () => {
    throw new Error('no debería reintentarse solo')
  })
  assert.equal(untouched.sent, 0)
  assert.equal(readQueue(storage, 7)[0].status, 'needs_confirmation')

  confirmOfflineKm(storage, 7, waiting.id)
  const second = await runSync(storage, 7, async (url, init) => {
    bodies.push({ url, body: JSON.parse(init.body) })
    return jsonResponse(302)
  })

  assert.equal(second.sent, 1)
  assert.equal(readQueue(storage, 7).length, 0)
  assert.equal(bodies[1].body.confirmar_km, true)
  assert.equal(bodies[1].body._idempotency_key, waiting.id)
})

test('sin red el apunte se queda en la cola para el siguiente intento', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: { km: 1000, recorded_at: '2027-01-01' } })

  const result = await runSync(storage, 7, async () => {
    throw new TypeError('Failed to fetch')
  })

  assert.equal(result.sent, 0)
  assert.equal(result.pending, 1)
  assert.equal(readQueue(storage, 7)[0].status, 'pending')
})

test('sesión caducada o token viejo: se conserva y no se marca como rechazado', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: { km: 1000, recorded_at: '2027-01-01' } })

  for (const status of [401, 419]) {
    const result = await runSync(storage, 7, async () => jsonResponse(status, { message: 'Unauthenticated.' }))
    assert.equal(result.authRequired, true)
    assert.equal(result.pending, 1)
    assert.equal(readQueue(storage, 7)[0].status, 'pending')
  }
})

test('un error puntual del servidor no borra ni marca el apunte', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: { km: 1000, recorded_at: '2027-01-01' } })

  const result = await runSync(storage, 7, async () => jsonResponse(503, { message: 'No disponible' }))

  assert.equal(result.pending, 1)
  assert.equal(readQueue(storage, 7)[0].status, 'pending')
})

test('el token XSRF sale de la cookie decodificada y se lee en cada intento', async () => {
  assert.equal(xsrfTokenFromCookie('otra=1; XSRF-TOKEN=abc%3D%3D; sesion=xyz'), 'abc==')
  assert.equal(xsrfTokenFromCookie('otra=1'), null)
  assert.equal(xsrfTokenFromCookie('XSRF-TOKEN='), null)

  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: { km: 1000, recorded_at: '2027-01-01' } })
  enqueueOfflineItem(storage, 7, { kind: 'expense', vehicleId: 3, vehicleLabel: 'Seat', payload: { category: 'otro', amount: 10, spent_at: '2027-01-01' } })
  const tokens = ['viejo%3D', 'nuevo%3D']
  const headers = []

  await syncQueue({
    storage,
    userId: 7,
    request: async (url, init) => {
      headers.push(init.headers['X-XSRF-TOKEN'])
      return jsonResponse(302)
    },
    xsrfToken: () => decodeURIComponent(tokens.shift()),
  })

  assert.deepEqual(headers, ['viejo=', 'nuevo='])
})

test('un 200 que no es del servidor (portal de wifi) conserva el apunte pendiente', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: { km: 1000, recorded_at: '2027-01-01' } })

  const result = await runSync(storage, 7, async () => jsonResponse(200, { login: 'wifi' }))

  assert.equal(result.sent, 0)
  assert.equal(result.pending, 1)
  assert.equal(readQueue(storage, 7)[0].status, 'pending')
})

test('si el mismo identificador esta bloqueado (dos pestañas) se conserva y se envía al reintentar', async () => {
  const storage = memoryStorage()
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: { km: 1000, recorded_at: '2027-01-01' } })

  const blocked = await runSync(storage, 7, async () => jsonResponse(409, { message: 'Ya se está guardando. Espera un momento.' }))

  assert.equal(blocked.sent, 0)
  assert.equal(blocked.rejected, 0)
  assert.equal(blocked.pending, 1)
  assert.equal(readQueue(storage, 7)[0].status, 'pending')

  const retried = await runSync(storage, 7, async () => jsonResponse(302))
  assert.equal(retried.sent, 1)
  assert.deepEqual(readQueue(storage, 7), [])
})

test('otra cuenta en el mismo móvil no ve ni envía la cola de la primera', async () => {
  const storage = memoryStorage()
  saveVehicles(storage, 7, [{ id: 3, name: 'Seat León', plate: '1234BCD' }])
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat León', payload: { km: 1000, recorded_at: '2027-01-01' } })
  rememberActiveUser(storage, 7)

  assert.deepEqual(readQueue(storage, 8), [])
  assert.deepEqual(readVehicles(storage, 8), [])
  let calls = 0
  const result = await runSync(storage, 8, async () => {
    calls++
    return jsonResponse(302)
  })

  assert.equal(calls, 0)
  assert.equal(result.sent, 0)
  assert.equal(readQueue(storage, 7).length, 1)
})

test('al cerrar sesión se borran la cola, los coches y la marca de usuario', () => {
  const storage = memoryStorage()
  saveVehicles(storage, 7, [{ id: 3, name: 'Seat León', plate: '1234BCD' }])
  enqueueOfflineItem(storage, 7, { kind: 'km', vehicleId: 3, vehicleLabel: 'Seat León', payload: { km: 1000, recorded_at: '2027-01-01' } })
  rememberActiveUser(storage, 7)
  enqueueOfflineItem(storage, 8, { kind: 'km', vehicleId: 9, vehicleLabel: 'Audi', payload: { km: 2000, recorded_at: '2027-01-01' } })

  clearUserOfflineData(storage, 7)
  forgetActiveUser(storage)

  assert.equal(activeUserId(storage), null)
  assert.equal(storage.getItem(queueStorageKey(7)), null)
  assert.equal(storage.getItem(vehiclesStorageKey(7)), null)
  assert.equal(readQueue(storage, 8).length, 1)
})

test('una cola corrupta no rompe la app y se lee vacía', () => {
  const storage = memoryStorage()
  storage.setItem(queueStorageKey(7), 'no es json')
  assert.deepEqual(readQueue(storage, 7), [])

  storage.setItem(queueStorageKey(7), JSON.stringify([{ id: 'x', kind: 'raro' }, null, 42]))
  assert.deepEqual(readQueue(storage, 7), [])

  writeQueue(storage, 7, [{ id: 'ok', kind: 'km', vehicleId: 3, vehicleLabel: 'Seat', payload: {}, createdAt: '', status: 'pending', error: null }])
  assert.equal(readQueue(storage, 7).length, 1)
})
