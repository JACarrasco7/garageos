<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ArrowLeft, FileSearch, Plus, Trash2 } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'
import { askDocumentConsent, PHOTO_GUIDE } from '@/lib/documentCapture'
import { checkPhotoQuality, type PhotoQuality } from '@/lib/imageQuality'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

type DocType = 'ficha' | 'factura' | 'itv'

interface FieldDef {
  name: string
  label: string
  input?: 'date' | 'number' | 'decimal' | 'text' | 'select'
  options?: Record<string, string>
  maxlength?: number
}

interface FieldCheck {
  estado: 'ok' | 'dudoso' | 'no_valido'
  motivo?: string | null
  valor?: unknown
  opciones?: string[]
}

const props = defineProps<{
  vehicle: { id: number; brand: string; model: string; plate: string; vin: string | null }
  hasConsent: boolean
  documentReaderAvailable: boolean
}>()

const tipos: Record<DocType, string> = {
  ficha: 'Ficha técnica',
  factura: 'Factura de taller',
  itv: 'Informe ITV',
}

const groups: Record<DocType, { title: string; fields: FieldDef[] }[]> = {
  ficha: [
    {
      title: 'Identificación',
      fields: [
        { name: 'marca', label: 'Marca', maxlength: 50 },
        { name: 'modelo', label: 'Modelo', maxlength: 80 },
        { name: 'version', label: 'Versión', maxlength: 100 },
        { name: 'bastidor', label: 'Bastidor (VIN)', maxlength: 17 },
        { name: 'matricula', label: 'Matrícula', maxlength: 10 },
        { name: 'fecha_matriculacion', label: 'Primera matriculación', input: 'date' },
        { name: 'codigo_motor', label: 'Código de motor', maxlength: 30 },
      ],
    },
    {
      title: 'Motor',
      fields: [
        { name: 'cilindrada_cc', label: 'Cilindrada (cc)', input: 'number' },
        { name: 'cilindros', label: 'Cilindros', input: 'number' },
        { name: 'potencia_kw', label: 'Potencia (kW)', input: 'decimal' },
        { name: 'potencia_cv', label: 'Potencia (CV)', input: 'number' },
        { name: 'potencia_fiscal', label: 'Potencia fiscal (CVF)', input: 'decimal' },
        { name: 'par_nm', label: 'Par motor (Nm)', input: 'number' },
        { name: 'cambio', label: 'Cambio', input: 'select', options: { manual: 'Manual', automatico: 'Automático', cvt: 'CVT' } },
        { name: 'traccion', label: 'Tracción', input: 'select', options: { fwd: 'Delantera', rwd: 'Trasera', '4wd': '4x4', awd: 'Integral' } },
        { name: 'marchas', label: 'Marchas', input: 'number' },
        { name: 'puertas', label: 'Puertas', input: 'number' },
        { name: 'plazas', label: 'Plazas', input: 'number' },
        { name: 'homologacion', label: 'Homologación', maxlength: 60 },
      ],
    },
    {
      title: 'Pesos',
      fields: [
        { name: 'tara_kg', label: 'Tara (kg)', input: 'number' },
        { name: 'mma_kg', label: 'MMA (kg)', input: 'number' },
        { name: 'mma_eje_delantero_kg', label: 'MMA eje delantero (kg)', input: 'number' },
        { name: 'mma_eje_trasero_kg', label: 'MMA eje trasero (kg)', input: 'number' },
        { name: 'remolque_sin_freno_kg', label: 'Remolque sin freno (kg)', input: 'number' },
        { name: 'remolque_con_freno_kg', label: 'Remolque con freno (kg)', input: 'number' },
      ],
    },
    {
      title: 'Medidas',
      fields: [
        { name: 'largo_mm', label: 'Largo (mm)', input: 'number' },
        { name: 'ancho_mm', label: 'Ancho (mm)', input: 'number' },
        { name: 'alto_mm', label: 'Alto (mm)', input: 'number' },
        { name: 'batalla_mm', label: 'Batalla (mm)', input: 'number' },
        { name: 'via_delantera_mm', label: 'Vía delantera (mm)', input: 'number' },
        { name: 'via_trasera_mm', label: 'Vía trasera (mm)', input: 'number' },
      ],
    },
    {
      title: 'Neumáticos',
      fields: [
        { name: 'neumaticos_serie', label: 'Neumáticos de serie', maxlength: 120 },
        { name: 'neumaticos_alternativos', label: 'Neumáticos alternativos', maxlength: 120 },
      ],
    },
  ],
  factura: [
    {
      title: 'Factura',
      fields: [
        { name: 'fecha', label: 'Fecha', input: 'date' },
        { name: 'km', label: 'Kilómetros', input: 'number' },
        { name: 'taller', label: 'Taller', maxlength: 150 },
        { name: 'importe', label: 'Importe total (€)', input: 'decimal' },
      ],
    },
  ],
  itv: [
    {
      title: 'Inspección',
      fields: [
        { name: 'fecha', label: 'Fecha de la inspección', input: 'date' },
        { name: 'km', label: 'Kilómetros', input: 'number' },
        { name: 'estacion', label: 'Estación', maxlength: 150 },
        {
          name: 'resultado',
          label: 'Resultado',
          input: 'select',
          options: {
            favorable: 'Favorable',
            favorable_con_defectos_leves: 'Favorable con defectos leves',
            desfavorable: 'Desfavorable',
            negativa: 'Negativa',
          },
        },
        { name: 'proxima', label: 'Próxima inspección', input: 'date' },
      ],
    },
  ],
}

