<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import EmptyState from '@/Components/EmptyState.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select'
import { expenseCategories } from '@/lib/expenses'
import { euros, formatDate, formatKm, today } from '@/lib/format'
import { newIdempotencyKey } from '@/lib/idempotency'
import { useConfirm } from '@/Composables/useConfirm'

interface Expense {
  id: number
  category: string
  amount: string
  spent_at: string
  km: number | null
  litres: string | null
  notes: string | null
}

const props = defineProps<{
  vehicle: { id: number; plate: string; brand: string; model: string; current_km: number; fuel_type: string }
  categories: string[]
  expenses: { data: Expense[]; prev_page_url: string | null; next_page_url: string | null }
  summary: {
    year: number
    years: number[]
    year_total: number
    total: number
    by_category: { category: string; amount: number }[]
    by_month: number[]
    cost_per_km: number | null
    consumption: number | null
  }
}>()

const months = ['E', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D']
const editing = ref<number | null>(null)
const maxMonth = computed(() => Math.max(...props.summary.by_month, 1))

const blank = () => ({
  category: props.vehicle.fuel_type === 'electrico' ? 'otro' : 'combustible',
  amount: '',
  spent_at: today(),
  km: '' as string | number,
  litres: '',
  notes: '',
  _idempotency_key: newIdempotencyKey(),
})

const form = useForm(blank())

const reset = () => {
  editing.value = null
  form.clearErrors()
  Object.assign(form, blank())
}

const edit = (expense: Expense) => {
  editing.value = expense.id
  form.clearErrors()
  Object.assign(form, {
    category: expense.category,
    amount: expense.amount,
    spent_at: expense.spent_at,
    km: expense.km ?? '',
    litres: expense.litres ?? '',
    notes: expense.notes ?? '',
  })
  document.getElementById('expense-form')?.scrollIntoView({ behavior: 'smooth' })
}

const save = () => {
  const options = { preserveScroll: true, preserveState: true, onSuccess: reset }
  const isFuel = form.category === 'combustible'
  form.transform((data) => ({ ...data, litres: isFuel ? data.litres : null }))

  if (editing.value) form.put(route('expenses.update', editing.value), options)
  else form.post(route('expenses.store', props.vehicle.id), options)
}

const { confirm } = useConfirm()

const remove = async (expense: Expense) => {
  const confirmed = await confirm({
    title: 'Borrar gasto',
    message: `¿Borrar este gasto de ${euros(expense.amount)}?`,
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('expenses.destroy', expense.id), { preserveScroll: true, preserveState: true, onSuccess: reset })
}
</script>

<template>
  <Head :title="`Gastos de ${vehicle.brand} ${vehicle.model}`" />

  <WebLayout>
    <template #header>Gastos · {{ vehicle.brand }} {{ vehicle.model }}</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <Link :href="route('vehicles.show', vehicle.id)" class="block w-fit text-sm text-primary underline">Volver a la ficha</Link>
        <div class="flex flex-wrap gap-2">
          <Button
            v-for="year in summary.years"
            :key="year"
            as-child
            size="sm"
            :variant="year === summary.year ? 'default' : 'outline'"
          >
            <Link :href="route('expenses.index', { vehicle: vehicle.id, year })" preserve-scroll>{{ year }}</Link>
          </Button>
        </div>
      </div>

      <PageCard>
        <div class="space-y-6 pt-5">
          <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
              <dt class="text-sm text-muted-foreground">En {{ summary.year }}</dt>
              <dd class="text-xl font-semibold tabular-nums">{{ euros(summary.year_total) }}</dd>
            </div>
            <div>
              <dt class="text-sm text-muted-foreground">Desde el principio</dt>
              <dd class="text-xl font-semibold tabular-nums">{{ euros(summary.total) }}</dd>
            </div>
            <div>
              <dt class="text-sm text-muted-foreground">Por kilómetro</dt>
              <dd class="text-xl font-semibold tabular-nums">
                {{ summary.cost_per_km === null ? '—' : euros(summary.cost_per_km) }}
              </dd>
            </div>
            <div>
              <dt class="text-sm text-muted-foreground">Consumo medio</dt>
              <dd class="text-xl font-semibold tabular-nums">
                {{ summary.consumption === null ? '—' : `${summary.consumption.toLocaleString('es-ES')} l/100` }}
              </dd>
            </div>
          </dl>

          <div v-if="summary.year_total > 0" class="grid gap-6 sm:grid-cols-2">
            <div class="flex h-32 items-end gap-1" role="img" :aria-label="`Gasto por meses de ${summary.year}`">
              <div v-for="(amount, index) in summary.by_month" :key="index" class="flex h-full flex-1 flex-col justify-end text-center">
                <div
                  class="rounded-t bg-primary"
                  :style="{ height: `${(amount / maxMonth) * 100}%` }"
                  :title="euros(amount)"
                />
                <span class="text-xs text-muted-foreground">{{ months[index] }}</span>
              </div>
            </div>
            <ul class="space-y-2 text-sm">
              <li v-for="row in summary.by_category" :key="row.category" class="flex justify-between gap-3">
                <span>{{ expenseCategories[row.category] ?? row.category }}</span>
                <span class="tabular-nums">{{ euros(row.amount) }}</span>
              </li>
            </ul>
          </div>

          <p class="text-xs text-muted-foreground">
            Incluye el coste de los mantenimientos. Solo lo ves tú: nunca sale en el enlace para compradores.
          </p>
        </div>
      </PageCard>

      <PageCard id="expense-form" :title="editing ? 'Editar gasto' : 'Añadir gasto'">
        <form class="space-y-4" @submit.prevent="save">
          <div class="grid gap-4 sm:grid-cols-3">
            <div class="space-y-1">
              <Label for="category">Tipo</Label>
              <Select v-model="form.category">
                <SelectTrigger id="category" class="w-full"><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="category in categories" :key="category" :value="category">
                    {{ expenseCategories[category] ?? category }}
                  </SelectItem>
                </SelectContent>
              </Select>
              <p v-if="form.errors.category" class="text-sm text-destructive">{{ form.errors.category }}</p>
            </div>
            <div class="space-y-1">
              <Label for="amount">Importe (€)</Label>
              <Input id="amount" v-model="form.amount" type="number" inputmode="decimal" step="0.01" min="0.01" required />
              <p v-if="form.errors.amount" class="text-sm text-destructive">{{ form.errors.amount }}</p>
            </div>
            <div class="space-y-1">
              <Label for="spent_at">Fecha</Label>
              <Input id="spent_at" v-model="form.spent_at" type="date" :max="today()" required />
              <p v-if="form.errors.spent_at" class="text-sm text-destructive">{{ form.errors.spent_at }}</p>
            </div>
            <template v-if="form.category === 'combustible'">
              <div class="space-y-1">
                <Label for="litres">Litros</Label>
                <Input id="litres" v-model="form.litres" type="number" inputmode="decimal" step="0.01" min="0.01" />
                <p v-if="form.errors.litres" class="text-sm text-destructive">{{ form.errors.litres }}</p>
              </div>
              <div class="space-y-1">
                <Label for="expense-km">Kilómetros</Label>
                <Input id="expense-km" v-model="form.km" type="number" inputmode="numeric" min="1" />
                <p v-if="form.errors.km" class="text-sm text-destructive">{{ form.errors.km }}</p>
              </div>
            </template>
            <div class="space-y-1">
              <Label for="expense-notes">Nota</Label>
              <Input id="expense-notes" v-model="form.notes" maxlength="255" />
              <p v-if="form.errors.notes" class="text-sm text-destructive">{{ form.errors.notes }}</p>
            </div>
          </div>
          <p v-if="form.category === 'combustible'" class="text-xs text-muted-foreground">
            Con los litros y los km de dos depósitos llenos te calculamos el consumo real.
          </p>
          <div class="flex gap-3">
            <Button type="submit" :disabled="form.processing">{{ editing ? 'Guardar cambios' : 'Añadir' }}</Button>
            <Button v-if="editing" type="button" variant="ghost" @click="reset">Cancelar</Button>
          </div>
        </form>
      </PageCard>

      <PageCard :title="`Gastos de ${summary.year}`">
        <EmptyState
          v-if="!expenses.data.length"
          compact
          title="No hay gastos apuntados este año"
          description="Apunta combustible, seguro, impuestos u otros gastos para ver lo que cuesta de verdad."
        />
        <ul v-else class="divide-y divide-border">
          <li v-for="expense in expenses.data" :key="expense.id" class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
            <div class="min-w-0">
              <p class="font-medium text-foreground">
                {{ expenseCategories[expense.category] ?? expense.category }}
                <span v-if="expense.notes" class="font-normal text-muted-foreground">· {{ expense.notes }}</span>
              </p>
              <p class="text-muted-foreground">
                {{ formatDate(expense.spent_at) }}
                <template v-if="expense.km"> · {{ formatKm(expense.km) }}</template>
                <template v-if="expense.litres"> · {{ Number(expense.litres).toLocaleString('es-ES') }} l</template>
              </p>
            </div>
            <div class="flex items-center gap-1">
              <span class="mr-2 font-medium tabular-nums">{{ euros(expense.amount) }}</span>
              <Button type="button" size="sm" variant="ghost" @click="edit(expense)">Editar</Button>
              <Button type="button" size="sm" variant="ghost" @click="remove(expense)">Borrar</Button>
            </div>
          </li>
        </ul>
        <div v-if="expenses.prev_page_url || expenses.next_page_url" class="flex justify-between pt-3">
          <Button v-if="expenses.prev_page_url" as-child variant="outline" size="sm"><Link :href="expenses.prev_page_url">Anteriores</Link></Button>
          <Button v-if="expenses.next_page_url" as-child variant="outline" size="sm" class="ml-auto"><Link :href="expenses.next_page_url">Siguientes</Link></Button>
        </div>
      </PageCard>
    </div>
  </WebLayout>
</template>
