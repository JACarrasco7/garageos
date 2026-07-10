<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { Calculator as CalcIcon, Save, Trash2, Loader2, AlertCircle, FileText, Globe, ArrowUpDown } from 'lucide-vue-next'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Badge } from '@/Components/ui/badge'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select'
import { Switch } from '@/Components/ui/switch'
import { Separator } from '@/Components/ui/separator'
import { Alert, AlertDescription } from '@/Components/ui/alert'

interface Province { id: string; rate: number }
interface Co2Band { max: number | null; rate: number; label: string }
interface Comparison {
  spain: { count: number; avg_price: number; median_price: number; min_price: number; max_price: number; most_similar: unknown }
  germany_plus_taxes: { total: number; purchase_price: number; iedmt: number; tax: number; ivtm: number; homologation: number; transport: number }
  comparison: { diff_vs_median: number | null; savings_pct_vs_median: number | null; worth_it: boolean | null }
}
interface CalcResult {
  input: Record<string, unknown>
  fiscal: { age_years: number; depreciation_factor: number; catalog_price_estimated: number; fiscal_value: number }
  co2_band: Co2Band | null
  iedmt: { rate_percent: number; amount: number }
  tax: { type: string; rate_percent: number; base: number; amount: number }
  ivtm: { amount: number }
  homologation: { required: boolean; amount: number }
  transport: { amount: number }
  summary: { purchase_price: number; total_taxes: number; total_landed: number }
}

const props = withDefaults(defineProps<{
  provinces?: Record<string, number>
  co2Bands?: Co2Band[]
  embedded?: boolean
}>(), {
  embedded: false,
})

const emit = defineEmits<{
  calculated: [CalcResult, Comparison]
  saved: [unknown]
}>()

const page = usePage()

const mobileDeUrl = ref('')
const scraping = ref(false)
const scrapingError = ref<string | null>(null)
const form = ref({
  brand: '',
  model: '',
  year: '',
  co2_emissions: '',
  purchase_price: '',
  is_new: false,
  province: 'madrid',
  transport_cost: '800',
  label: '',
})

const loading = ref(false)
const saving = ref(false)
const error = ref<string | null>(null)
const result = ref<CalcResult | null>(null)
const comparison = ref<Comparison | null>(null)

const provinceOptions = computed<Province[]>(() => {
  const src = props.provinces || (page.props.provinces as Record<string, number> | undefined) || {}
  return Object.entries(src).map(([id, rate]) => ({ id, rate }))
})

const formatEur = (n: number) =>
  new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(n ?? 0)

const co2BandLabel = computed(() => {
  const co2 = Number(form.value.co2_emissions)
  if (!co2 || isNaN(co2)) return null
  const bands = props.co2Bands || (page.props.co2Bands as Co2Band[] | undefined) || []
  for (const b of bands) {
    if (b.max === null || co2 <= b.max) return b.label
  }
  return bands[bands.length - 1]?.label ?? null
})

const canCalculate = computed(() => {
  return Number(form.value.purchase_price) > 0
})

watch(() => form.value, async () => {
  if (!canCalculate.value) {
    result.value = null
    return
  }
  await recalculate()
}, { deep: true })

async function recalculate(): Promise<void> {
  loading.value = true
  error.value = null

  const price = Number(form.value.purchase_price)
  if (!price || price <= 0) {
    result.value = null
    loading.value = false
    return
  }

  try {
    const payload: Record<string, unknown> = {
      brand: form.value.brand || null,
      model: form.value.model || null,
      year: form.value.year || null,
      co2_emissions: form.value.co2_emissions || null,
      purchase_price: price,
      is_new: form.value.is_new,
      province: form.value.province,
      transport_cost: Number(form.value.transport_cost) || null,
    }

    const response = await axios.post(route('imports.calculator.preview'), payload)
    result.value = response.data.result
    comparison.value = response.data.comparison
    emit('calculated', response.data.result, response.data.comparison)
  } catch (e: unknown) {
    const msg = (e as { response?: { data?: { message?: string } } })?.response?.data?.message
    error.value = msg || 'Error al calcular. Revisa los datos.'
    result.value = null
    comparison.value = null
  } finally {
    loading.value = false
  }
}

const savedCalcId = ref<number | null>(null)
const polling = ref(false)