const emptyFields = (type: DocType): Record<string, string> =>
  Object.fromEntries(groups[type].flatMap((group) => group.fields.map((field) => [field.name, ''])))

const consent = ref(props.hasConsent)
const applyToVehicle = ref(true)
const tipo = ref<DocType>('ficha')
const file = ref<File | null>(null)
const fileBack = ref<File | null>(null)
const previewUrl = ref<string | null>(null)
const previewUrlBack = ref<string | null>(null)
const previewBroken = ref(false)
const previewBrokenBack = ref(false)
const checkingQuality = ref(false)
const quality = ref<PhotoQuality | null>(null)
const backQuality = ref<PhotoQuality | null>(null)
const useAnyway = ref(false)
const analyzing = ref(false)
const error = ref('')
const analyzed = ref(false)
const warnings = ref<string[]>([])
const fields = ref<Record<string, string>>(emptyFields('ficha'))
const lineas = ref<{ concepto: string; importe: string }[]>([])
const defectosLeves = ref('')
const defectosGraves = ref('')
const inspecciones = ref<{ fecha?: string | null; validez?: string | null; resultado?: string | null }[]>([])
const reformas = ref('')
const campos = ref<Record<string, FieldCheck>>({})
const confirmados = ref<Record<string, boolean>>({})
const touched = ref<Set<string>>(new Set())

const form = useForm({
  tipo: 'ficha',
  file: null as File | null,
  file_back: null as File | null,
  datos: '',
  confirmar: [] as string[],
  apply_to_vehicle: 1,
})

const isImage = computed(() => Boolean(file.value?.type.startsWith('image/')))
const isPdf = computed(() => file.value?.type === 'application/pdf' || Boolean(file.value?.name.toLowerCase().endsWith('.pdf')))
const qualityBlocked = computed(() => {
  if (!isImage.value || !quality.value) return false
  return !quality.value.ok && !useAnyway.value
})
const backQualityBlocked = computed(() => {
  if (!fileBack.value || !fileBack.value.type.startsWith('image/') || !backQuality.value) return false
  return !backQuality.value.ok && !useAnyway.value
})
const canAnalyze = computed(() =>
  Boolean(file.value) && !analyzing.value && !checkingQuality.value && !qualityBlocked.value && !backQualityBlocked.value && !form.processing,
)
const qualityBad = computed(() => Boolean(quality.value && !quality.value.ok))
const backQualityBad = computed(() => Boolean(backQuality.value && !backQuality.value.ok))

const jsonHeaders = () => ({
  Accept: 'application/json',
  'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
})

const releasePreview = () => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  if (previewUrlBack.value) URL.revokeObjectURL(previewUrlBack.value)
  previewUrl.value = null
  previewUrlBack.value = null
}

const resetResult = () => {
  analyzed.value = false
  warnings.value = []
  error.value = ''
  fields.value = emptyFields(tipo.value)
  lineas.value = []
  defectosLeves.value = ''
  defectosGraves.value = ''
  inspecciones.value = []
  reformas.value = ''
  campos.value = {}
  confirmados.value = {}
  touched.value = new Set()
  form.clearErrors()
}

