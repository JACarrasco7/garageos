<script setup lang="ts">
import { computed, reactive } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { Check } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { fuelTypes } from '@/lib/vehicle'
import { formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

interface Step {
  id: string
  label: string
  help: string
  done_at: string | null
  expected: string[]
  documents: { id: number; type: string; url: string }[]
}

const props = defineProps<{
  import: {
    id: number
    brand: string
    model: string
    year: number | null
    link: string | null
    vin: string | null
    plate_original: string | null
    plate_new: string | null
    vehicle_id: number | null
    purchase_date: string | null
    arrival_date: string | null
    deadline: string | null
    finished: boolean
    temporary_plate: { plate_number: string; expires_at: string } | null
  }
  steps: Step[]
  documentLabels: Record<string, string>
}>()

const car = computed(() => props.import)
const keep = { preserveScroll: true, preserveState: true }
const nextStep = computed(() => props.steps.find((step) => !step.done_at)?.id)
const doneCount = computed(() => props.steps.filter((step) => step.done_at).length)
const pageErrors = computed(() => usePage().props.errors as Record<string, string>)

const details = useForm({
  brand: props.import.brand,
  model: props.import.model,
  year: props.import.year ?? '',
  link: props.import.link ?? '',
  vin: props.import.vin ?? '',
  plate_original: props.import.plate_original ?? '',
  purchase_date: props.import.purchase_date ?? '',
  arrival_date: props.import.arrival_date ?? '',
})
const saveDetails = () => details.put(route('imports.update', props.import.id), keep)

const plate = useForm({
  plate_number: props.import.temporary_plate?.plate_number ?? '',
  expires_at: props.import.temporary_plate?.expires_at ?? '',
})
const savePlate = () => plate.post(route('imports.temporary-plate', props.import.id), keep)

const finish = useForm({
  plate: '',
  vin: props.import.vin ?? '',
  year: props.import.year ?? ('' as string | number),
  registration_date: '',
  fuel_type: 'gasolina',
  current_km: '',
  purchase_price: '',
})
const submitFinish = () => finish.post(route('imports.finish', props.import.id), { preserveScroll: true })

const types = reactive<Record<string, string>>(
  Object.fromEntries(props.steps.map((step) => [step.id, step.expected[0] ?? 'otro'])),
)
const toggle = (step: Step) => router.post(route('imports.steps.toggle', [props.import.id, step.id]), {}, keep)
const upload = (step: Step, event: Event) => {
  const input = event.target as HTMLInputElement
  if (!input.files?.[0]) return
  router.post(
    route('import.documents.store', props.import.id),
    { step: step.id, type: types[step.id], file: input.files[0] },
    { ...keep, onFinish: () => (input.value = '') },
  )
}
const { confirm } = useConfirm()

const removeDocument = async (id: number) => {
  const confirmed = await confirm({
    title: 'Borrar papel',
    message: '¿Borrar este papel?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('import.documents.destroy', id), keep)
}
const removeImport = async () => {
  const confirmed = await confirm({
    title: 'Borrar importación',
    message: '¿Borrar esta importación con sus papeles? No se puede deshacer.',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('imports.destroy', props.import.id))
}
</script>

<template>
  <Head :title="`Importar ${car.brand} ${car.model}`" />

  <WebLayout>
    <template #header>{{ car.brand }} {{ car.model }}</template>

    <div class="mx-auto max-w-3xl space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <Link :href="route('imports.index')" class="text-primary underline">Volver a importaciones</Link>
        <a v-if="car.link" :href="car.link" target="_blank" rel="noopener noreferrer" class="text-primary underline">Ver el anuncio</a>
      </div>

      <p v-if="car.finished" class="rounded-lg bg-muted p-4 text-sm">
        Importación terminada.
        <Link v-if="car.vehicle_id" :href="route('vehicles.show', car.vehicle_id)" class="text-primary underline">Ver el coche en tu garaje</Link>
      </p>
      <p v-else-if="car.deadline" class="rounded-lg bg-muted p-4 text-sm">
        Si vives en España, pide la matrícula antes del <strong>{{ formatDate(car.deadline) }}</strong>: son 30 días desde que empiezas a usar aquí el coche.
      </p>

      <PageCard :title="`Pasos: ${doneCount} de ${steps.length} hechos`">
        <p v-if="pageErrors.file || pageErrors.type" class="mb-3 text-sm text-destructive">{{ pageErrors.file ?? pageErrors.type }}</p>
        <ol class="divide-y divide-border">
          <li v-for="step in steps" :key="step.id" class="space-y-3 py-5 first:pt-0">
            <div class="flex items-start justify-between gap-3">
              <div>
                <h3 class="flex items-center gap-2 font-medium"><Check v-if="step.done_at" class="h-4 w-4 text-primary" /> {{ step.label }}</h3>
                <p v-if="step.done_at" class="text-sm text-muted-foreground">Hecho el {{ formatDate(step.done_at) }}</p>
              </div>
              <Button
                v-if="!car.finished"
                size="sm"
                class="shrink-0"
                :variant="step.id === nextStep ? 'default' : 'outline'"
                :aria-pressed="!!step.done_at"
                @click="toggle(step)"
              >
                {{ step.done_at ? 'Desmarcar' : 'Marcar como hecho' }}
              </Button>
            </div>

            <p v-if="!step.done_at" class="text-sm text-muted-foreground">{{ step.help }}</p>

            <ul v-if="step.documents.length" class="space-y-1 text-sm">
              <li v-for="document in step.documents" :key="document.id" class="flex items-center justify-between gap-3">
                <a :href="document.url" target="_blank" rel="noopener noreferrer" class="text-primary underline">{{ documentLabels[document.type] }}</a>
                <Button variant="ghost" size="sm" :aria-label="`Borrar ${documentLabels[document.type]}`" @click="removeDocument(document.id)">Borrar</Button>
              </li>
            </ul>

            <div v-if="!car.finished" class="flex flex-wrap items-center gap-2">
              <select
                v-model="types[step.id]"
                :aria-label="`Tipo de papel para ${step.label}`"
                class="h-9 min-w-0 max-w-full rounded-md border border-input bg-background px-2 text-sm"
              >
                <option v-for="type in [...step.expected, 'otro']" :key="type" :value="type">{{ documentLabels[type] }}</option>
              </select>
              <Button as-child size="sm" variant="outline">
                <label class="cursor-pointer">
                  Subir papel
                  <input type="file" class="sr-only" accept="application/pdf,image/jpeg,image/png,image/webp" @change="upload(step, $event)" />
                </label>
              </Button>
            </div>
          </li>
        </ol>
      </PageCard>

      <template v-if="!car.finished">
        <PageCard title="Datos y fechas">
          <form class="space-y-4" @submit.prevent="saveDetails">
            <div class="grid gap-4 sm:grid-cols-2">
              <div class="space-y-1">
                <Label for="brand">Marca</Label>
                <Input id="brand" v-model="details.brand" required maxlength="50" />
              </div>
              <div class="space-y-1">
                <Label for="model">Modelo</Label>
                <Input id="model" v-model="details.model" required maxlength="80" />
              </div>
              <div class="space-y-1">
                <Label for="purchase-date">Fecha de compra</Label>
                <Input id="purchase-date" v-model="details.purchase_date" type="date" />
              </div>
              <div class="space-y-1">
                <Label for="arrival-date">Llegada a España</Label>
                <Input id="arrival-date" v-model="details.arrival_date" type="date" />
                <p v-if="details.errors.arrival_date" class="text-sm text-destructive">{{ details.errors.arrival_date }}</p>
              </div>
              <div class="space-y-1">
                <Label for="vin">Bastidor</Label>
                <Input id="vin" v-model="details.vin" maxlength="17" class="uppercase" />
                <p v-if="details.errors.vin" class="text-sm text-destructive">{{ details.errors.vin }}</p>
              </div>
              <div class="space-y-1">
                <Label for="plate-original">Matrícula de origen</Label>
                <Input id="plate-original" v-model="details.plate_original" maxlength="20" />
              </div>
              <div class="space-y-1">
                <Label for="year">Año</Label>
                <Input id="year" v-model="details.year" type="number" inputmode="numeric" />
                <p v-if="details.errors.year" class="text-sm text-destructive">{{ details.errors.year }}</p>
              </div>
              <div class="space-y-1">
                <Label for="link">Enlace del anuncio</Label>
                <Input id="link" v-model="details.link" type="url" maxlength="255" />
                <p v-if="details.errors.link" class="text-sm text-destructive">{{ details.errors.link }}</p>
              </div>
            </div>
            <Button type="submit" :disabled="details.processing">Guardar</Button>
          </form>
        </PageCard>

        <PageCard title="Matrícula temporal">
          <form class="space-y-4" @submit.prevent="savePlate">
            <p class="text-sm text-muted-foreground">Te escribimos una semana antes de que caduque y el día anterior.</p>
            <div class="grid gap-4 sm:grid-cols-2">
              <div class="space-y-1">
                <Label for="temporary-plate">Matrícula</Label>
                <Input id="temporary-plate" v-model="plate.plate_number" required maxlength="20" />
                <p v-if="plate.errors.plate_number" class="text-sm text-destructive">{{ plate.errors.plate_number }}</p>
              </div>
              <div class="space-y-1">
                <Label for="temporary-expiry">Caduca el</Label>
                <Input id="temporary-expiry" v-model="plate.expires_at" type="date" required />
                <p v-if="plate.errors.expires_at" class="text-sm text-destructive">{{ plate.errors.expires_at }}</p>
              </div>
            </div>
            <Button type="submit" variant="outline" :disabled="plate.processing">Guardar</Button>
          </form>
        </PageCard>

        <PageCard title="Pasarlo a tu garaje">
          <form class="space-y-4" @submit.prevent="submitFinish">
            <p class="text-sm text-muted-foreground">Cuando tengas la matrícula española. Los papeles que has subido se van con el coche.</p>
            <div class="grid gap-4 sm:grid-cols-2">
              <div class="space-y-1">
                <Label for="new-plate">Matrícula española</Label>
                <Input id="new-plate" v-model="finish.plate" required maxlength="10" class="uppercase" />
                <p v-if="finish.errors.plate" class="text-sm text-destructive">{{ finish.errors.plate }}</p>
              </div>
              <div class="space-y-1">
                <Label for="new-vin">Bastidor</Label>
                <Input id="new-vin" v-model="finish.vin" maxlength="17" class="uppercase" />
                <p v-if="finish.errors.vin" class="text-sm text-destructive">{{ finish.errors.vin }}</p>
              </div>
              <div class="space-y-1">
                <Label for="new-year">Año del coche</Label>
                <Input id="new-year" v-model="finish.year" type="number" inputmode="numeric" required />
                <p v-if="finish.errors.year" class="text-sm text-destructive">{{ finish.errors.year }}</p>
              </div>
              <div class="space-y-1">
                <Label for="first-registration">Primera matriculación</Label>
                <Input id="first-registration" v-model="finish.registration_date" type="date" />
                <p v-if="finish.errors.registration_date" class="text-sm text-destructive">{{ finish.errors.registration_date }}</p>
              </div>
              <div class="space-y-1">
                <Label for="fuel">Combustible</Label>
                <select id="fuel" v-model="finish.fuel_type" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                  <option v-for="(label, value) in fuelTypes" :key="value" :value="value">{{ label }}</option>
                </select>
                <p v-if="finish.errors.fuel_type" class="text-sm text-destructive">{{ finish.errors.fuel_type }}</p>
              </div>
              <div class="space-y-1">
                <Label for="km">Kilómetros</Label>
                <Input id="km" v-model="finish.current_km" type="number" inputmode="numeric" min="0" required />
                <p v-if="finish.errors.current_km" class="text-sm text-destructive">{{ finish.errors.current_km }}</p>
              </div>
              <div class="space-y-1">
                <Label for="price">Precio de compra (opcional)</Label>
                <Input id="price" v-model="finish.purchase_price" type="number" inputmode="decimal" min="0" step="0.01" />
                <p v-if="finish.errors.purchase_price" class="text-sm text-destructive">{{ finish.errors.purchase_price }}</p>
              </div>
            </div>
            <Button type="submit" :disabled="finish.processing">Pasar a mi garaje</Button>
          </form>
        </PageCard>
      </template>

      <Button variant="ghost" class="text-destructive" @click="removeImport">Borrar esta importación</Button>
    </div>
  </WebLayout>
</template>