async function save(): Promise<void> {
  if (!result.value) return
  saving.value = true
  error.value = null
  try {
    const payload: Record<string, unknown> = {
      brand: form.value.brand || null,
      model: form.value.model || null,
      year: form.value.year || null,
      co2_emissions: form.value.co2_emissions || null,
      is_new: form.value.is_new,
      province: form.value.province,
      transport_cost: Number(form.value.transport_cost) || null,
      label: form.value.label || null,
    }

    if (form.value.purchase_price) {
      payload.purchase_price = Number(form.value.purchase_price)
    }

    if (mobileDeUrl.value.trim()) {
      payload.scrape_url = mobileDeUrl.value.trim()
    }

    const response = await axios.post(
      route('imports.calculator.store'),
      payload,
      { headers: { 'X-Inertia-Modal': '1' } },
    )

    const calc = response.data.calculation
    savedCalcId.value = calc.id

    // Si hay scraping pendiente, iniciar polling
    if (response.data.status === 'processing') {
      startPolling(calc.id)
    } else {
      emit('saved', calc)
      form.value.label = ''
    }
  } catch (e: unknown) {
    const msg = (e as { response?: { data?: { message?: string } } })?.response?.data?.message
    error.value = msg || 'No se pudo guardar el cálculo.'
  } finally {
    saving.value = false
  }
}

async function pollCalculation(id: number): Promise<void> {
  try {
    const response = await axios.get(route('imports.calculator.show', id))
    const calc = response.data.calculation

    if (calc.scrape_status === 'completed') {
      polling.value = false
      result.value = calc.breakdown
      comparison.value = null
      emit('saved', calc)
      form.value.label = ''
      savedCalcId.value = null
    } else if (calc.scrape_status === 'failed') {
      polling.value = false
      error.value = calc.scrape_error || 'Error en el scraping.'
      savedCalcId.value = null
    }
    // Si está 'processing', continuar polling
  } catch (e) {
    // Silenciar errores de polling
  }
}

function startPolling(id: number): void {
  polling.value = true
  const pollInterval = setInterval(async () => {
    await pollCalculation(id)
    if (!polling.value) {
      clearInterval(pollInterval)
    }
  }, 2000)
}

function reset(): void {
  form.value = {
    brand: '', model: '', year: '', co2_emissions: '',
    purchase_price: '', is_new: false, province: 'madrid',
    transport_cost: '800', label: '',
  }
  result.value = null
  comparison.value = null
  mobileDeUrl.value = ''
  scrapingError.value = null
}

