<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import {
  Calculator as CalcIcon, Save, Trash2, Loader2, AlertCircle, FileText,
  Globe, ArrowUpDown, MapPin, Truck, User, Award, Building2, Clock,
} from 'lucide-vue-next'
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
interface GestoriaEntry { name: string; city: string; phone: string; cost: number }
interface ItvStation { name: string; address: string }
interface Co2Band { max: number | null; rate: number; label: string }
interface FixedCosts {
  gestoria: number; matricula_fisica: number; placas_transporte: number;
  itv_previa: number; informe_dgt: number; tasa_dgt_matriculacion: number;
  cambio_titularidad: number; subtotal: number;
}
interface Transport {
  amount: number; mode: string; distance_km: number; note: string;
  fuel?: number; tolls?: number; wear_and_tear?: number;
  base_fee?: number; km_cost?: number; insurance?: number;
}
interface Market {
  sources: Record<string, unknown>
  aggregated: { min_price: number | null; max_price: number | null; avg_price: number | null; sample_size: number; sources_count: number }
}
interface Opportunity { score: number; grade: string; savings_pct_vs_market: number; recommendation: string; breakdown: Record<string, string> }
interface GestoriaInfo { province: string; entries: GestoriaEntry[]; default_cost: number; services: string[] }
interface CalcResult {
  input: Record<string, unknown>
  fiscal: { age_years: number; depreciation_factor: number; catalog_price_estimated: number; fiscal_value: number }
  co2_band: Co2Band | null
  iedmt: { rate_percent: number; amount: number }
  tax: { type: string; rate_percent: number; base: number; amount: number }
  ivtm: { amount: number }
  homologation: { required: boolean; amount: number }
  fixed_costs: FixedCosts
  seguro: { amount: number }
  transport: Transport
  summary: {
    purchase_price: number; total_taxes: number; total_fixed: number;
    total_seguro: number; total_transport: number; total_landed: number;
    estimated_days: number;
  }
}

const props = withDefaults(defineProps<{
  provinces?: Record<string, number>
  co2Bands?: Co2Band[]
  gestoria?: Record<string, number>
  transportPresets?: { origins: string[]; distances: Record<string, number>; modes: string[] }
  embedded?: boolean
}>(), { embedded: false })

const emit = defineEmits<{
  calculated: [CalcResult, Market | null, Opportunity | null]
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
  locality: '',
  origin_location: 'madrid',
  transport_mode: 'truck',
  transport_km: '',
  transport_cost: '',
  label: '',
})

const loading = ref(false)
const saving = ref(false)
const error = ref<string | null>(null)
const result = ref<CalcResult | null>(null)
const market = ref<Market | null>(null)
const opportunity = ref<Opportunity | null>(null)
const gestoriaInfo = ref<GestoriaInfo | null>(null)
const itvStations = ref<ItvStation[]>([])

const provinceOptions = computed<Province[]>(() => {
  const src = props.provinces || (page.props.provinces as Record<string, number> | undefined) || {}
  return Object.entries(src).map(([id, rate]) => ({ id, rate }))
})

const originOptions = computed<string[]>(() => {
  return props.transportPresets?.origins
    || (page.props.transportPresets as { origins?: string[] } | undefined)?.origins
    || ['madrid', 'barcelona', 'irun', 'valencia', 'sevilla', 'bilbao']
})

const formatEur = (n: number | null | undefined) =>
  new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(n ?? 0)

const formatPct = (n: number | null | undefined) => {
  if (n === null || n === undefined) return '—'
  return `${n > 0 ? '+' : ''}${n.toFixed(1)}%`
}

const co2BandLabel = computed(() => {
  const co2 = Number(form.value.co2_emissions)
  if (!co2 || isNaN(co2)) return null
  const bands = props.co2Bands || (page.props.co2Bands as Co2Band[] | undefined) || []
  for (const b of bands) {
    if (b.max === null || co2 <= b.max) return b.label
  }
  return bands[bands.length - 1]?.label ?? null
})

const canCalculate = computed(() => Number(form.value.purchase_price) > 0)

