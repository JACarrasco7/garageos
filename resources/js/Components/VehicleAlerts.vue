<script setup lang="ts">
import { reactive, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

interface Rule {
  id: number
  type: string
  label: string | null
  trigger_date: string | null
  trigger_km: number | null
  advance_days: number
  advance_km: number
  is_active: boolean
  stage: 'proxima' | 'vencida' | null
  message: string | null
}

const props = defineProps<{
  panel: { vehicle_id: number; rules: Rule[]; suggested_itv: string | null; suggested_itv_after_done?: string | null }
}>()

const labels: Record<string, string> = {
  itv: 'ITV',
  seguro: 'Seguro',
  aceite: 'Cambio de aceite',
  impuesto: 'Impuesto de circulación',
  revision: 'Revisión anual',
  neumaticos: 'Neumáticos',
  bateria: 'Batería',
  custom: 'Otro',
}
const extraTypes = ['impuesto', 'revision', 'neumaticos', 'bateria', 'custom']
const isExtra = (rule: Rule) => extraTypes.includes(rule.type)
const keep = { preserveScroll: true, preserveState: true }

const adding = ref(false)
const newRule = useForm({ type: 'impuesto', label: '', trigger_date: '', trigger_km: '' as string | number })
const add = () =>
  newRule.post(route('alert-rules.store', props.panel.vehicle_id), {
    ...keep,
    onSuccess: () => {
      newRule.reset()
      adding.value = false
    },
  })
const completingItv = ref<number | null>(null)
const itvNextDate = ref('')

const startComplete = (rule: Rule) => {
  if (rule.type !== 'itv') {
    router.post(route('alert-rules.complete', rule.id), {}, keep)
    return
  }

  errors.value = {}
  completingItv.value = rule.id
  itvNextDate.value = props.panel.suggested_itv_after_done ?? ''
}

const completeItv = (rule: Rule) => {
  router.post(
    route('alert-rules.complete', rule.id),
    { next_date: itvNextDate.value || null },
    {
      ...keep,
      onError: (e) => (errors.value = e),
      onSuccess: () => {
        completingItv.value = null
        itvNextDate.value = ''
        errors.value = {}
      },
    },
  )
}

const { confirm } = useConfirm()

const remove = async (rule: Rule) => {
  const confirmed = await confirm({
    title: 'Borrar aviso',
    message: '¿Borrar este aviso?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('alert-rules.destroy', rule.id), keep)
}

const editing = ref<number | null>(null)
const saving = ref(false)
const errors = ref<Record<string, string>>({})
const draft = reactive({
  trigger_date: '',
  trigger_km: '' as string | number,
  advance_days: 30 as string | number,
  advance_km: 1000 as string | number,
  is_active: true,
})

const summary = (rule: Rule) => {
  if (!rule.trigger_date && !rule.trigger_km) return 'Sin configurar'
  if (!rule.is_active) return 'Desactivado'
  if (rule.message) return rule.message
  return [
    rule.trigger_date && formatDate(rule.trigger_date),
    rule.trigger_km && `${rule.trigger_km.toLocaleString('es-ES')} km`,
  ].filter(Boolean).join(' o ')
}

const edit = (rule: Rule) => {
  editing.value = rule.id
  errors.value = {}
  Object.assign(draft, {
    trigger_date: rule.trigger_date ?? '',
    trigger_km: rule.trigger_km ?? '',
    advance_days: rule.advance_days,
    advance_km: rule.advance_km,
    is_active: rule.is_active,
  })
}

const save = (rule: Rule) => {
  router.put(route('alert-rules.update', rule.id), { ...draft }, {
    preserveScroll: true,
    preserveState: true,
    onStart: () => (saving.value = true),
    onFinish: () => (saving.value = false),
    onError: (e) => (errors.value = e),
    onSuccess: () => (editing.value = null),
  })
}
</script>

<template>
  <ul class="divide-y divide-border">
    <li v-for="rule in props.panel.rules" :key="rule.id" class="py-4 first:pt-0 last:pb-0">
      <div class="flex items-start justify-between gap-3">
        <div>
          <p class="font-medium text-foreground">{{ rule.label || labels[rule.type] || rule.type }}</p>
          <p
            class="text-sm"
            :class="rule.is_active && rule.stage === 'vencida' ? 'font-medium text-destructive' : 'text-muted-foreground'"
          >
            {{ summary(rule) }}
          </p>
        </div>
        <div v-if="editing !== rule.id" class="flex shrink-0 flex-wrap justify-end gap-2">
          <!-- El aceite se renueva solo al apuntar el cambio. -->
          <Button v-if="rule.stage && rule.type !== 'aceite'" type="button" size="sm" @click="startComplete(rule)">Hecho</Button>
          <Button type="button" size="sm" variant="outline" @click="edit(rule)">
            {{ rule.trigger_date || rule.trigger_km ? 'Cambiar' : 'Configurar' }}
          </Button>
        </div>
      </div>

      <form
        v-if="completingItv === rule.id"
        class="mt-3 flex flex-wrap items-end gap-3 rounded-lg border border-border p-3"
        @submit.prevent="completeItv(rule)"
      >
        <div class="min-w-40 flex-1 space-y-1">
          <Label :for="`done-next-${rule.id}`">¿Cuándo es la próxima ITV?</Label>
          <Input :id="`done-next-${rule.id}`" v-model="itvNextDate" type="date" required />
          <p v-if="errors.next_date" class="text-sm text-destructive">{{ errors.next_date }}</p>
        </div>
        <Button type="submit" size="sm">Guardar fecha</Button>
        <Button type="button" size="sm" variant="ghost" @click="completingItv = null">Cancelar</Button>
      </form>

      <form v-if="editing === rule.id" class="mt-3 space-y-3" @submit.prevent="save(rule)">
        <div class="grid gap-3 sm:grid-cols-2">
          <div class="space-y-1">
            <Label :for="`date-${rule.id}`">{{ rule.type === 'aceite' ? 'Próximo cambio' : 'Vence el' }}</Label>
            <Input :id="`date-${rule.id}`" v-model="draft.trigger_date" type="date" />
            <p v-if="errors.trigger_date" class="text-sm text-destructive">{{ errors.trigger_date }}</p>
          </div>
          <div class="space-y-1">
            <Label :for="`days-${rule.id}`">Avisar con estos días de antelación</Label>
            <Input :id="`days-${rule.id}`" v-model="draft.advance_days" type="number" min="0" max="90" />
            <p v-if="errors.advance_days" class="text-sm text-destructive">{{ errors.advance_days }}</p>
          </div>
          <template v-if="rule.type === 'aceite' || isExtra(rule)">
            <div class="space-y-1">
              <Label :for="`km-${rule.id}`">O al llegar a estos km</Label>
              <Input :id="`km-${rule.id}`" v-model="draft.trigger_km" type="number" min="1" />
              <p v-if="errors.trigger_km" class="text-sm text-destructive">{{ errors.trigger_km }}</p>
            </div>
            <div class="space-y-1">
              <Label :for="`adv-${rule.id}`">Avisar estos km antes</Label>
              <Input :id="`adv-${rule.id}`" v-model="draft.advance_km" type="number" min="0" max="10000" />
              <p v-if="errors.advance_km" class="text-sm text-destructive">{{ errors.advance_km }}</p>
            </div>
          </template>
        </div>

        <p v-if="rule.type === 'itv' && props.panel.suggested_itv" class="text-sm text-muted-foreground">
          Fecha estimada para un turismo: {{ formatDate(props.panel.suggested_itv) }}. Confírmala con tu ficha técnica.
          <button type="button" class="text-primary underline" @click="draft.trigger_date = props.panel.suggested_itv!">
            Usar esta fecha
          </button>
        </p>

        <label class="flex items-center gap-2 text-sm">
          <input v-model="draft.is_active" type="checkbox" />
          Aviso activado
        </label>

        <div class="flex gap-2">
          <Button type="submit" size="sm" :disabled="saving">{{ saving ? 'Guardando…' : 'Guardar' }}</Button>
          <Button type="button" size="sm" variant="ghost" @click="editing = null">Cancelar</Button>
          <Button v-if="isExtra(rule)" type="button" size="sm" variant="ghost" class="ml-auto" @click="remove(rule)">Borrar</Button>
        </div>
      </form>
    </li>
  </ul>

  <Button v-if="!adding" type="button" size="sm" variant="outline" class="mt-4" @click="adding = true">Añadir otro aviso</Button>
  <form v-else class="mt-4 space-y-3 border-t border-border pt-4" @submit.prevent="add">
    <div class="grid gap-3 sm:grid-cols-2">
      <div class="space-y-1">
        <Label for="new-type">De qué</Label>
        <select id="new-type" v-model="newRule.type" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
          <option v-for="type in extraTypes" :key="type" :value="type">{{ labels[type] }}</option>
        </select>
      </div>
      <div v-if="newRule.type === 'custom'" class="space-y-1">
        <Label for="new-label">Nombre</Label>
        <Input id="new-label" v-model="newRule.label" maxlength="80" placeholder="Correa de distribución" />
        <p v-if="newRule.errors.label" class="text-sm text-destructive">{{ newRule.errors.label }}</p>
      </div>
      <div class="space-y-1">
        <Label for="new-date">Fecha</Label>
        <Input id="new-date" v-model="newRule.trigger_date" type="date" />
        <p v-if="newRule.errors.trigger_date" class="text-sm text-destructive">{{ newRule.errors.trigger_date }}</p>
      </div>
      <div class="space-y-1">
        <Label for="new-km">O al llegar a estos km</Label>
        <Input id="new-km" v-model="newRule.trigger_km" type="number" inputmode="numeric" min="1" />
        <p v-if="newRule.errors.trigger_km" class="text-sm text-destructive">{{ newRule.errors.trigger_km }}</p>
      </div>
    </div>
    <div class="flex gap-2">
      <Button type="submit" size="sm" :disabled="newRule.processing">Añadir</Button>
      <Button type="button" size="sm" variant="ghost" @click="adding = false">Cancelar</Button>
    </div>
  </form>
</template>