async function scrapeMobileDe(): Promise<void> {
  if (!mobileDeUrl.value.trim()) {
    scrapingError.value = 'Introduce una URL de Mobile.de.'
    return
  }
  scraping.value = true
  scrapingError.value = null
  try {
    const response = await axios.post(route('imports.scrape.mobile-de'), { url: mobileDeUrl.value.trim() })
    if (response.data.success && response.data.data) {
      const data = response.data.data
      form.value.brand = data.brand || form.value.brand
      form.value.model = data.model || form.value.model
      form.value.year = String(data.year || form.value.year)
      form.value.co2_emissions = String(data.co2_emissions || form.value.co2_emissions)
      form.value.purchase_price = String(data.price_eur || form.value.purchase_price)
      if (data.title && !form.value.label) {
        form.value.label = data.title
      }
      mobileDeUrl.value = ''
      await recalculate()
    } else {
      scrapingError.value = 'No se pudieron extraer datos del anuncio.'
    }
  } catch (e: unknown) {
    const msg = (e as { response?: { data?: { error?: string } } })?.response?.data?.error
    scrapingError.value = msg || 'Error al cargar el anuncio.'
  } finally {
    scraping.value = false
  }
}
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-2">
    <Card>
      <CardHeader>
        <CardTitle class="flex items-center gap-2">
          <CalcIcon class="h-5 w-5" />
          Datos del vehículo
        </CardTitle>
        <CardDescription>Introduce los datos para previsualizar impuestos.</CardDescription>
      </CardHeader>
      <CardContent class="space-y-4">
        <div class="space-y-2">
          <Label for="mobile-url" class="flex items-center gap-2">
            <Globe class="h-4 w-4" />
            Enlace Mobile.de (opcional)
          </Label>
          <div class="flex gap-2">
            <Input
              id="mobile-url"
              v-model="mobileDeUrl"
              placeholder="https://www.mobile.de/123456789.html o 'demo'"
              :disabled="scraping"
            />
            <Button
              type="button"
              :disabled="scraping || !mobileDeUrl"
              @click="scrapeMobileDe"
            >
              <Loader2 v-if="scraping" class="h-4 w-4 animate-spin" />
              <span v-else>Cargar</span>
            </Button>
          </div>
          <p v-if="scrapingError" class="text-xs text-destructive">{{ scrapingError }}</p>
          <p v-else class="text-xs text-muted-foreground">
            Pega un enlace de Mobile.de o AutoScout24. Usa "demo" para datos de ejemplo.
          </p>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div class="space-y-1">
            <Label for="brand">Marca</Label>
            <Input id="brand" v-model="form.brand" placeholder="BMW" maxlength="80" />
          </div>
          <div class="space-y-1">
            <Label for="model">Modelo</Label>
            <Input id="model" v-model="form.model" placeholder="320i" maxlength="120" />
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div class="space-y-1">
            <Label for="year">Año</Label>
            <Input id="year" v-model="form.year" type="number" min="1980" :max="new Date().getFullYear() + 1" placeholder="2019" />
          </div>
          <div class="space-y-1">
            <Label for="co2">CO₂ (g/km)</Label>
            <div class="relative">
              <Input id="co2" v-model="form.co2_emissions" type="number" min="0" max="1000" placeholder="160" />
              <Badge v-if="co2BandLabel" variant="secondary" class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px]">
                {{ co2BandLabel }}
              </Badge>
            </div>
          </div>
        </div>

        <div class="space-y-1">
          <Label for="price">Precio de compra (€) <span class="text-destructive">*</span></Label>
          <Input id="price" v-model="form.purchase_price" type="number" min="0" step="100" placeholder="18000" required />
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div class="space-y-1">
            <Label for="province">Provincia (ITP)</Label>
            <Select v-model="form.province">
              <SelectTrigger id="province">
                <SelectValue placeholder="Madrid" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="p in provinceOptions" :key="p.id" :value="p.id">
                  {{ p.id.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) }} ({{ p.rate }}%)
                </SelectItem>
              </SelectContent>
            </Select>
          </div>
          <div class="space-y-1">
            <Label for="transport">Transporte (€)</Label>
            <Input id="transport" v-model="form.transport_cost" type="number" min="0" step="50" placeholder="800" />
          </div>
        </div>

        <div class="flex items-center justify-between rounded-lg border border-border bg-muted/30 p-3">
          <div class="space-y-0.5">
            <Label for="is-new" class="cursor-pointer">Vehículo nuevo</Label>
            <p class="text-xs text-muted-foreground">Activa IVA 21% en lugar de ITP.</p>
          </div>
          <Switch id="is-new" v-model="form.is_new" />
        </div>

        <div class="space-y-1">
          <Label for="label">Etiqueta (opcional)</Label>
          <Input id="label" v-model="form.label" placeholder="Mi BMW 320i" maxlength="120" />
        </div>

        <Alert v-if="error" variant="destructive">
          <AlertCircle class="h-4 w-4" />
          <AlertDescription>{{ error }}</AlertDescription>
        </Alert>
      </CardContent>
    </Card>

    <Card class="self-start">
      <CardHeader>
        <CardTitle class="flex items-center gap-2">
          <FileText class="h-5 w-5" />
          Resultado
          <Loader2 v-if="loading" class="ml-auto h-4 w-4 animate-spin text-muted-foreground" />
        </CardTitle>
        <CardDescription>Desglose fiscal estimado.</CardDescription>
      </CardHeader>
      <CardContent>
        <div v-if="!result" class="rounded-lg border border-dashed border-border py-12 text-center text-sm text-muted-foreground">
          Introduce un precio para ver el desglose.
        </div>

        <div v-else class="space-y-4">
          <div class="rounded-lg bg-primary/5 p-4">
            <p class="text-xs uppercase tracking-wide text-muted-foreground">Total estimado en destino</p>
            <p class="mt-1 text-3xl font-bold text-foreground">
              {{ formatEur(result.summary.total_landed) }}
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
              Impuestos: {{ formatEur(result.summary.total_taxes) }} · Coche: {{ formatEur(result.summary.purchase_price) }}
            </p>
          </div>

          <div class="space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="text-muted-foreground">Valor fiscal (catálogo {{ formatEur(result.fiscal.catalog_price_estimated) }} × {{ result.fiscal.depreciation_factor }})</span>
              <span class="font-medium">{{ formatEur(result.fiscal.fiscal_value) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">
                IEDMT ({{ result.iedmt.rate_percent }}%)
                <Badge v-if="result.co2_band" variant="outline" class="ml-1 text-[10px]">{{ result.co2_band.label }}</Badge>
              </span>
              <span class="font-medium">{{ formatEur(result.iedmt.amount) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">
                {{ result.tax.type.toUpperCase() }} ({{ result.tax.rate_percent }}%)
              </span>
              <span class="font-medium">{{ formatEur(result.tax.amount) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">IVTM (estimado)</span>
              <span class="font-medium">{{ formatEur(result.ivtm.amount) }}</span>
            </div>
            <div v-if="result.homologation.required" class="flex justify-between text-orange-600">
              <span>Homologación (sin CoC)</span>
              <span class="font-medium">{{ formatEur(result.homologation.amount) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">Transporte</span>
              <span class="font-medium">{{ formatEur(result.transport.amount) }}</span>
            </div>
            <Separator />
            <div class="flex justify-between text-base font-semibold">
              <span>Total tasas + transporte</span>
              <span>{{ formatEur(result.summary.total_taxes + result.transport.amount) }}</span>
            </div>
          </div>

          <div v-if="comparison && comparison.spain.count > 0" class="mt-6 space-y-4">
            <Separator />
            <div class="flex items-center gap-2">
              <ArrowUpDown class="h-5 w-5 text-muted-foreground" />
              <h3 class="font-semibold text-sm">Comparación con mercado ES ({{ comparison.spain.count }} similares)</h3>
            </div>

            <div class="rounded-lg border p-4">
              <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                  <span class="text-muted-foreground">Precio medio España</span>
                  <span class="font-medium">{{ formatEur(comparison.spain.avg_price) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-muted-foreground">Precio DE + impuestos</span>
                  <span class="font-medium">{{ formatEur(comparison.germany_plus_taxes.total) }}</span>
                </div>
                <div class="flex justify-between items-center pt-2">
                  <span class="text-muted-foreground">Diferencia</span>
                  <div class="flex items-center gap-2">
                    <Badge
                      :variant="comparison.comparison.worth_it ? 'default' : 'destructive'"
                      class="text-[11px]"
                    >
                      {{ comparison.comparison.worth_it ? 'Ahorras' : 'Te cuesta' }} {{ Math.abs(comparison.comparison.diff_vs_median) }} €
                    </Badge>
                  </div>
                </div>
                <div class="flex justify-between text-xs">
                  <span class="text-muted-foreground">vs precio España</span>
                  <span :class="comparison.comparison.worth_it ? 'text-green-600' : 'text-destructive'">
                    {{ comparison.comparison.savings_pct_vs_median }}%
                  </span>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t">
                <p class="text-xs text-muted-foreground mb-2">Rango de precios España:</p>
                <div class="flex justify-between text-xs">
                  <span>Mínimo: {{ formatEur(comparison.spain.min_price) }}</span>
                  <span>Máximo: {{ formatEur(comparison.spain.max_price) }}</span>
                </div>
              </div>
            </div>
          </div>

          <div v-if="polling" class="flex items-center gap-2 py-2 text-sm">
            <Loader2 class="h-4 w-4 animate-spin text-primary" />
            <span class="text-muted-foreground">Extrayendo datos del anuncio...</span>
          </div>

          <div v-else class="flex gap-2 pt-2">
            <Button class="flex-1" :disabled="saving || loading" @click="save">
              <Save v-if="!saving" class="mr-2 h-4 w-4" />
              <Loader2 v-else class="mr-2 h-4 w-4 animate-spin" />
              Guardar cálculo
            </Button>
            <Button variant="outline" :disabled="loading" @click="reset">
              <Trash2 class="h-4 w-4" />
            </Button>
          </div>
        </div>
      </CardContent>
    </Card>
  </div>
</template>
