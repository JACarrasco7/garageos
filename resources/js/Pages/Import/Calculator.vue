<script setup lang="ts">
import { ref, watch } from 'vue'
import axios from 'axios'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { euros, formatDate } from '@/lib/format'

interface Result {
  tax: { percent: number; market_value: number; rate: number; vat: number; base: number; amount: number } | null
  costs: number
  total: number
}

const props = defineProps<{
  regions: Record<string, string>
  costLabels: Record<string, string>
  calculations: { id: number; label: string; purchase_price: number; total: number; date: string }[]
}>()

const TABLES_URL =
  'https://sede.agenciatributaria.gob.es/Sede/normativa-criterios-interpretativos/impuestos-otros-tributos/impuesto-especial-sobre-determinados-medios-transporte/ordenes-ministeriales.html'

const form = useForm({
  label: '',
  purchase_price: '',
  table_price: '',
  first_registration: '',
  co2: '',
  region: 'andalucia',
  own_rate: '',
  costs: Object.fromEntries(Object.keys(props.costLabels).map((key) => [key, ''])) as Record<string, string>,
})

const result = ref<Result | null>(null)
const percent = (value: number) => `${value.toLocaleString('es-ES')} %`

let timer: ReturnType<typeof setTimeout>
let latest = 0
watch(
  () => JSON.stringify({ ...form.data(), label: '' }),
  () => {
    clearTimeout(timer)
    timer = setTimeout(preview, 350)
  },
)

const preview = async () => {
  const request = ++latest
  if (!Number(form.purchase_price)) {
    result.value = null
    return
  }
  try {
    const { data } = await axios.post(route('imports.calculator.preview'), form.data())
    if (request !== latest) return
    result.value = data
    form.clearErrors()
  } catch (error) {
    if (request !== latest) return
    result.value = null
    if (axios.isAxiosError(error) && error.response?.status === 422) {
      form.clearErrors()
      for (const [field, messages] of Object.entries(error.response.data.errors as Record<string, string[]>)) {
        form.setError(field as 'label', messages[0])
      }
    }
  }
}

const save = () => form.post(route('imports.calculator.store'), { preserveScroll: true, preserveState: true })
const remove = (id: number) => router.delete(route('imports.calculator.destroy', id), { preserveScroll: true, preserveState: true })
</script>