const onFile = async (files: File[]) => {
  releasePreview()
  file.value = files[0] ?? null
  previewBroken.value = false
  quality.value = null
  useAnyway.value = false
  resetResult()

  if (file.value) {
    previewUrl.value = URL.createObjectURL(file.value)
    checkingQuality.value = true
    quality.value = await checkPhotoQuality(file.value)
    checkingQuality.value = false
  }
}

const onFileBack = async (files: File[]) => {
  if (previewUrlBack.value) URL.revokeObjectURL(previewUrlBack.value)
  fileBack.value = files[0] ?? null
  previewBrokenBack.value = false
  previewUrlBack.value = fileBack.value ? URL.createObjectURL(fileBack.value) : null
  backQuality.value = null
  useAnyway.value = false

  if (fileBack.value) {
    checkingQuality.value = true
    backQuality.value = await checkPhotoQuality(fileBack.value)
    checkingQuality.value = false
  }
}

watch(tipo, () => {
  if (analyzed.value || warnings.value.length || error.value) resetResult()
})

const markTouched = (name: string) => {
  touched.value.add(name)
  const check = campos.value[name]

  if (check?.estado === 'no_valido') {
    const next = { ...campos.value }
    delete next[name]
    campos.value = next
  } else if (check?.estado === 'dudoso') {
    confirmados.value = { ...confirmados.value, [name]: false }
  }
}

const chooseOption = (name: string, value: string) => {
  fields.value = { ...fields.value, [name]: value }
  touched.value.add(name)
  confirmados.value = { ...confirmados.value, [name]: true }
}

const fillFields = (datos: Record<string, unknown>) => {
  const next = { ...fields.value }

  for (const key of Object.keys(emptyFields(tipo.value))) {
    if (touched.value.has(key)) continue
    const value = datos[key]
    next[key] = value === null || value === undefined ? '' : String(value)
  }

  for (const key of Object.keys(campos.value)) {
    if (touched.value.has(key)) continue
    const opciones = campos.value[key]?.opciones
    if (Array.isArray(opciones) && opciones.length && key in next) next[key] = opciones[0]
  }

  fields.value = next
}

const applyResult = (payload: { datos?: Record<string, unknown>; avisos?: string[]; campos?: Record<string, FieldCheck> }) => {
  campos.value = payload?.campos && typeof payload.campos === 'object' ? payload.campos : {}
  confirmados.value = Object.fromEntries(Object.keys(campos.value).map((key) => [key, false]))
  fillFields(payload?.datos ?? {})
  warnings.value = Array.isArray(payload?.avisos) ? payload.avisos : []
  const datos = payload?.datos ?? {}

  if (tipo.value === 'factura' && Array.isArray(datos.lineas)) {
    lineas.value = (datos.lineas as { concepto?: string | null; importe?: number | string | null }[]).map((linea) => ({
      concepto: linea.concepto ?? '',
      importe: linea.importe === null || linea.importe === undefined ? '' : String(linea.importe),
    }))
  }

  if (tipo.value === 'itv' && Array.isArray(datos.defectos)) {
    const defectos = (datos.defectos as string[]).join('\n')
    const graves = ['desfavorable', 'negativa'].includes(String(datos.resultado ?? ''))
    defectosLeves.value = graves ? '' : defectos
    defectosGraves.value = graves ? defectos : ''
  }

  if (tipo.value === 'ficha') {
    inspecciones.value = Array.isArray(datos.inspecciones)
      ? (datos.inspecciones as { fecha?: string | null; validez?: string | null; resultado?: string | null }[])
      : []
    reformas.value = Array.isArray(datos.reformas) ? (datos.reformas as string[]).join('\n') : ''
  }

  analyzed.value = true
}

