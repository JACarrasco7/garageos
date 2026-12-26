<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatDate, formatKm } from '@/lib/format'

interface PlanItem {
  id: number
  type: string
  name: string | null
  label: string
  entry_type: string
  interval_km: number | null
  interval_months: number | null
  is_suggested: boolean
  has_data: boolean
  last_km: number | null
  last_date: string | null
  next_km: number | null
  next_date: string | null
  expected_date: string | null
  expected_label: string | null
}

interface Forecast {
  km_per_year: number | null
  base_km: number
  target_km: number | null
  arrival_date: string | null
  arrival_label: string | null
}

const props = defineProps<{
  vehicleId: number
  plan: {
    items: PlanItem[]
    forecast: Forecast
    task_types: Record<string, string>
  }
}>()

const keep = { preserveScroll: true, preserveState: true }

const monthsText = (months: number) => (months === 1 ? '1 mes' : `${months} meses`)
const intervalText = (item: PlanItem) => {
  const parts: string[] = []
  if (item.interval_km) parts.push(formatKm(item.interval_km))
  if (item.interval_months) parts.push(monthsText(item.interval_months))
  return `Cada ${parts.join(' o ')}`
}
const nextText = (item: PlanItem) =>
  [item.next_km ? formatKm(item.next_km) : null, item.next_date ? formatDate(item.next_date) : null]
    .filter(Boolean)
    .join(' o ')

const lastTimeUrl = (item: PlanItem) =>
  route('maintenance.create', {
    vehicle: props.vehicleId,
    type: item.entry_type,
    ...(item.type === 'otra' && item.name ? { title: item.name } : {}),
  })

const proposing = ref(false)
const propose = () => {
  proposing.value = true
  router.post(route('maintenance-plan.propose', props.vehicleId), {}, {
    ...keep,
    onFinish: () => (proposing.value = false),
  })
}

const confirm = (item: PlanItem) =>
  router.post(route('maintenance-plan.confirm', { vehicle: props.vehicleId, interval: item.id }), {}, keep)

const remove = (item: PlanItem) => {
  if (window.confirm(`¿Quitar «${item.label}» del plan?`)) {
    router.delete(route('maintenance-plan.destroy', { vehicle: props.vehicleId, interval: item.id }), keep)
  }
}

const editing = ref<number | null>(null)
const saving = ref(false)
const errors = ref<Record<string, string>>({})
const draft = reactive({
  name: '',
  interval_km: '' as string | number,
  interval_months: '' as string | number,
})

const edit = (item: PlanItem) => {
  editing.value = item.id
  errors.value = {}
  Object.assign(draft, {
    name: item.name ?? '',
    interval_km: item.interval_km ?? '',
    interval_months: item.interval_months ?? '',
  })
}

const save = (item: PlanItem) => {
  saving.value = true
  router.put(route('maintenance-plan.update', { vehicle: props.vehicleId, interval: item.id }), { ...draft, type: item.type }, {
    ...keep,
    onFinish: () => (saving.value = false),
    onError: (e) => (errors.value = e),
    onSuccess: () => {
      editing.value = null
      errors.value = {}
    },
  })
}

const adding = ref(false)
const newItem = useForm({
  type: 'aceite',
  name: '',
  interval_km: '' as string | number,
  interval_months: '' as string | number,
})
const availableTypes = computed(() => {
  const used = new Set(props.plan.items.filter((item) => item.type !== 'otra').map((item) => item.type))
  return Object.keys(props.plan.task_types).filter((type) => type === 'otra' || !used.has(type))
})

const openAdd = () => {
  newItem.clearErrors()
  newItem.type = availableTypes.value[0] ?? 'otra'
  newItem.name = ''
  newItem.interval_km = ''
  newItem.interval_months = ''
  adding.value = true
}

const add = () =>
  newItem.post(route('maintenance-plan.store', props.vehicleId), {
    ...keep,
    onSuccess: () => {
      newItem.reset()
      adding.value = false
    },
  })
</script>

