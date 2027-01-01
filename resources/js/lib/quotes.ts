export type QuoteStatus = 'pending' | 'answered' | 'declined' | 'cancelled' | 'accepted' | 'rejected' | 'done'

const clientLabels: Record<QuoteStatus, string> = {
  pending: 'Esperando respuesta',
  answered: 'Respondido',
  declined: 'El taller no puede hacerlo',
  cancelled: 'Anulado',
  accepted: 'Aceptado',
  rejected: 'Rechazado',
  done: 'Apuntado en el historial',
}

const workshopLabels: Record<QuoteStatus, string> = {
  pending: 'Pendiente de responder',
  answered: 'Contestado',
  declined: 'Has dicho que no',
  cancelled: 'Anulado por el cliente',
  accepted: 'El cliente lo ha aceptado',
  rejected: 'El cliente lo ha rechazado',
  done: 'Apuntado en el historial',
}

export const clientQuoteStatusLabel = (status: QuoteStatus, expired = false) =>
  status === 'answered' && expired ? 'Caducado' : (clientLabels[status] ?? status)

export const workshopQuoteStatusLabel = (status: QuoteStatus, expired = false) =>
  status === 'answered' && expired ? 'Caducado' : (workshopLabels[status] ?? status)

export const quoteStatusVariant = (
  status: QuoteStatus,
  expired = false,
): 'default' | 'secondary' | 'destructive' | 'outline' => {
  if (status === 'pending') return 'secondary'
  if (status === 'answered') return expired ? 'outline' : 'default'
  if (status === 'accepted' || status === 'done') return 'default'
  if (status === 'rejected' || status === 'declined') return 'outline'
  return 'secondary'
}
