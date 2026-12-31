/** Clave única por formulario: si el navegador reenvía el mismo envío, el servidor lo reconoce. */
export const newIdempotencyKey = () =>
  typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
    ? crypto.randomUUID()
    : `${Date.now()}-${Math.random().toString(36).slice(2)}`