<template>
  <Head title="Calculadora de importación" />

  <WebLayout>
    <template #header>Calculadora de importación</template>

    <div class="mx-auto max-w-5xl space-y-6">
      <Link :href="route('imports.index')" class="block w-fit text-sm text-primary underline">Volver a importaciones</Link>

      <form class="grid items-start gap-6 lg:grid-cols-[3fr_2fr]" @submit.prevent="save">
        <div class="space-y-6">
          <PageCard title="El coche">
            <div class="grid gap-4 sm:grid-cols-2">
              <div class="space-y-1">
                <Label for="purchase-price">Precio de compra (€)</Label>
                <Input id="purchase-price" v-model="form.purchase_price" type="number" inputmode="decimal" min="1" step="0.01" required />
                <p v-if="form.errors.purchase_price" class="text-sm text-destructive">{{ form.errors.purchase_price }}</p>
              </div>
              <div class="space-y-1">
                <Label for="region">Comunidad donde lo matriculas</Label>
                <select id="region" v-model="form.region" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                  <option v-for="(name, id) in regions" :key="id" :value="id">{{ name }}</option>
                </select>
              </div>
            </div>
          </PageCard>

          <PageCard title="Impuesto de matriculación">
            <div class="space-y-4">
              <p class="text-sm text-muted-foreground">
                Hacienda no usa lo que has pagado, usa sus tablas. Busca tu versión exacta (motor, potencia y años de venta) en la
                <a :href="TABLES_URL" target="_blank" rel="noopener noreferrer" class="text-primary underline">orden de precios medios</a>
                de este año y copia aquí el precio tal cual.
              </p>
              <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-1">
                  <Label for="table-price">Precio de las tablas (€)</Label>
                  <Input id="table-price" v-model="form.table_price" type="number" inputmode="decimal" min="1" />
                  <p v-if="form.errors.table_price" class="text-sm text-destructive">{{ form.errors.table_price }}</p>
                </div>
                <div class="space-y-1">
                  <Label for="first-registration">Primera matriculación</Label>
                  <Input id="first-registration" v-model="form.first_registration" type="date" />
                  <p v-if="form.errors.first_registration" class="text-sm text-destructive">{{ form.errors.first_registration }}</p>
                </div>
                <div class="space-y-1">
                  <Label for="co2">CO₂ de la ficha (g/km)</Label>
                  <Input id="co2" v-model="form.co2" type="number" inputmode="numeric" min="0" />
                  <p v-if="form.errors.co2" class="text-sm text-destructive">{{ form.errors.co2 }}</p>
                </div>
                <div class="space-y-1">
                  <Label for="own-rate">Otro tipo (%), si lo sabes</Label>
                  <Input id="own-rate" v-model="form.own_rate" type="number" inputmode="decimal" min="0" max="20" step="0.01" />
                  <p v-if="form.errors.own_rate" class="text-sm text-destructive">{{ form.errors.own_rate }}</p>
                </div>
              </div>
            </div>
          </PageCard>

          <PageCard title="Otros gastos">
            <div class="grid gap-4 sm:grid-cols-2">
              <div v-for="(label, key) in costLabels" :key="key" class="space-y-1">
                <Label :for="`cost-${key}`">{{ label }} (€)</Label>
                <Input :id="`cost-${key}`" v-model="form.costs[key]" type="number" inputmode="decimal" min="0" step="0.01" />
              </div>
            </div>
          </PageCard>
        </div>

        <div class="space-y-6 lg:sticky lg:top-6">
          <PageCard title="En España te sale por">
            <div v-if="result" class="space-y-4">
              <p class="text-3xl font-semibold tabular-nums">{{ euros(result.total) }}</p>
              <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt>Coche</dt><dd class="tabular-nums">{{ euros(form.purchase_price) }}</dd></div>
                <div class="flex justify-between gap-3">
                  <dt>Impuesto de matriculación</dt>
                  <dd class="tabular-nums">{{ result.tax ? euros(result.tax.amount) : 'Sin calcular' }}</dd>
                </div>
                <div class="flex justify-between gap-3"><dt>Otros gastos</dt><dd class="tabular-nums">{{ euros(result.costs) }}</dd></div>
              </dl>
              <p v-if="result.tax" class="border-t border-border pt-3 text-sm text-muted-foreground">
                Por antigüedad se queda en el {{ percent(result.tax.percent) }} del precio de tablas: {{ euros(result.tax.market_value) }}.
                Quitando los impuestos que ya lleva dentro, la base es {{ euros(result.tax.base) }}, y se paga el {{ percent(result.tax.rate) }}.
              </p>
              <p v-else class="border-t border-border pt-3 text-sm text-muted-foreground">
                Falta el impuesto de matriculación: rellena el precio de las tablas, la primera matriculación y el CO₂.
              </p>
              <div class="space-y-1">
                <Label for="label">Nombre para guardarlo</Label>
                <Input id="label" v-model="form.label" maxlength="120" placeholder="Audi A3 de Múnich" />
              </div>
              <Button type="submit" class="w-full" :disabled="form.processing">Guardar cálculo</Button>
            </div>
            <p v-else class="text-sm text-muted-foreground">Pon el precio de compra y lo vas viendo aquí.</p>
          </PageCard>

          <PageCard title="Cuándo no vale este cálculo">
            <ul class="list-disc space-y-2 pl-5 text-sm text-muted-foreground">
              <li>Si el coche tiene menos de 6 meses o menos de 6.000 km, para Hacienda es nuevo y además pagas el IVA aquí.</li>
              <li>Canarias, Ceuta, Melilla, País Vasco y Navarra tienen sus propias reglas.</li>
              <li>Si tu comunidad ha cambiado el tipo de tu tramo, ponlo en «Otro tipo».</li>
              <li>Es orientativo: la cuenta que vale es la del modelo 576.</li>
            </ul>
          </PageCard>
        </div>
      </form>

      <PageCard v-if="calculations.length" title="Guardados">
        <ul class="divide-y divide-border text-sm">
          <li v-for="item in calculations" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
            <span>
              <span class="font-medium">{{ item.label }}</span>
              <span class="block text-muted-foreground">{{ formatDate(item.date) }} · comprado en {{ euros(item.purchase_price) }}</span>
            </span>
            <span class="flex items-center gap-2">
              <span class="font-medium tabular-nums">{{ euros(item.total) }}</span>
              <Button type="button" variant="ghost" size="sm" :aria-label="`Borrar ${item.label}`" @click="remove(item.id)">Borrar</Button>
            </span>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
