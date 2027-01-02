<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'
import PhotoPicker from '@/Components/PhotoPicker.vue'
import RedactImage from '@/Components/RedactImage.vue'
import { useConfirm } from '@/Composables/useConfirm'
import { useKmConfirmation } from '@/Composables/useKmConfirmation'
import { useOfflineQueue } from '@/Composables/useOfflineQueue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { maintenanceTitles, maintenanceTypes } from '@/lib/maintenance'
import { formatDate, today } from '@/lib/format'
import { newIdempotencyKey } from '@/lib/idempotency'
import { browserIsOffline } from '@/lib/offlineQueue'

type WorkshopOption = { id: number; name: string; city: string | null; province: string | null }

const props = defineProps<{
  vehicle: { id: number; current_km: number }
  entry?: {
    id: number
    type: string
    title: string
    description: string | null
    km_at_service: number
    service_date: string
    cost: string | null
    notes: string | null
    workshop_id: number | null
    has_invoice: boolean
    issue_id?: number | null
    photos: number[]
  }
  workshop?: WorkshopOption | null
  issues?: { id: number; title: string; reported_date: string }[]
  initial?: {
    type?: string
    issue_id?: number
    title?: string
    description?: string | null
    km_at_service?: number
    cost?: string | number
    workshop_id?: number | null
    quote_id?: number
  } | null
}>()

const cancelUrl = computed(() => route('maintenance.vehicle.index', props.vehicle.id))

// Desde otras pantallas se puede llegar con el tipo elegido: ?type=modificacion
const params = new URLSearchParams(window.location.search)
const asked = params.get('type')
const askedTitle = params.get('title') ?? ''
const initialType = asked && asked in maintenanceTypes ? asked : 'aceite'

const initialValues = {
  type: props.entry?.type ?? props.initial?.type ?? initialType,
  title: props.entry?.title ?? props.initial?.title ?? askedTitle,
  km_at_service: props.entry?.km_at_service ?? props.initial?.km_at_service ?? props.vehicle.current_km,
  service_date: props.entry?.service_date ?? today(),
  cost: props.entry?.cost ?? (props.initial?.cost !== undefined ? String(props.initial.cost) : ''),
}

const page = usePage()
const { confirm } = useConfirm()
const { confirmKmJump } = useKmConfirmation()
const canReadInvoice = computed(() => Boolean(page.props.documentReader))
const hasInvoiceConsent = ref(Boolean(page.props.aiDocumentConsentAt))

watch(
  () => page.props.aiDocumentConsentAt,
  (value) => {
    hasInvoiceConsent.value = Boolean(value)
  },
)

const form = useForm({
  type: initialValues.type,
  title: initialValues.title,
  description: props.entry?.description ?? props.initial?.description ?? '',
  km_at_service: initialValues.km_at_service,
  service_date: initialValues.service_date,
  cost: initialValues.cost,
  notes: props.entry?.notes ?? '',
  workshop_id: props.entry?.workshop_id ?? props.initial?.workshop_id ?? props.workshop?.id ?? null,
  quote_id: props.initial?.quote_id ?? null,
  issue_id: props.entry?.issue_id ?? props.initial?.issue_id ?? null,
  invoice: null as File | null,
  photos: [] as File[],
  remove_photos: [] as number[],
  next_date: '',
  next_km: '',
  remove_invoice: false,
  confirmar_km: false,
  _idempotency_key: props.entry ? '' : newIdempotencyKey(),
})

const redacted = ref(false)
const readingInvoice = ref(false)
const savingConsent = ref(false)
const invoiceReadError = ref('')
const invoiceReadDone = ref(false)
const filledFields = ref<string[]>([])
let invoiceReadRequest = 0

const resetInvoiceReadState = () => {
  invoiceReadRequest++
  readingInvoice.value = false
  invoiceReadError.value = ''
  invoiceReadDone.value = false
  filledFields.value = []
}

