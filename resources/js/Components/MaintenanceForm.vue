<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'
import RedactImage from '@/Components/RedactImage.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { maintenanceTitles, maintenanceTypes } from '@/lib/maintenance'
import { formatDate, today } from '@/lib/format'

type WorkshopOption = { id: number; name: string; city: string | null }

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
  } | null
}>()

const cancelUrl = computed(() => route('maintenance.vehicle.index', props.vehicle.id))

// Desde otras pantallas se puede llegar con el tipo elegido: ?type=modificacion
const params = new URLSearchParams(window.location.search)
const asked = params.get('type')
const askedTitle = params.get('title') ?? ''
const initialType = asked && asked in maintenanceTypes ? asked : 'aceite'

const form = useForm({
  type: props.entry?.type ?? props.initial?.type ?? initialType,
  title: props.entry?.title ?? props.initial?.title ?? askedTitle,
  description: props.entry?.description ?? props.initial?.description ?? '',
  km_at_service: props.entry?.km_at_service ?? props.initial?.km_at_service ?? props.vehicle.current_km,
  service_date: props.entry?.service_date ?? today(),
  cost: props.entry?.cost ?? '',
  notes: props.entry?.notes ?? '',
  workshop_id: props.entry?.workshop_id ?? null,
  issue_id: props.entry?.issue_id ?? props.initial?.issue_id ?? null,
  invoice: null as File | null,
  photos: [] as File[],
  remove_photos: [] as number[],
  next_date: '',
  next_km: '',
  remove_invoice: false,
})

const redacted = ref(false)
const onRedacted = (file: File) => {
  form.invoice = file
  redacted.value = true
}
const onInvoiceChange = (files: File[]) => {
  redacted.value = false
  form.invoice = files[0] ?? null
}

const onPhotosChange = (files: File[]) => {
  form.photos = files
}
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

onBeforeUnmount(() => clearTimeout(workshopTimer))

const chooseWorkshop = (workshop: WorkshopOption) => {
  selectedWorkshop.value = workshop
  form.workshop_id = workshop.id
  workshopQuery.value = ''
}

const clearWorkshop = () => {
  selectedWorkshop.value = null
  form.workshop_id = null
}

const submit = () => {
  form.title ||= suggestedTitle.value ?? ''
  // Un error en un campo plegado no puede quedarse escondido.
  const options = {
    onError: (errors: Record<string, string>) => {
      if (Object.keys(errors).some((field) => !essential.includes(field))) more.value = true
    },
  }
  if (props.entry) {
    // PHP solo lee ficheros en POST, así que el PUT va dentro.
    form
      .transform((data) => ({ ...data, remove_invoice: data.remove_invoice ? 1 : 0, _method: 'put' }))
      .post(route(`maintenance.update`, props.entry.id), options)
  } else {
    form
      .transform(({ remove_invoice, ...data }) => data)
      .post(route(`maintenance.store`, props.vehicle.id), options)
  }
}
</script>

<template>
  <form class="space-y-5" @submit.prevent="submit">
    <fieldset class="space-y-2">
      <legend class="mb-2 text-sm font-medium">Qué se ha hecho</legend>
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
      <Label for="title">Título</Label>
      <Input id="title" v-model="form.title" :placeholder="suggestedTitle ?? 'Qué se hizo'" maxlength="150" :required="!suggestedTitle" />
      <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
    </div>
    </template>

    <div class="grid grid-cols-2 gap-4">
      <div class="space-y-2">
        <Label for="service_date">Fecha</Label>
        <Input id="service_date" v-model="form.service_date" type="date" :max="today()" required />
        <p v-if="form.errors.service_date" class="text-sm text-destructive">{{ form.errors.service_date }}</p>
      </div>
      <div class="space-y-2">
        <Label for="km_at_service">Kilómetros ese día</Label>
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
      <p v-if="form.errors.invoice" class="text-sm text-destructive">{{ form.errors.invoice }}</p>
      <template v-if="entry?.has_invoice && !form.invoice">
        <label class="flex items-center gap-2 text-sm">
          <input v-model="form.remove_invoice" type="checkbox" />
          Quitar la factura guardada
        </label>
      </template>
    </div>

    <div class="space-y-2">
      <Label for="cost">Coste (€)</Label>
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
      <Label for="title">Título</Label>
      <Input id="title" v-model="form.title" :placeholder="suggestedTitle ?? 'Qué se hizo'" maxlength="150" :required="!suggestedTitle" />
      <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
    </div>
    </template>

    <div class="space-y-2">
      <Label for="photos">Fotos del trabajo</Label>
      <FileSourcePicker id="photos" multiple choose-label="Elegir fotos" @select="onPhotosChange" />
      <p v-if="form.photos.length" class="break-all text-sm text-muted-foreground">
        {{ form.photos.map((photo) => photo.name).join(', ') }}
      </p>
      <p class="text-xs text-muted-foreground">Hasta 6. Se ven en el enlace para compradores: que no salgan personas ni otras matrículas.</p>
      <p v-if="photoError" class="text-sm text-destructive">{{ photoError }}</p>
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
      <Label for="workshop-search">Taller (opcional)</Label>
      <div v-if="selectedWorkshop" class="flex items-center justify-between gap-3 rounded-md border border-input bg-card px-3 py-2 text-sm">
        <span>
          <span class="block font-medium">{{ selectedWorkshop.name }}</span>
          <span v-if="selectedWorkshop.city" class="text-muted-foreground">{{ selectedWorkshop.city }}</span>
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
          placeholder="Escribe el nombre o la ciudad"
        />
        <p class="text-xs text-muted-foreground" aria-live="polite">
          {{ workshopSearching ? 'Buscando…' : 'Solo salen talleres publicados. Si no aparece, déjalo vacío.' }}
        </p>
        <p v-if="workshopError" class="text-sm text-destructive">{{ workshopError }}</p>
        <ul v-if="workshopResults.length" class="max-h-56 divide-y divide-border overflow-y-auto rounded-md border border-input">
          <li v-for="workshop in workshopResults" :key="workshop.id">
            <button type="button" class="flex w-full flex-col px-3 py-2 text-left text-sm hover:bg-muted" @click="chooseWorkshop(workshop)">
              <span class="font-medium">{{ workshop.name }}</span>
              <span v-if="workshop.city" class="text-muted-foreground">{{ workshop.city }}</span>
            </button>
          </li>
        </ul>
        <p v-else-if="workshopSearched && !workshopSearching && !workshopError" class="text-sm text-muted-foreground">
          No hay talleres publicados con ese nombre o ciudad.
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

    <div class="flex flex-wrap justify-end gap-3">
      <Button as-child variant="ghost">
        <Link :href="cancelUrl">Cancelar</Link>
      </Button>
      <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Guardar' }}</Button>
    </div>
  </form>
</template>