<template>
  <div class="space-y-5">
    <section class="rounded-lg border border-border bg-muted/30 p-4 text-sm" aria-labelledby="km-forecast">
      <h3 id="km-forecast" class="font-medium">Kilómetros previstos</h3>
      <template v-if="props.plan.forecast.km_per_year !== null">
        <p class="mt-1 text-muted-foreground">
          Haces unos <span class="font-medium text-foreground">{{ formatKm(props.plan.forecast.km_per_year!) }}</span> al año.
        </p>
        <p v-if="props.plan.forecast.arrival_label && props.plan.forecast.target_km" class="mt-1 text-muted-foreground">
          Llegarás a los {{ formatKm(props.plan.forecast.target_km) }} hacia
          <span class="font-medium text-foreground">{{ props.plan.forecast.arrival_label }}</span>.
        </p>
      </template>
      <p v-else class="mt-1 text-muted-foreground">
        Aún no se puede estimar: hacen falta al menos dos lecturas de kilómetros separadas 30 días. Apúntalas en la pestaña Km.
      </p>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <h3 class="font-medium">Tareas</h3>
      <Button type="button" size="sm" variant="outline" :disabled="proposing" @click="propose">
        {{ proposing ? 'Calculando…' : 'Proponer valores' }}
      </Button>
    </div>

    <p v-if="!props.plan.items.length" class="text-sm text-muted-foreground">
      Todavía no hay tareas. Copia las de tu libro con «Añadir tarea» o pulsa «Proponer valores» para empezar con unos típicos.
    </p>

    <ul v-else class="divide-y divide-border">
      <li v-for="item in props.plan.items" :key="item.id" class="py-4 first:pt-0 last:pb-0">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="flex flex-wrap items-center gap-2 font-medium">
              {{ item.label }}
              <Badge v-if="item.is_suggested" variant="outline">Orientativo</Badge>
            </p>
            <p class="text-sm text-muted-foreground">{{ intervalText(item) }}</p>
            <template v-if="item.has_data">
              <p class="mt-1 text-sm text-muted-foreground">
                Último: {{ formatDate(item.last_date!) }} · {{ formatKm(item.last_km!) }}
              </p>
              <p class="text-sm font-medium text-foreground">Próximo: {{ nextText(item) }}</p>
              <p v-if="item.expected_label && item.next_km" class="text-sm text-muted-foreground">
                Llegarás a los {{ formatKm(item.next_km) }} hacia {{ item.expected_label }}.
              </p>
            </template>
            <p v-else class="mt-1 text-sm text-muted-foreground">
              Sin datos.
              <Link :href="lastTimeUrl(item)" class="text-primary underline">Apunta la última vez que lo hiciste</Link>
              y calculamos la próxima.
            </p>
          </div>
          <div v-if="editing !== item.id" class="flex shrink-0 flex-wrap justify-end gap-2">
            <Button v-if="item.is_suggested" type="button" size="sm" @click="confirm(item)">Confirmar</Button>
            <Button type="button" size="sm" variant="outline" @click="edit(item)">Editar</Button>
            <Button type="button" size="sm" variant="ghost" @click="remove(item)">Quitar</Button>
          </div>
        </div>

        <form v-if="editing === item.id" class="mt-3 space-y-3" @submit.prevent="save(item)">
          <div class="grid gap-3 sm:grid-cols-3">
            <div v-if="item.type === 'otra'" class="space-y-1">
              <Label :for="`plan-name-${item.id}`">Nombre</Label>
              <Input :id="`plan-name-${item.id}`" v-model="draft.name" maxlength="80" />
              <p v-if="errors.name" class="text-sm text-destructive">{{ errors.name }}</p>
            </div>
            <div class="space-y-1">
              <Label :for="`plan-km-${item.id}`">Cada cuántos km</Label>
              <Input :id="`plan-km-${item.id}`" v-model="draft.interval_km" type="number" inputmode="numeric" min="100" />
              <p v-if="errors.interval_km" class="text-sm text-destructive">{{ errors.interval_km }}</p>
            </div>
            <div class="space-y-1">
              <Label :for="`plan-months-${item.id}`">Cada cuántos meses</Label>
              <Input :id="`plan-months-${item.id}`" v-model="draft.interval_months" type="number" inputmode="numeric" min="1" max="240" />
              <p v-if="errors.interval_months" class="text-sm text-destructive">{{ errors.interval_months }}</p>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button type="submit" size="sm" :disabled="saving">{{ saving ? 'Guardando…' : 'Guardar' }}</Button>
            <Button type="button" size="sm" variant="ghost" @click="editing = null">Cancelar</Button>
            <Button type="button" size="sm" variant="ghost" class="ml-auto" @click="remove(item)">Quitar</Button>
          </div>
        </form>
      </li>
    </ul>

    <Button v-if="!adding" type="button" size="sm" variant="outline" @click="openAdd">Añadir tarea</Button>
    <form v-else class="space-y-3 border-t border-border pt-4" @submit.prevent="add">
      <div class="grid gap-3 sm:grid-cols-2">
        <div class="space-y-1">
          <Label for="plan-new-type">Tarea</Label>
          <select id="plan-new-type" v-model="newItem.type" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
            <option v-for="type in availableTypes" :key="type" :value="type">{{ props.plan.task_types[type] }}</option>
          </select>
          <p v-if="newItem.errors.type" class="text-sm text-destructive">{{ newItem.errors.type }}</p>
        </div>
        <div v-if="newItem.type === 'otra'" class="space-y-1">
          <Label for="plan-new-name">Nombre</Label>
          <Input id="plan-new-name" v-model="newItem.name" maxlength="80" placeholder="Poner al día el aire acondicionado" />
          <p v-if="newItem.errors.name" class="text-sm text-destructive">{{ newItem.errors.name }}</p>
        </div>
        <div class="space-y-1">
          <Label for="plan-new-km">Cada cuántos km</Label>
          <Input id="plan-new-km" v-model="newItem.interval_km" type="number" inputmode="numeric" min="100" placeholder="Ej.: 15000" />
          <p v-if="newItem.errors.interval_km" class="text-sm text-destructive">{{ newItem.errors.interval_km }}</p>
        </div>
        <div class="space-y-1">
          <Label for="plan-new-months">Cada cuántos meses</Label>
          <Input id="plan-new-months" v-model="newItem.interval_months" type="number" inputmode="numeric" min="1" max="240" placeholder="Ej.: 12" />
          <p v-if="newItem.errors.interval_months" class="text-sm text-destructive">{{ newItem.errors.interval_months }}</p>
        </div>
      </div>
      <p class="text-xs text-muted-foreground">Puedes poner km, meses o los dos. Lo que no pongas no se avisa.</p>
      <div class="flex gap-2">
        <Button type="submit" size="sm" :disabled="newItem.processing">Añadir</Button>
        <Button type="button" size="sm" variant="ghost" @click="adding = false">Cancelar</Button>
      </div>
    </form>
  </div>
</template>