const requestAnalyze = async () => {
  if (!canAnalyze.value || !file.value) return

  if (!props.documentReaderAvailable) {
    error.value = 'El lector de documentos con IA no está disponible ahora mismo.'
    return
  }

  const consentResult = await askDocumentConsent(consent.value)

  if (consentResult === 'cancelled') return
  if (consentResult === 'error') {
    error.value = 'No se pudo guardar el permiso. Inténtalo de nuevo o rellena los datos a mano.'
    return
  }

  consent.value = true
  analyzing.value = true
  error.value = ''

  const body = new FormData()
  body.append('tipo', tipo.value)
  body.append('file', file.value)
  if (tipo.value === 'ficha' && fileBack.value) body.append('file_back', fileBack.value)

  try {
    const response = await fetch(route('documents.read.analyze', props.vehicle.id), {
      method: 'POST',
      credentials: 'include',
      headers: jsonHeaders(),
      body,
    })
    const payload = await response.json().catch(() => null)

    if (!response.ok) {
      const fileError = payload?.errors?.file
      const message = typeof fileError === 'string'
        ? fileError
        : Array.isArray(fileError)
          ? fileError[0]
          : typeof payload?.message === 'string'
            ? payload.message
            : ''
      error.value = message || 'No se pudo leer el documento. Prueba con otra foto o rellena los datos a mano.'
      analyzed.value = false
      return
    }

    applyResult(payload ?? {})
  } catch {
    error.value = 'No se pudo leer el documento. Comprueba tu conexión o rellena los datos a mano.'
    analyzed.value = false
  } finally {
    analyzing.value = false
  }
}

const addLinea = () => lineas.value.push({ concepto: '', importe: '' })
const removeLinea = (index: number) => lineas.value.splice(index, 1)

const fieldClass = (name: string) => {
  const estado = campos.value[name]?.estado
  if (estado === 'no_valido') return 'border-destructive bg-destructive/5'
  if (estado === 'dudoso') return 'border-amber-500 bg-amber-50/60'
  return ''
}

const hasBlocking = computed(() => {
  for (const [name, check] of Object.entries(campos.value)) {
    if (check.estado === 'no_valido') return true
    if (check.estado === 'dudoso' && !confirmados.value[name]) return true
  }
  return false
})

const buildDatos = (): Record<string, unknown> => {
  const datos: Record<string, unknown> = {}

  for (const [key, value] of Object.entries(fields.value)) {
    datos[key] = value === '' ? null : value
  }

  if (tipo.value === 'ficha') {
    datos.inspecciones = inspecciones.value
    datos.reformas = reformas.value.split('\n').map((item) => item.trim()).filter(Boolean)
  }

  if (tipo.value === 'factura') {
    datos.lineas = lineas.value
      .map((linea) => ({
        concepto: linea.concepto.trim() || null,
        importe: linea.importe === '' ? null : linea.importe,
      }))
      .filter((linea) => linea.concepto !== null || linea.importe !== null)
  }

  if (tipo.value === 'itv') {
    const leves = defectosLeves.value.split('\n').map((item) => item.trim()).filter(Boolean)
    const graves = defectosGraves.value.split('\n').map((item) => item.trim()).filter(Boolean)
    datos.defectos_leves = leves
    datos.defectos_graves = graves
    datos.defectos = [...leves, ...graves]
  }

  return datos
}

const save = () => {
  if (!file.value || !analyzed.value || hasBlocking.value) return

  form.tipo = tipo.value
  form.file = file.value
  form.file_back = tipo.value === 'ficha' ? fileBack.value : null
  form.datos = JSON.stringify(buildDatos())
  form.confirmar = Object.entries(confirmados.value).filter(([, value]) => value).map(([key]) => key)
  form.apply_to_vehicle = applyToVehicle.value ? 1 : 0
  form.post(route('documents.read.store', props.vehicle.id), {
    forceFormData: true,
    preserveScroll: true,
  })
}

onBeforeUnmount(releasePreview)
</script>