const onRedacted = (file: File) => {
  form.invoice = file
  redacted.value = true
  resetInvoiceReadState()
}
const onInvoiceChange = (files: File[]) => {
  redacted.value = false
  form.invoice = files[0] ?? null
  resetInvoiceReadState()
}

const maxPhotos = 6
const photoError = computed(() => Object.entries(form.errors).find(([field]) => field.startsWith('photos'))?.[1])

const suggestedTitle = computed(() => maintenanceTitles[form.type])

// Los cuatro de casi siempre; el resto, a un toque.
const common = ['aceite', 'itv', 'neumaticos', 'frenos']
const allTypes = ref(!common.includes(form.type))
const shownTypes = computed(() => (allTypes.value ? Object.keys(maintenanceTypes) : common))

const essential = ['type', 'service_date', 'km_at_service', 'invoice', 'cost']
const more = ref(Boolean(props.entry))

const selectedWorkshop = ref<WorkshopOption | null>(props.workshop ?? null)
const workshopQuery = ref('')
const workshopResults = ref<WorkshopOption[]>([])
const workshopSearching = ref(false)
const workshopSearched = ref(false)
const workshopError = ref('')
let workshopTimer: ReturnType<typeof setTimeout> | undefined
let workshopRequest = 0

const searchWorkshops = async (term: string) => {
  const request = ++workshopRequest
  workshopSearching.value = true
  workshopError.value = ''
  try {
    const response = await fetch(route('workshops.search', { q: term }), {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
    if (!response.ok) throw new Error(`Error ${response.status}`)
    const data = await response.json()
    if (request !== workshopRequest) return
    workshopResults.value = data.workshops ?? []
    workshopSearched.value = true
  } catch {
    if (request !== workshopRequest) return
    workshopResults.value = []
    workshopSearched.value = true
    workshopError.value = 'No se pudo buscar el taller. Inténtalo de nuevo.'
  } finally {
    if (request === workshopRequest) workshopSearching.value = false
  }
}

watch(workshopQuery, (value) => {
  clearTimeout(workshopTimer)
  const term = value.trim()
  if (!term) {
    workshopRequest++
    workshopResults.value = []
    workshopSearched.value = false
    workshopSearching.value = false
    workshopError.value = ''
    return
  }
  workshopTimer = setTimeout(() => searchWorkshops(term), 300)
})

onBeforeUnmount(() => {
  clearTimeout(workshopTimer)
  invoiceReadRequest++
})

const chooseWorkshop = (workshop: WorkshopOption) => {
  selectedWorkshop.value = workshop
  form.workshop_id = workshop.id
  workshopQuery.value = ''
}

const clearWorkshop = () => {
  selectedWorkshop.value = null
  form.workshop_id = null
}

const fieldLabels: Record<string, string> = {
  service_date: 'fecha',
  km_at_service: 'kilómetros',
  cost: 'coste',
  type: 'tipo',
  title: 'título',
  workshop_name: 'taller',
}
const filledLabels = computed(() => filledFields.value.map((field) => fieldLabels[field] ?? field))

const applyInvoiceData = (data: Record<string, unknown> | null) => {
  if (!data || typeof data !== 'object') {
    invoiceReadError.value = 'No se pudo leer la factura. Prueba otra foto o rellena los datos a mano.'
    return
  }

  const filled: string[] = []
  const text = (value: unknown) => (typeof value === 'string' ? value.trim() : '')

  // Mismos datos que devuelve el lector de documentos para una factura.
  const date = text(data.fecha)
  if (date && (!form.service_date || (!props.entry && form.service_date === initialValues.service_date))) {
    form.service_date = date
    filled.push('service_date')
  }

  const km = data.km
  const currentKm = Number(form.km_at_service)
  if (
    typeof km === 'number' &&
    Number.isFinite(km) &&
    km > 0 &&
    (!form.km_at_service || Number.isNaN(currentKm) || (!props.entry && currentKm === Number(initialValues.km_at_service)))
  ) {
    form.km_at_service = km
    filled.push('km_at_service')
  }

  const cost = data.importe
  if (typeof cost === 'number' && Number.isFinite(cost) && cost > 0 && (!form.cost || form.cost === '')) {
    form.cost = String(cost)
    filled.push('cost')
  }

  const type = text(data.tipo)
  if (type && type in maintenanceTypes && !props.entry && form.type === initialValues.type) {
    form.type = type
    filled.push('type')
    if (!common.includes(type)) allTypes.value = true
  }

  const title = text(data.titulo)
  if (title && !form.title.trim()) {
    form.title = title
    filled.push('title')
  }

  const workshopName = text(data.taller)
  if (workshopName && !selectedWorkshop.value && !workshopQuery.value.trim()) {
    workshopQuery.value = workshopName
    filled.push('workshop_name')
  }

  filledFields.value = filled
  invoiceReadDone.value = true
  if (filled.includes('title') || filled.includes('workshop_name')) more.value = true
}

const jsonHeaders = () => ({
  Accept: 'application/json',
  'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
})

const readInvoice = async () => {
  if (!form.invoice || !form.invoice.type.startsWith('image/') || readingInvoice.value) return

  const request = ++invoiceReadRequest
  readingInvoice.value = true
  invoiceReadError.value = ''
  invoiceReadDone.value = false
  filledFields.value = []

  const body = new FormData()
  body.append('tipo', 'factura')
  body.append('file', form.invoice)

  try {
    const response = await fetch(route('documents.read.analyze', props.vehicle.id), {
      method: 'POST',
      credentials: 'include',
      headers: jsonHeaders(),
      body,
    })
    const payload = await response.json().catch(() => null)

    if (request !== invoiceReadRequest) return

    if (!response.ok) {
      if (response.status === 403) hasInvoiceConsent.value = false
      const fileError = payload?.errors?.file
      const message = typeof fileError === 'string'
        ? fileError
        : Array.isArray(fileError)
          ? fileError[0]
          : typeof payload?.message === 'string'
            ? payload.message
            : ''
      invoiceReadError.value = message || 'No se pudo leer la factura. Prueba de nuevo o rellena los datos a mano.'
      return
    }

    applyInvoiceData(payload?.datos ?? null)
  } catch {
    if (request !== invoiceReadRequest) return
    invoiceReadError.value = 'No se pudo leer la factura. Comprueba tu conexión o rellena los datos a mano.'
  } finally {
    if (request === invoiceReadRequest) readingInvoice.value = false
  }
}

const requestInvoiceRead = async () => {
  if (!form.invoice || !form.invoice.type.startsWith('image/') || readingInvoice.value || savingConsent.value) return

  if (!hasInvoiceConsent.value) {
    const accepted = await confirm({
      title: 'Leer la factura con IA',
      message: 'La foto se enviará a un servicio externo de IA para leer la factura. Tapa antes tu nombre y tu dirección. Puedes retirar el permiso en Configuración.',
      confirmLabel: 'Aceptar y leer',
      link: { href: route('privacy'), label: 'Política de privacidad' },
    })
    if (!accepted) return

    savingConsent.value = true
    invoiceReadError.value = ''
    try {
      const response = await fetch(route('ai-document-consent.store'), {
        method: 'POST',
        credentials: 'include',
        headers: jsonHeaders(),
      })
      if (!response.ok) throw new Error(`Error ${response.status}`)
      hasInvoiceConsent.value = true
    } catch {
      invoiceReadError.value = 'No se pudo guardar el permiso. Inténtalo de nuevo o rellena los datos a mano.'
      return
    } finally {
      savingConsent.value = false
    }
  }

  await readInvoice()
}

const { saveOffline } = useOfflineQueue()

const resetAfterOfflineSave = () => {
  form.clearErrors()
  form.title = ''
  form.description = ''
  form.cost = ''
  form.notes = ''
  form.service_date = today()
  form.km_at_service = props.vehicle.current_km
  form.confirmar_km = false
  form.workshop_id = props.workshop?.id ?? null
  form.issue_id = props.initial?.issue_id ?? null
  form.quote_id = props.initial?.quote_id ?? null
  form._idempotency_key = newIdempotencyKey()
  selectedWorkshop.value = props.workshop ?? null
  readingInvoice.value = false
  invoiceReadError.value = ''
  invoiceReadDone.value = false
  filledFields.value = []
}

const queueOffline = (): boolean => {
  if (props.entry) {
    toast.error('Sin conexión no se pueden editar trabajos. Los cambios no se han guardado.')
    return false
  }

  if (form.invoice || form.photos.length > 0) {
    toast.error('Sin conexión no se pueden guardar fotos ni facturas. Quítalas o espera a tener conexión: lo escrito sigue en el formulario.')
    return false
  }

  const saved = saveOffline('maintenance', props.vehicle.id, {
    type: form.type,
    title: form.title.trim() || suggestedTitle.value || maintenanceTypes[form.type] || 'Trabajo',
    description: form.description.trim() || null,
    km_at_service: form.km_at_service,
    service_date: form.service_date,
    cost: form.cost === '' ? null : form.cost,
    notes: form.notes.trim() || null,
    workshop_id: form.workshop_id ?? null,
    issue_id: form.issue_id ?? null,
    quote_id: form.quote_id ?? null,
  })

  if (saved) resetAfterOfflineSave()

  return saved
}

const submit = () => send(false)

const send = (confirmed: boolean) => {
  if (browserIsOffline()) {
    queueOffline()
    return
  }

  form.title ||= suggestedTitle.value ?? ''
  if (!confirmed) form.confirmar_km = false
  // Un error en un campo plegado no puede quedarse escondido.
  const options = {
    onSuccess: () => {
      form.confirmar_km = false
    },
    onNetworkError: () => {
      queueOffline()
    },
    onError: async (errors: Record<string, string>) => {
      if (Object.keys(errors).some((field) => !essential.includes(field))) more.value = true
      if (!confirmed && (await confirmKmJump(errors.km_at_service, () => form.clearErrors('km_at_service')))) {
        form.confirmar_km = true
        send(true)
      }
    },
  }
  if (props.entry) {
    // PHP solo lee ficheros en POST, así que el PUT va dentro.
    form
      .transform(({ quote_id, ...data }) => ({ ...data, remove_invoice: data.remove_invoice ? 1 : 0, _method: 'put' }))
      .post(route(`maintenance.update`, props.entry.id), options)
  } else {
    form
      .transform(({ remove_invoice, quote_id, ...data }) => (quote_id ? { ...data, quote_id } : data))
      .post(route(`maintenance.store`, props.vehicle.id), options)
  }
}
</script>

<template>
  <form class="space-y-5" @submit.prevent="submit">
    <div v-if="initial?.quote_id" class="space-y-1">
      <p class="rounded-lg border border-border bg-muted/40 p-3 text-sm">
        Estás apuntando el presupuesto aceptado{{ selectedWorkshop ? ` de ${selectedWorkshop.name}` : '' }}.
        Revisa la fecha y los kilómetros.
      </p>
      <p v-if="form.errors.quote_id" class="text-sm text-destructive">{{ form.errors.quote_id }}</p>
    </div>
    <fieldset class="space-y-2">
      <legend class="mb-2 text-sm font-medium">
        Qué se ha hecho
        <span v-if="filledFields.includes('type')" class="ml-1 text-xs font-normal text-primary">IA · revisar</span>
      </legend>
      <div class="flex flex-wrap gap-2">
        <button
          v-for="value in shownTypes"
          :key="value"
          type="button"
          class="min-h-11 rounded-lg border px-4 text-sm font-medium"
          :class="form.type === value ? 'border-primary bg-primary text-primary-foreground' : 'border-input bg-card hover:border-primary'"
          :aria-pressed="form.type === value"
          @click="form.type = value"
        >
          {{ maintenanceTypes[value] }}
        </button>
        <button v-if="!allTypes" type="button" class="min-h-11 px-2 text-sm font-medium text-primary underline" @click="allTypes = true">
          Más tipos
        </button>
      </div>
      <p v-if="form.errors.type" class="text-sm text-destructive">{{ form.errors.type }}</p>
    </fieldset>

    <template v-if="!suggestedTitle">
    <div class="space-y-2">
      <Label for="title">
        Título
        <span v-if="filledFields.includes('title')" class="ml-1 text-xs font-normal text-primary">IA · revisar</span>
      </Label>
      <Input id="title" v-model="form.title" :placeholder="suggestedTitle ?? 'Qué se hizo'" maxlength="150" :required="!suggestedTitle" />
      <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
    </div>
    </template>

    <div class="grid grid-cols-2 gap-4">
      <div class="space-y-2">
        <Label for="service_date">
          Fecha
          <span v-if="filledFields.includes('service_date')" class="ml-1 text-xs font-normal text-primary">IA · revisar</span>
        </Label>
        <Input id="service_date" v-model="form.service_date" type="date" :max="today()" required />
        <p v-if="form.errors.service_date" class="text-sm text-destructive">{{ form.errors.service_date }}</p>
      </div>
      <div class="space-y-2">
        <Label for="km_at_service">
          Kilómetros ese día
          <span v-if="filledFields.includes('km_at_service')" class="ml-1 text-xs font-normal text-primary">IA · revisar</span>
        </Label>
        <Input id="km_at_service" v-model="form.km_at_service" type="number" inputmode="numeric" min="0" required />
        <p v-if="form.errors.km_at_service" class="text-sm text-destructive">{{ form.errors.km_at_service }}</p>
      </div>
    </div>

    <div class="space-y-2">
      <Label for="invoice">Factura</Label>
      <FileSourcePicker id="invoice" accept=".pdf,.jpg,.jpeg,.png,.webp" @select="onInvoiceChange" />
      <p v-if="form.invoice" class="break-all text-sm text-muted-foreground">{{ form.invoice.name }}</p>
      <p class="text-xs text-muted-foreground">
        PDF o foto, hasta 10 MB. Es lo que más valor da al historial cuando vendas el coche.
      </p>
      <div v-if="form.invoice?.type.startsWith('image/')" class="flex flex-wrap items-center gap-3 text-sm">
        <RedactImage :file="form.invoice" @done="onRedacted" />
        <span v-if="redacted">Hecho: se guardará con los datos tapados.</span>
      </div>
      <div v-if="canReadInvoice && form.invoice?.type.startsWith('image/')" class="space-y-2 rounded-lg border border-border bg-muted/40 p-3">
        <Button type="button" variant="outline" :disabled="readingInvoice || savingConsent" @click="requestInvoiceRead">
          {{ readingInvoice || savingConsent ? 'Leyendo la factura…' : 'Leer la factura' }}
        </Button>
        <p class="text-xs text-muted-foreground">
          La foto se envía a un servicio de IA externo (DeepSeek, en China) para leerla. La primera vez te pediremos permiso. Tapa antes tu nombre, dirección y matrícula si no quieres enviarlos.
        </p>
        <p v-if="invoiceReadError" class="text-sm text-destructive" role="alert">{{ invoiceReadError }}</p>
        <p v-if="filledFields.length" class="text-sm" role="status">
          La IA ha rellenado: {{ filledLabels.join(', ') }}. Revísalos antes de guardar.
        </p>
        <p v-else-if="invoiceReadDone && !invoiceReadError" class="text-sm text-muted-foreground" role="status">
          La factura se ha leído, pero no he rellenado nada: los campos ya tenían valor o no se han encontrado datos claros.
        </p>
      </div>
      <p v-if="form.errors.invoice" class="text-sm text-destructive">{{ form.errors.invoice }}</p>
      <template v-if="entry?.has_invoice && !form.invoice">
        <label class="flex items-center gap-2 text-sm">
          <input v-model="form.remove_invoice" type="checkbox" />
          Quitar la factura guardada
        </label>
      </template>
    </div>

    <div class="space-y-2">
      <Label for="cost">
        Coste (€)
        <span v-if="filledFields.includes('cost')" class="ml-1 text-xs font-normal text-primary">IA · revisar</span>
      </Label>
      <Input id="cost" v-model="form.cost" type="number" inputmode="decimal" step="0.01" min="0" />
      <p v-if="form.errors.cost" class="text-sm text-destructive">{{ form.errors.cost }}</p>
    </div>

    <div v-if="props.issues?.length" class="space-y-2">
      <Label for="issue">¿Arregla alguna avería?</Label>
      <select id="issue" v-model="form.issue_id" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
        <option :value="null">No, ninguna</option>
        <option v-for="issue in props.issues" :key="issue.id" :value="issue.id">
          {{ issue.title }} · {{ formatDate(issue.reported_date) }}
        </option>
      </select>
      <p class="text-xs text-muted-foreground">Al guardar, esa avería se marcará como cerrada.</p>
      <p v-if="form.errors.issue_id" class="text-sm text-destructive">{{ form.errors.issue_id }}</p>
    </div>

    <Button type="button" variant="outline" class="w-full" :aria-expanded="more" @click="more = !more">
      {{ more ? 'Menos detalles' : 'Fotos, taller, notas y más' }}
    </Button>

    <div v-show="more" class="space-y-5">
    <template v-if="suggestedTitle">
    <div class="space-y-2">
      <Label for="title">
        Título
        <span v-if="filledFields.includes('title')" class="ml-1 text-xs font-normal text-primary">IA · revisar</span>
      </Label>
      <Input id="title" v-model="form.title" :placeholder="suggestedTitle ?? 'Qué se hizo'" maxlength="150" :required="!suggestedTitle" />
      <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
    </div>
    </template>

    <div class="space-y-2">
      <Label for="photos">Fotos del trabajo</Label>
      <PhotoPicker id="photos" v-model="form.photos" :max="maxPhotos" :error="photoError" />
      <p class="text-xs text-muted-foreground">Hasta {{ maxPhotos }}. Se ven en el enlace para compradores: que no salgan personas ni otras matrículas.</p>
      <ul v-if="entry?.photos.length" class="flex flex-wrap gap-3">
        <li v-for="id in entry.photos" :key="id">
          <label class="block space-y-1 text-sm">
            <img
              :src="route('maintenance.photo', id)"
              alt="Foto guardada"
              class="h-20 w-20 rounded-md object-cover"
              :class="{ 'opacity-30': form.remove_photos.includes(id) }"
            />
            <span class="flex items-center gap-1"><input v-model="form.remove_photos" type="checkbox" :value="id" /> Quitar</span>
          </label>
        </li>
      </ul>
    </div>

    <div class="space-y-2">
      <Label for="workshop-search">
        Taller (opcional)
        <span v-if="filledFields.includes('workshop_name')" class="ml-1 text-xs font-normal text-primary">IA · revisar</span>
      </Label>
      <div v-if="selectedWorkshop" class="flex items-center justify-between gap-3 rounded-md border border-input bg-card px-3 py-2 text-sm">
        <span>
          <span class="block font-medium">{{ selectedWorkshop.name }}</span>
          <span v-if="selectedWorkshop.city || selectedWorkshop.province" class="text-muted-foreground">{{ selectedWorkshop.city || selectedWorkshop.province }}</span>
        </span>
        <Button type="button" variant="ghost" size="sm" @click="clearWorkshop">Quitar</Button>
      </div>
      <template v-else>
        <Input
          id="workshop-search"
          v-model="workshopQuery"
          type="search"
          autocomplete="off"
          maxlength="100"
          placeholder="Escribe el nombre, la ciudad o la provincia"
        />
        <p class="text-xs text-muted-foreground" aria-live="polite">
          {{ workshopSearching ? 'Buscando…' : 'Solo salen talleres publicados. Si no aparece, déjalo vacío.' }}
        </p>
        <p v-if="workshopError" class="text-sm text-destructive">{{ workshopError }}</p>
        <ul v-if="workshopResults.length" class="max-h-56 divide-y divide-border overflow-y-auto rounded-md border border-input">
          <li v-for="workshop in workshopResults" :key="workshop.id">
            <button type="button" class="flex w-full flex-col px-3 py-2 text-left text-sm hover:bg-muted" @click="chooseWorkshop(workshop)">
              <span class="font-medium">{{ workshop.name }}</span>
              <span v-if="workshop.city || workshop.province" class="text-muted-foreground">{{ workshop.city || workshop.province }}</span>
            </button>
          </li>
        </ul>
        <p v-else-if="workshopSearched && !workshopSearching && !workshopError" class="text-sm text-muted-foreground">
          No hay talleres publicados con ese nombre, ciudad o provincia.
        </p>
      </template>
      <p class="text-xs text-muted-foreground">
        Le pediremos que lo confirme. Verá la matrícula, el trabajo, la fecha y los km; ni el coste ni tus notas.
      </p>
      <p v-if="form.errors.workshop_id" class="text-sm text-destructive">{{ form.errors.workshop_id }}</p>
    </div>

    <div class="space-y-2">
      <Label for="description">Detalles</Label>
      <Textarea id="description" v-model="form.description" rows="3" placeholder="Aceite 5W-30, filtro Mann…" />
      <p class="text-xs text-muted-foreground">Se ve en el enlace para compradores.</p>
      <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
    </div>

    <fieldset v-if="!entry" class="space-y-2">
      <legend class="text-sm font-medium">Avísame para la próxima vez</legend>
      <p class="text-xs text-muted-foreground">
        {{ form.type === 'aceite' ? 'Si lo dejas vacío, a los 10.000 km o un año.' : 'Opcional. Por fecha, por km o por lo que llegue antes.' }}
      </p>
      <div class="grid grid-cols-2 gap-4">
        <div class="space-y-2">
          <Label for="next_date">Antes del día</Label>
          <Input id="next_date" v-model="form.next_date" type="date" />
          <p v-if="form.errors.next_date" class="text-sm text-destructive">{{ form.errors.next_date }}</p>
        </div>
        <div class="space-y-2">
          <Label for="next_km">Al llegar a (km)</Label>
          <Input id="next_km" v-model="form.next_km" type="number" inputmode="numeric" min="1" />
          <p v-if="form.errors.next_km" class="text-sm text-destructive">{{ form.errors.next_km }}</p>
        </div>
      </div>
    </fieldset>

    <div class="space-y-2">
      <Label for="notes">Notas solo para ti</Label>
      <Textarea id="notes" v-model="form.notes" rows="2" />
      <p v-if="form.errors.notes" class="text-sm text-destructive">{{ form.errors.notes }}</p>
    </div>
    </div>

    <div class="sticky bottom-[4.5rem] z-30 -mx-5 flex items-center gap-3 border-t border-border bg-card px-4 py-3 pr-20 shadow-lg md:static md:mx-0 md:justify-end md:border-0 md:bg-transparent md:p-0 md:pr-0 md:shadow-none">
      <Button as-child variant="ghost" class="min-h-11">
        <Link :href="cancelUrl">Cancelar</Link>
      </Button>
      <Button type="submit" class="min-h-14 flex-1 text-lg font-bold md:min-h-11 md:flex-none md:text-sm md:font-medium" :disabled="form.processing">
        {{ form.processing ? 'Guardando…' : 'Guardar' }}
      </Button>
    </div>
  </form>
</template>