watch(() => form.value, async () => {
  if (!canCalculate.value) { result.value = null; return }
  await recalculate()
}, { deep: true })

async function recalculate(): Promise<void> {
  loading.value = true
  error.value = null
  const price = Number(form.value.purchase_price)
  if (!price || price <= 0) {
    result.value = null; market.value = null; opportunity.value = null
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
      locality: form.value.locality || null,
      origin_location: form.value.origin_location || null,
      transport_mode: form.value.transport_mode,
      transport_km: form.value.transport_km || null,
      transport_cost: form.value.transport_cost || null,
    }

    const response = await axios.post(route('imports.calculator.preview'), payload)
    result.value = response.data.result
    market.value = response.data.market
    opportunity.value = response.data.opportunity
    gestoriaInfo.value = response.data.gestoria
    itvStations.value = response.data.itv_stations || []

    if (form.value.transport_km === '' && response.data.result.transport?.distance_km) {
      form.value.transport_km = String(response.data.result.transport.distance_km)
    }

    emit('calculated', response.data.result, response.data.market, response.data.opportunity)
  } catch (e: unknown) {
    const msg = (e as { response?: { data?: { message?: string } } })?.response?.data?.message
    error.value = msg || 'Error al calcular. Revisa los datos.'
    result.value = null; market.value = null; opportunity.value = null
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
      locality: form.value.locality || null,
      origin_location: form.value.origin_location || null,
      transport_mode: form.value.transport_mode,
      transport_km: form.value.transport_km || null,
      transport_cost: Number(form.value.transport_cost) || null,
      label: form.value.label || null,
    }
    if (form.value.purchase_price) payload.purchase_price = Number(form.value.purchase_price)
    if (mobileDeUrl.value.trim()) payload.scrape_url = mobileDeUrl.value.trim()

    const response = await axios.post(route('imports.calculator.store'), payload, {
      headers: { 'X-Inertia-Modal': '1' },
    })
    const calc = response.data.calculation
    savedCalcId.value = calc.id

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
      market.value = calc.market_comparison
      opportunity.value = calc.breakdown?.opportunity
      emit('saved', calc)
      form.value.label = ''
      savedCalcId.value = null
    } else if (calc.scrape_status === 'failed') {
      polling.value = false
      error.value = calc.scrape_error || 'Error en el scraping.'
      savedCalcId.value = null
    }
  } catch (e) { /* silent */ }
}

function startPolling(id: number): void {
  polling.value = true
  const pollInterval = setInterval(async () => {
    await pollCalculation(id)
    if (!polling.value) clearInterval(pollInterval)
  }, 2000)
}

function reset(): void {
  form.value = {
    brand: '', model: '', year: '', co2_emissions: '',
    purchase_price: '', is_new: false, province: 'madrid', locality: '',
    origin_location: 'madrid', transport_mode: 'truck', transport_km: '',
    transport_cost: '', label: '',
  }
  result.value = null; market.value = null; opportunity.value = null
  gestoriaInfo.value = null; itvStations.value = []
  mobileDeUrl.value = ''
  scrapingError.value = null
}

async function scrapeMobileDe(): Promise<void> {
  if (!mobileDeUrl.value.trim()) { scrapingError.value = 'Introduce una URL de Mobile.de.'; return }
  scraping.value = true; scrapingError.value = null
  try {
    const response = await axios.post(route('imports.scrape.mobile-de'), { url: mobileDeUrl.value.trim() })
    if (response.data.success && response.data.data) {
      const data = response.data.data
      form.value.brand = data.brand || form.value.brand
      form.value.model = data.model || form.value.model
      form.value.year = String(data.year || form.value.year)
      form.value.co2_emissions = String(data.co2_emissions || form.value.co2_emissions)
      form.value.purchase_price = String(data.price_eur || form.value.purchase_price)
      if (data.title && !form.value.label) form.value.label = data.title
      mobileDeUrl.value = ''
      await recalculate()
    } else {
      scrapingError.value = 'No se pudieron extraer datos del anuncio.'
    }
  } catch (e: unknown) {
    const msg = (e as { response?: { data?: { error?: string } } })?.response?.data?.error
    scrapingError.value = msg || 'Error al cargar el anuncio.'
  } finally { scraping.value = false }
}