<template>
  <Head title="Leer documento con IA" />

  <WebLayout>
    <template #header>Leer documento · {{ vehicle.brand }} {{ vehicle.model }}</template>

    <div class="mx-auto max-w-6xl space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted-foreground">
          {{ vehicle.plate }}<template v-if="vehicle.vin"> · {{ vehicle.vin }}</template>
        </p>
        <Button as-child variant="ghost">
          <Link :href="route('documents.vehicle.index', vehicle.id)">
            <ArrowLeft class="mr-1 h-4 w-4" /> Volver a documentos
          </Link>
        </Button>
      </div>

      <PageCard title="1. Elige el documento">
        <div class="space-y-5">
          <div class="space-y-2">
            <Label for="tipo">Qué es</Label>
            <select id="tipo" v-model="tipo" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
              <option v-for="(label, value) in tipos" :key="value" :value="value">{{ label }}</option>
            </select>
            <p class="text-xs text-muted-foreground">
              ¿Tienes el permiso de circulación? No hace falta leerlo con IA: solo lo guardamos para que lo tengas.
            </p>
          </div>

          <div class="space-y-2 rounded-lg border border-border bg-muted/40 p-3 text-sm">
            <p class="font-medium">Antes de hacer la foto</p>
            <p class="text-muted-foreground">{{ PHOTO_GUIDE }}</p>
          </div>

          <div class="space-y-2">
            <Label>{{ tipo === 'ficha' ? 'Anverso (datos técnicos)' : 'Foto o PDF' }}</Label>
            <FileSourcePicker
              id="documento"
              accept="application/pdf,.pdf,image/jpeg,image/png,image/webp,image/heic,image/heif"
              @select="onFile"
            />
            <p v-if="file" class="break-all text-sm text-muted-foreground">{{ file.name }}</p>
            <p class="text-xs text-muted-foreground">
              Vale una foto (JPG, PNG, WEBP o HEIC) o un PDF, hasta 10 MB. Si el documento lleva tu nombre o dirección y no
              hacen falta, tápalo antes de leerlo.
            </p>
            <p v-if="checkingQuality" class="text-xs text-muted-foreground">Comprobando la calidad de la foto…</p>
            <div v-if="qualityBad && quality" class="space-y-2 rounded-lg border border-amber-500 bg-amber-50/60 p-3 text-sm">
              <p class="font-medium">La foto no se ve bien.</p>
              <p class="text-muted-foreground">
                <template v-if="!quality.resolutionOk">Tiene poca resolución ({{ quality.width }} × {{ quality.height }}). </template>
                <template v-if="!quality.sharpOk">Se ve borrosa o movida. </template>
                Repite la foto con buena luz, el documento plano y que se vean los cuatro bordes y el texto nítido.
              </p>
              <label class="flex items-center gap-2">
                <input v-model="useAnyway" type="checkbox" />
                Usarla igualmente
              </label>
            </div>
          </div>

          <div v-if="tipo === 'ficha'" class="space-y-2">
            <Label>Reverso (opcional: inspecciones y reformas)</Label>
            <FileSourcePicker
              id="documento-reverso"
              accept="image/jpeg,image/png,image/webp,image/heic,image/heif,application/pdf,.pdf"
              @select="onFileBack"
            />
            <p v-if="fileBack" class="break-all text-sm text-muted-foreground">{{ fileBack.name }}</p>
            <p v-if="backQualityBad && backQuality" class="text-xs text-destructive">
              El reverso también se ve borroso o con poca resolución. Puedes repetirlo o usarlo igualmente abajo.
            </p>
          </div>

          <div class="space-y-2 rounded-lg border border-border bg-muted/40 p-3 text-sm">
            <p>
              Antes de leer se envía el archivo a un servicio externo de IA: OpenRouter (su modelo gratuito puede conservar o usar lo
              enviado) y, si no responde, a DeepSeek (China). Tapa antes tu nombre y tu dirección si no hacen falta. La primera vez te
              pediremos que aceptes el aviso y guardaremos la fecha de aceptación.
            </p>
            <p class="text-xs text-muted-foreground">
              Después verás el original al lado de los datos leídos para revisarlos. No se guarda nada hasta que pulses
              «Guardar revisado».
            </p>
          </div>

          <p v-if="!documentReaderAvailable" class="text-sm text-destructive" role="alert">
            El lector de documentos con IA no está disponible ahora mismo.
          </p>

          <div class="flex flex-wrap items-center gap-3">
            <Button type="button" :disabled="!canAnalyze" @click="requestAnalyze">
              <FileSearch class="mr-1 h-4 w-4" />
              {{ analyzing ? 'Leyendo el documento…' : 'Leer con IA' }}
            </Button>
            <p v-if="error" class="text-sm text-destructive" role="alert">{{ error }}</p>
          </div>
        </div>
      </PageCard>

      <div v-if="analyzed" class="grid gap-6 lg:grid-cols-2">
        <PageCard title="Original">
          <div class="space-y-3">
            <div v-if="isImage && previewUrl" class="overflow-hidden rounded-lg border border-border bg-muted">
              <img
                v-if="!previewBroken"
                :src="previewUrl"
                :alt="`Original de ${file?.name ?? 'documento'}`"
                class="h-auto max-h-[70vh] w-full object-contain"
                @error="previewBroken = true"
              />
              <p v-else class="p-6 text-sm text-muted-foreground">
                Este navegador no puede mostrar la vista previa, pero el archivo original se guardará igualmente.
              </p>
            </div>
            <iframe
              v-else-if="isPdf && previewUrl"
              :src="previewUrl"
              :title="`Original de ${file?.name ?? 'documento'}`"
              class="h-[70vh] w-full rounded-lg border border-border"
            ></iframe>
            <p v-else class="p-6 text-sm text-muted-foreground">
              Vista previa no disponible. Se guardará el archivo original.
            </p>
            <div v-if="previewUrlBack && fileBack" class="overflow-hidden rounded-lg border border-border bg-muted">
              <img
                v-if="!previewBrokenBack"
                :src="previewUrlBack"
                :alt="`Reverso de ${fileBack.name}`"
                class="h-auto max-h-[50vh] w-full object-contain"
                @error="previewBrokenBack = true"
              />
              <p v-else class="p-4 text-sm text-muted-foreground">Vista previa del reverso no disponible.</p>
            </div>
          </div>
        </PageCard>

        <PageCard title="2. Revisa antes de guardar">
          <form class="space-y-6" @submit.prevent="save">
            <div v-if="warnings.length" class="space-y-2 rounded-lg border border-destructive/50 bg-destructive/10 p-3 text-sm">
              <p class="font-medium">Estos datos no coinciden con este coche:</p>
              <ul class="list-disc space-y-1 pl-5">
                <li v-for="warning in warnings" :key="warning">{{ warning }}</li>
              </ul>
              <p class="text-xs text-muted-foreground">
                Puedes guardar el documento, pero los datos de la ficha no se aplicarán al coche.
              </p>
            </div>

            <div class="space-y-2 text-xs text-muted-foreground">
              <p>Lo marcado en amarillo es dudoso: revísalo y confírmalo para poder guardar. Lo marcado en rojo no es válido: corrígelo o vacíalo.</p>
            </div>

            <div v-for="group in groups[tipo]" :key="group.title" class="space-y-3">
              <h3 class="text-sm font-semibold">{{ group.title }}</h3>
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div v-for="field in group.fields" :key="field.name" class="space-y-2">
                  <Label :for="`doc-${field.name}`">{{ field.label }}</Label>
                  <select
                    v-if="field.input === 'select'"
                    :id="`doc-${field.name}`"
                    v-model="fields[field.name]"
                    :class="['h-10 w-full rounded-md border border-input bg-background px-3 text-sm', fieldClass(field.name)]"
                    @change="markTouched(field.name)"
                  >
                    <option value="">Sin indicar</option>
                    <option v-for="(label, value) in field.options" :key="value" :value="value">{{ label }}</option>
                  </select>
                  <Input
                    v-else
                    :id="`doc-${field.name}`"
                    v-model="fields[field.name]"
                    type="text"
                    :inputmode="field.input === 'number' ? 'numeric' : field.input === 'decimal' ? 'decimal' : undefined"
                    :maxlength="field.maxlength"
                    :class="fieldClass(field.name)"
                    @input="markTouched(field.name)"
                  />
                  <template v-if="campos[field.name] && campos[field.name].estado !== 'ok'">
                    <p
                      class="text-xs"
                      :class="campos[field.name].estado === 'no_valido' ? 'text-destructive' : 'text-amber-700'"
                    >
                      {{ campos[field.name].motivo }}
                    </p>
                    <select
                      v-if="campos[field.name].opciones && campos[field.name].opciones.length > 1"
                      :value="fields[field.name]"
                      class="h-9 w-full rounded-md border border-amber-500 bg-background px-2 text-sm"
                      @change="chooseOption(field.name, ($event.target as HTMLSelectElement).value)"
                    >
                      <option v-for="option in campos[field.name].opciones" :key="option" :value="option">{{ option }}</option>
                    </select>
                    <label v-if="campos[field.name].estado === 'dudoso'" class="flex items-center gap-2 text-xs">
                      <input v-model="confirmados[field.name]" type="checkbox" />
                      Confirmo este valor
                    </label>
                  </template>
                </div>
              </div>
            </div>

            <div v-if="tipo === 'factura'" class="space-y-3">
              <h3 class="text-sm font-semibold">Líneas de la factura</h3>
              <div v-for="(linea, index) in lineas" :key="index" class="grid grid-cols-[1fr_7rem_auto] gap-2">
                <Input v-model="linea.concepto" placeholder="Concepto" maxlength="150" />
                <Input v-model="linea.importe" placeholder="Importe" inputmode="decimal" />
                <Button type="button" variant="ghost" size="sm" @click="removeLinea(index)" aria-label="Quitar línea">
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
              <Button type="button" variant="outline" size="sm" @click="addLinea">
                <Plus class="mr-1 h-4 w-4" /> Añadir línea
              </Button>
            </div>

            <div v-if="tipo === 'itv'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div class="space-y-2">
                <Label for="doc-defectos-leves">Defectos leves (uno por línea)</Label>
                <Textarea id="doc-defectos-leves" v-model="defectosLeves" rows="4" />
              </div>
              <div class="space-y-2">
                <Label for="doc-defectos-graves">Defectos graves (uno por línea)</Label>
                <Textarea id="doc-defectos-graves" v-model="defectosGraves" rows="4" />
              </div>
            </div>

            <div v-if="tipo === 'ficha' && inspecciones.length" class="space-y-3">
              <h3 class="text-sm font-semibold">Inspecciones del reverso</h3>
              <p class="text-xs text-muted-foreground">Revísalas: se apuntarán en el historial de ITV del coche.</p>
              <div v-for="(inspeccion, index) in inspecciones" :key="index" class="grid grid-cols-1 gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
                <div class="space-y-1">
                  <Label :for="`inspection-date-${index}`">Fecha</Label>
                  <Input :id="`inspection-date-${index}`" v-model="inspeccion.fecha" type="date" />
                </div>
                <div class="space-y-1">
                  <Label :for="`inspection-until-${index}`">Válida hasta</Label>
                  <Input :id="`inspection-until-${index}`" v-model="inspeccion.validez" type="date" />
                </div>
                <div class="space-y-1">
                  <Label :for="`inspection-result-${index}`">Resultado</Label>
                  <Input :id="`inspection-result-${index}`" v-model="inspeccion.resultado" maxlength="120" />
                </div>
                <Button type="button" variant="ghost" size="sm" :aria-label="`Quitar inspección ${index + 1}`" @click="inspecciones.splice(index, 1)">
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
            </div>

            <div v-if="tipo === 'ficha'" class="space-y-2">
              <Label for="doc-reformas">Reformas del reverso (una por línea)</Label>
              <Textarea id="doc-reformas" v-model="reformas" rows="3" />
            </div>

            <label v-if="tipo === 'ficha' && !warnings.length" class="flex items-center gap-2 text-sm">
              <input v-model="applyToVehicle" type="checkbox" />
              Aplicar estos datos a la ficha técnica del coche
            </label>

            <p v-if="form.errors.file" class="text-sm text-destructive">{{ form.errors.file }}</p>
            <p v-if="form.errors.datos" class="text-sm text-destructive">{{ form.errors.datos }}</p>
            <p v-if="form.errors.tipo" class="text-sm text-destructive">{{ form.errors.tipo }}</p>
            <p v-for="(messages, key) in form.errors" :key="`err-${key}`" class="text-sm text-destructive">
              <template v-if="!['file', 'datos', 'tipo'].includes(String(key))">{{ messages }}</template>
            </p>

            <div class="flex flex-wrap items-center justify-end gap-3">
              <p class="mr-auto text-xs text-muted-foreground">
                El original se guardará en tu espacio privado solo al pulsar guardar.
              </p>
              <Button type="submit" :disabled="form.processing || hasBlocking">
                {{ form.processing ? 'Guardando…' : 'Guardar revisado' }}
              </Button>
            </div>
          </form>
        </PageCard>
      </div>
    </div>
  </WebLayout>
</template>
