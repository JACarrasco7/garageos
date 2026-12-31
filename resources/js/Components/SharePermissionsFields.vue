<script setup lang="ts">
import { computed } from 'vue'
import { Button } from '@/Components/ui/button'
import { useConfirm } from '@/Composables/useConfirm'

export interface SharePermissions {
  history: boolean
  photos: boolean
  invoices: boolean
  documents: boolean
  expenses: boolean
  private: boolean
  issues: boolean
  alerts: boolean
  km: boolean
  add_maintenance?: boolean
  update_km?: boolean
  add_issues?: boolean
}

const props = defineProps<{
  modelValue: SharePermissions
  mode: 'member' | 'link'
}>()

const emit = defineEmits<{
  'update:modelValue': [value: SharePermissions]
}>()

const { confirm } = useConfirm()

const viewOptions: { key: keyof SharePermissions; label: string; hint?: string }[] = [
  { key: 'history', label: 'Historial de trabajos' },
  { key: 'photos', label: 'Fotos (coche y trabajos)' },
  { key: 'invoices', label: 'Facturas' },
  { key: 'documents', label: 'Documentos' },
  { key: 'expenses', label: 'Precios y gastos' },
  { key: 'private', label: 'Datos privados (matrícula y bastidor completos)' },
  { key: 'issues', label: 'Averías' },
  { key: 'alerts', label: 'Avisos' },
  { key: 'km', label: 'Kilómetros' },
]

const actionOptions: { key: keyof SharePermissions; label: string }[] = [
  { key: 'add_maintenance', label: 'Apuntar trabajos' },
  { key: 'update_km', label: 'Actualizar kilómetros' },
  { key: 'add_issues', label: 'Apuntar averías' },
]

const casa: SharePermissions = {
  history: true, photos: true, invoices: true, documents: true, expenses: true, private: true,
  issues: true, alerts: true, km: true, add_maintenance: true, update_km: true, add_issues: true,
}

const mirar: SharePermissions = {
  history: true, photos: false, invoices: false, documents: false, expenses: false, private: false,
  issues: true, alerts: true, km: true, add_maintenance: false, update_km: false, add_issues: false,
}

const comprador: SharePermissions = {
  history: true, photos: true, invoices: false, documents: false, expenses: false, private: false,
  issues: false, alerts: false, km: true,
}

const presets = computed(() => props.mode === 'member'
  ? [
      { id: 'casa', label: 'De casa', hint: 'Ve todo y puede apuntar', value: casa },
      { id: 'mirar', label: 'Solo mirar', hint: 'Ve historial, km, averías y avisos; no apunta nada', value: mirar },
    ]
  : [
      { id: 'comprador', label: 'Para un comprador', hint: 'Historial, fotos y km; sin averías, facturas, documentos, precios ni datos privados', value: comprador },
    ])

const toggle = async (key: keyof SharePermissions, event: Event) => {
  const input = event.target as HTMLInputElement
  const value = input.checked

  if (props.mode === 'link' && value && (key === 'invoices' || key === 'documents')) {
    const warning = key === 'invoices'
      ? 'Las facturas pueden llevar tu DNI, tu dirección y la matrícula. ¿Seguro que quieres que se puedan abrir desde este enlace?'
      : 'Los documentos pueden llevar tu DNI, tu dirección y la matrícula. ¿Seguro que quieres que se puedan abrir desde este enlace?'

    const confirmed = await confirm({
      title: 'Documentos con datos personales',
      message: warning,
      confirmLabel: 'Sí, mostrarlos',
      destructive: true,
    })
    if (!confirmed) {
      input.checked = !!props.modelValue[key]
      return
    }
  }

  emit('update:modelValue', { ...props.modelValue, [key]: value })
}
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap gap-2">
      <Button
        v-for="preset in presets"
        :key="preset.id"
        type="button"
        size="sm"
        variant="outline"
        :title="preset.hint"
        @click="emit('update:modelValue', { ...preset.value })"
      >
        {{ preset.label }}
      </Button>
    </div>

    <div class="space-y-2">
      <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Qué se puede ver</p>
      <div class="grid gap-2 sm:grid-cols-2">
        <label v-for="option in viewOptions" :key="option.key" class="flex items-start gap-2">
          <input
            type="checkbox"
            class="mt-1"
            :checked="!!props.modelValue[option.key]"
            @change="toggle(option.key, $event)"
          />
          <span>{{ option.label }}</span>
        </label>
      </div>
    </div>

    <div v-if="props.mode === 'member'" class="space-y-2">
      <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Qué puede hacer</p>
      <div class="grid gap-2 sm:grid-cols-2">
        <label v-for="option in actionOptions" :key="option.key" class="flex items-start gap-2">
          <input
            type="checkbox"
            class="mt-1"
            :checked="!!props.modelValue[option.key]"
            @change="toggle(option.key, $event)"
          />
          <span>{{ option.label }}</span>
        </label>
      </div>
      <p class="text-xs text-muted-foreground">Nunca podrá borrar el coche, transferirlo, compartirlo ni cambiar permisos.</p>
    </div>
  </div>
</template>
