<script setup lang="ts">
import { reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

interface Rule {
  id: number
  type: string
  trigger_date: string | null
  trigger_km: number | null
  advance_days: number
  advance_km: number
  is_active: boolean
  stage: 'proxima' | 'vencida' | null
  message: string | null
}

const props = defineProps<{
  panel: { rules: Rule[]; suggested_itv: string | null }
}>()

const labels: Record<string, string> = {
  itv: 'ITV',
  seguro: 'Seguro',
  aceite: 'Cambio de aceite',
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

const formatDate = (date: string) => new Date(`${date}T00:00:00`).toLocaleDateString('es-ES')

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
          <p class="font-medium text-foreground">{{ labels[rule.type] ?? rule.type }}</p>
          <p
            class="text-sm"
            :class="rule.is_active && rule.stage === 'vencida' ? 'font-medium text-destructive' : 'text-muted-foreground'"
          >
            {{ summary(rule) }}
          </p>
        </div>
        <Button v-if="editing !== rule.id" type="button" size="sm" variant="outline" @click="edit(rule)">
          {{ rule.trigger_date || rule.trigger_km ? 'Cambiar' : 'Configurar' }}
        </Button>
      </div>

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
          <template v-if="rule.type === 'aceite'">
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
        </div>
      </form>
    </li>
  </ul>
</template>