function scoreColor(grade: string): string {
  return ({
    A: 'bg-green-500 text-white', B: 'bg-emerald-500 text-white',
    C: 'bg-yellow-500 text-white', D: 'bg-orange-500 text-white', F: 'bg-red-500 text-white',
  } as Record<string, string>)[grade] || 'bg-gray-500 text-white'
}

function provinceName(p: string): string {
  return p.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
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
        <CardDescription>Introduce los datos para previsualizar impuestos y costes.</CardDescription>
      </CardHeader>
      <CardContent class="space-y-4">
        <div class="space-y-2">
          <Label for="mobile-url" class="flex items-center gap-2">
            <Globe class="h-4 w-4" />
            Enlace Mobile.de (opcional)
          </Label>
          <div class="flex gap-2">
            <Input id="mobile-url" v-model="mobileDeUrl"
              placeholder="https://www.mobile.de/123456789.html o 'demo'"
              :disabled="scraping" />
            <Button type="button" :disabled="scraping || !mobileDeUrl" @click="scrapeMobileDe">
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
            <Input id="year" v-model="form.year" type="number" min="1980"
              :max="new Date().getFullYear() + 1" placeholder="2019" />
          </div>
          <div class="space-y-1">
            <Label for="co2">CO₂ (g/km)</Label>
            <div class="relative">
              <Input id="co2" v-model="form.co2_emissions" type="number" min="0" max="1000" placeholder="160" />
              <Badge v-if="co2BandLabel" variant="secondary"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px]">
                {{ co2BandLabel }}
              </Badge>
            </div>
          </div>
        </div>

        <div class="space-y-1">
          <Label for="price">Precio de compra (€) <span class="text-destructive">*</span></Label>
          <Input id="price" v-model="form.purchase_price" type="number" min="0" step="100" placeholder="18000" required />
        </div>

        <Separator />

        <div class="grid grid-cols-2 gap-3">
          <div class="space-y-1">
            <Label for="province">Provincia (ITP)</Label>
            <Select v-model="form.province">
              <SelectTrigger id="province"><SelectValue placeholder="Madrid" /></SelectTrigger>
              <SelectContent>
                <SelectItem v-for="p in provinceOptions" :key="p.id" :value="p.id">
                  {{ provinceName(p.id) }} ({{ p.rate }}%)
                </SelectItem>
              </SelectContent>
            </Select>
          </div>
          <div class="space-y-1">
            <Label for="locality"><MapPin class="inline h-3.5 w-3.5 mr-1" />Localidad</Label>
            <Input id="locality" v-model="form.locality" placeholder="Móstoles" maxlength="120" />
          </div>
        </div>

        <div class="flex items-center justify-between rounded-lg border border-border bg-muted/30 p-3">
          <div class="space-y-0.5">
            <Label for="is-new" class="cursor-pointer">Vehículo nuevo</Label>
            <p class="text-xs text-muted-foreground">Activa IVA 21% en lugar de ITP.</p>
          </div>
          <Switch id="is-new" v-model="form.is_new" />
        </div>

        <Separator />

        <div class="space-y-2">
          <Label class="flex items-center gap-2">
            <Truck class="h-4 w-4" /> Transporte desde Alemania
          </Label>
          <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1">
              <Label for="origin" class="text-xs">Punto de origen</Label>
              <Select v-model="form.origin_location">
                <SelectTrigger id="origin"><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="o in originOptions" :key="o" :value="o">
                    {{ provinceName(o) }}
                  </SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div class="space-y-1">
              <Label for="mode" class="text-xs">Modo</Label>
              <Select v-model="form.transport_mode">
                <SelectTrigger id="mode"><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem value="truck"><Truck class="inline h-3.5 w-3.5 mr-1" />Camión portavehículos</SelectItem>
                  <SelectItem value="self"><User class="inline h-3.5 w-3.5 mr-1" />Yo mismo lo conduzco</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>
          <div class="space-y-1">
            <Label for="transport-km" class="text-xs">Distancia (km)</Label>
            <Input id="transport-km" v-model="form.transport_km" type="number" min="100" max="5000" placeholder="Auto" />
            <p class="text-xs text-muted-foreground">
              Se calcula automáticamente según el origen. Puedes ajustarlo manualmente.
            </p>
          </div>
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
        <CardDescription>Desglose fiscal estimado con costes reales.</CardDescription>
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
            <div class="mt-2 flex flex-wrap gap-3 text-xs text-muted-foreground">
              <span>Compra: {{ formatEur(result.summary.purchase_price) }}</span>
              <span>·</span>
              <span>Impuestos: {{ formatEur(result.summary.total_taxes) }}</span>
              <span>·</span>
              <span>Trámites: {{ formatEur(result.summary.total_fixed) }}</span>
              <span>·</span>
              <span>Seguro: {{ formatEur(result.summary.total_seguro) }}</span>
              <span>·</span>
              <span>Transporte: {{ formatEur(result.summary.total_transport) }}</span>
              <span>·</span>
              <span class="flex items-center gap-1"><Clock class="h-3 w-3" /> ~{{ result.summary.estimated_days }} días</span>
            </div>
          </div>

          <div v-if="opportunity && opportunity.score !== null" class="rounded-lg border p-4 bg-card">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-3">
                <Award class="h-5 w-5 text-muted-foreground" />
                <div>
                  <p class="text-xs uppercase tracking-wide text-muted-foreground">Puntuación de oportunidad</p>
                  <p class="text-sm font-semibold">{{ opportunity.recommendation }}</p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <Badge :class="scoreColor(opportunity.grade)" class="text-lg px-3 py-1">
                  {{ opportunity.grade }}
                </Badge>
                <div class="text-right">
                  <p class="text-2xl font-bold">{{ opportunity.score }}</p>
                  <p class="text-[10px] text-muted-foreground">/100</p>
                </div>
              </div>
            </div>
            <div class="mt-2 flex items-center gap-2 text-xs">
              <Badge variant="outline" class="text-[10px]">
                Ahorras {{ formatPct(opportunity.savings_pct_vs_market) }} vs mercado ES
              </Badge>
            </div>
            <div v-if="Object.keys(opportunity.breakdown).length > 0" class="mt-2 pt-2 border-t text-xs space-y-1">
              <div v-for="(v, k) in opportunity.breakdown" :key="k" class="flex justify-between gap-2">
                <span class="text-muted-foreground">{{ String(k).replace(/_/g, ' ') }}</span>
                <span class="text-right">{{ v }}</span>
              </div>
            </div>
          </div>

          <div class="space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="text-muted-foreground">
                Valor fiscal (catálogo {{ formatEur(result.fiscal.catalog_price_estimated) }} × {{ result.fiscal.depreciation_factor }})
              </span>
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
              <span class="text-muted-foreground">{{ result.tax.type.toUpperCase() }} ({{ result.tax.rate_percent }}%)</span>
              <span class="font-medium">{{ formatEur(result.tax.amount) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">IVTM (estimado)</span>
              <span class="font-medium">{{ formatEur(result.ivtm.amount) }}</span>
            </div>
            <div v-if="result.homologation.required" class="flex justify-between text-orange-600">
              <span>Homologación individual (sin CoC)</span>
              <span class="font-medium">{{ formatEur(result.homologation.amount) }}</span>
            </div>

            <Separator />

            <div class="flex justify-between">
              <span class="text-muted-foreground flex items-center gap-1">
                <Building2 class="h-3.5 w-3.5" /> Gestoría
              </span>
              <span class="font-medium">{{ formatEur(result.fixed_costs.gestoria) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">Matrícula física</span>
              <span class="font-medium">{{ formatEur(result.fixed_costs.matricula_fisica) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">Placas transporte</span>
              <span class="font-medium">{{ formatEur(result.fixed_costs.placas_transporte) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">Tasa DGT matriculación</span>
              <span class="font-medium">{{ formatEur(result.fixed_costs.tasa_dgt_matriculacion) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">Cambio titularidad</span>
              <span class="font-medium">{{ formatEur(result.fixed_costs.cambio_titularidad) }}</span>
            </div>
            <div v-if="result.fixed_costs.itv_previa > 0" class="flex justify-between">
              <span class="text-muted-foreground">ITV previa (homologación)</span>
              <span class="font-medium">{{ formatEur(result.fixed_costs.itv_previa) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-muted-foreground">Informe DGT</span>
              <span class="font-medium">{{ formatEur(result.fixed_costs.informe_dgt) }}</span>
            </div>
            <div class="flex justify-between text-xs italic">
              <span class="text-muted-foreground">Subtotal trámites</span>
              <span>{{ formatEur(result.fixed_costs.subtotal) }}</span>
            </div>

            <div class="flex justify-between">
              <span class="text-muted-foreground">Seguro (mínimo 1 año)</span>
              <span class="font-medium">{{ formatEur(result.seguro.amount) }}</span>
            </div>

            <div class="flex justify-between">
              <span class="text-muted-foreground flex items-center gap-1">
                <Truck v-if="result.transport.mode === 'truck'" class="h-3.5 w-3.5" />
                <User v-else class="h-3.5 w-3.5" />
                Transporte ({{ result.transport.distance_km }} km)
              </span>
              <span class="font-medium">{{ formatEur(result.transport.amount) }}</span>
            </div>
            <p class="text-xs italic text-muted-foreground">{{ result.transport.note }}</p>
          </div>

          <div v-if="gestoriaInfo && gestoriaInfo.entries.length > 0" class="mt-6 space-y-2">
            <Separator />
            <div class="flex items-center gap-2">
              <Building2 class="h-5 w-5 text-muted-foreground" />
              <h3 class="font-semibold text-sm">Gestorías recomendadas en {{ provinceName(gestoriaInfo.province) }}</h3>
            </div>
            <div class="space-y-2">
              <div v-for="(g, i) in gestoriaInfo.entries" :key="i" class="rounded-lg border p-3 text-sm">
                <div class="flex justify-between items-start">
                  <div>
                    <p class="font-medium">{{ g.name }}</p>
                    <p class="text-xs text-muted-foreground">{{ g.city }} · {{ g.phone }}</p>
                  </div>
                  <Badge variant="secondary">~{{ formatEur(g.cost) }}</Badge>
                </div>
              </div>
            </div>
          </div>

          <div v-if="itvStations.length > 0" class="mt-4 space-y-2">
            <div class="flex items-center gap-2">
              <MapPin class="h-5 w-5 text-muted-foreground" />
              <h3 class="font-semibold text-sm">ITV cercanas</h3>
            </div>
            <div class="space-y-1 text-xs text-muted-foreground">
              <div v-for="(s, i) in itvStations" :key="i">
                <span class="font-medium text-foreground">{{ s.name }}</span> — {{ s.address }}
              </div>
            </div>
          </div>

          <div v-if="market && market.aggregated.avg_price" class="mt-6 space-y-4">
            <Separator />
            <div class="flex items-center gap-2">
              <ArrowUpDown class="h-5 w-5 text-muted-foreground" />
              <h3 class="font-semibold text-sm">
                Comparación mercado ES ({{ market.aggregated.sample_size }} muestras, {{ market.aggregated.sources_count }} fuentes)
              </h3>
            </div>
            <div class="rounded-lg border p-4 text-sm space-y-2">
              <div class="flex justify-between">
                <span class="text-muted-foreground">Precio medio España</span>
                <span class="font-medium">{{ formatEur(market.aggregated.avg_price) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-muted-foreground">Precio DE + todos los costes</span>
                <span class="font-medium">{{ formatEur(result.summary.total_landed) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-muted-foreground">Rango España</span>
                <span>{{ formatEur(market.aggregated.min_price) }} — {{ formatEur(market.aggregated.max_price) }}</span>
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