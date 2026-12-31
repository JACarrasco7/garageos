<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import { Camera, FileSearch, ListChecks, PencilLine } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import VehicleForm from '@/Components/VehicleForm.vue'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'
import { askDocumentConsent, mapFichaToVehicle, PHOTO_GUIDE } from '@/lib/documentCapture'
import { checkPhotoQuality, type PhotoQuality } from '@/lib/imageQuality'
import { Button } from '@/Components/ui/button'

interface FieldCheck {
  estado: 'ok' | 'dudoso' | 'no_valido'
  motivo?: string | null
  valor?: unknown
  opciones?: string[]
}

const props = defineProps<{
  garages: { id: number; name: string }[]
  lookupEnabled?: boolean
  hasConsent?: boolean
  documentReaderAvailable?: boolean
}>()

const mode = ref<'foto' | 'buscar' | 'mano'>(
  props.documentReaderAvailable ? 'foto' : props.lookupEnabled ? 'buscar' : 'mano',
)
const consent = ref(Boolean(props.hasConsent))
const file = ref<File | null>(null)
const fileBack = ref<File | null>(null)
const quality = ref<PhotoQuality | null>(null)
const backQuality = ref<PhotoQuality | null>(null)
const useAnyway = ref(false)
const checkingQuality = ref(false)
const analyzing = ref(false)
const error = ref('')
const readOk = ref(false)
const prefill = ref<Record<string, string> | null>(null)
const checks = ref<Record<string, FieldCheck>>({})
const confirmed = ref<Record<string, boolean>>({})

const fieldLabels: Record<string, string> = {
  bastidor: 'Bastidor',
  matricula: 'Matrícula',
  homologacion: 'Homologación',
  tara_kg: 'Tara',
  mma_kg: 'MMA',
  potencia_kw: 'Potencia (kW)',
  potencia_cv: 'Potencia (CV)',
  cilindrada_cc: 'Cilindrada',
  plazas: 'Plazas',
  largo_mm: 'Largo',
  ancho_mm: 'Ancho',
  alto_mm: 'Alto',
  batalla_mm: 'Batalla',
  fecha_matriculacion: 'Fecha de matriculación',
}

const qualityBlocked = computed(() => Boolean(file.value?.type.startsWith('image/') && quality.value && !quality.value.ok && !useAnyway.value))
const backQualityBlocked = computed(() =>
  Boolean(fileBack.value?.type.startsWith('image/') && backQuality.value && !backQuality.value.ok && !useAnyway.value),
)
const canRead = computed(() =>
  Boolean(file.value) && !analyzing.value && !checkingQuality.value && !qualityBlocked.value && !backQualityBlocked.value,
)
const qualityBad = computed(() => Boolean(quality.value && !quality.value.ok))
const backQualityBad = computed(() => Boolean(backQuality.value && !backQuality.value.ok))
const issueEntries = computed(() =>
  Object.entries(checks.value).filter(([, check]) => check.estado !== 'ok'),
)
const confirmedFields = computed(() =>
  Object.entries(confirmed.value).filter(([key, value]) => value && checks.value[key]?.estado === 'dudoso').map(([key]) => key),
)

const jsonHeaders = () => ({
  Accept: 'application/json',
  'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
})

const onFile = async (files: File[]) => {
  file.value = files[0] ?? null
  quality.value = null
  useAnyway.value = false
  error.value = ''

  if (file.value) {
    checkingQuality.value = true
    quality.value = await checkPhotoQuality(file.value)
    checkingQuality.value = false
  }
}

const onFileBack = async (files: File[]) => {
  fileBack.value = files[0] ?? null
  backQuality.value = null
  useAnyway.value = false

  if (fileBack.value) {
    checkingQuality.value = true
    backQuality.value = await checkPhotoQuality(fileBack.value)
    checkingQuality.value = false
  }
}

const readFicha = async () => {
  if (!canRead.value || !file.value) return

  if (!props.documentReaderAvailable) {
    error.value = 'El lector de documentos con IA no está disponible ahora mismo. Puedes rellenar los datos a mano.'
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
  body.append('tipo', 'ficha')
  body.append('file', file.value)
  if (fileBack.value) body.append('file_back', fileBack.value)

  try {
    const response = await fetch(route('documents.car.analyze'), {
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
      error.value = message || 'No se pudo leer la ficha. Prueba con otra foto o rellena los datos a mano.'
      readOk.value = false
      return
    }

    const datos = (payload?.datos ?? {}) as Record<string, unknown>
    checks.value = (payload?.campos ?? {}) as Record<string, FieldCheck>
    confirmed.value = Object.fromEntries(Object.keys(checks.value).map((key) => [key, false]))
    prefill.value = mapFichaToVehicle(datos)
    readOk.value = true
  } catch {
    error.value = 'No se pudo leer la ficha. Comprueba tu conexión o rellena los datos a mano.'
    readOk.value = false
  } finally {
    analyzing.value = false
  }
}

const focusPlate = () => {
  const input = document.getElementById('plate')
  input?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  input?.focus()
}

const options = computed(() => {
  const available = [
    ...(props.documentReaderAvailable
      ? [{ id: 'foto' as const, title: 'Foto de la ficha técnica', hint: 'Opción principal: leemos la ficha y rellenas lo que falte.', icon: Camera }]
      : []),
    { id: 'buscar' as const, title: 'Buscar por matrícula o bastidor', hint: 'Traemos los datos del coche de la consulta externa.', icon: FileSearch },
    { id: 'mano' as const, title: 'Rellenar a mano', hint: 'Escribe los datos tú mismo.', icon: PencilLine },
  ]

  return available.map((option, index) => ({ ...option, title: `${index + 1}. ${option.title}` }))
})
</script>

<template>
  <Head title="Añadir un coche" />

  <WebLayout>
    <template #header>Añadir un coche</template>

    <div class="mx-auto max-w-2xl space-y-6">
      <PageCard title="¿Cómo quieres empezar?">
        <div class="space-y-4">
          <div class="grid gap-2" :class="options.length === 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2'">
            <button
              v-for="option in options"
              :key="option.id"
              type="button"
              class="flex flex-col items-start gap-1 rounded-lg border p-3 text-left text-sm transition-colors"
              :class="mode === option.id ? 'border-primary bg-primary/5' : 'border-border hover:bg-muted/40'"
              @click="mode = option.id"
            >
              <component :is="option.icon" class="h-4 w-4" />
              <span class="font-medium">{{ option.title }}</span>
              <span class="text-xs text-muted-foreground">{{ option.hint }}</span>
            </button>
          </div>

          <div v-if="mode === 'foto' && documentReaderAvailable" class="space-y-4 rounded-lg border border-border p-4">
            <div class="space-y-1 text-sm">
              <p class="font-medium">Antes de hacer la foto</p>
              <p class="text-muted-foreground">{{ PHOTO_GUIDE }}</p>
            </div>

            <div class="space-y-3">
              <div class="space-y-2">
                <p class="text-sm font-medium">Anverso (datos técnicos)</p>
                <FileSourcePicker
                  accept="image/jpeg,image/png,image/webp,image/heic,image/heif,application/pdf,.pdf"
                  @select="onFile"
                />
                <p v-if="file" class="break-all text-xs text-muted-foreground">{{ file.name }}</p>
                <p v-if="checkingQuality" class="text-xs text-muted-foreground">Comprobando la calidad de la foto…</p>
                <div v-if="qualityBad && quality" class="space-y-2 rounded-lg border border-amber-500 bg-amber-50/60 p-3 text-sm">
                  <p class="font-medium">La foto no se ve bien.</p>
                  <p class="text-muted-foreground">
                    <template v-if="!quality.resolutionOk">Tiene poca resolución ({{ quality.width }} × {{ quality.height }}). </template>
                    <template v-if="!quality.sharpOk">Se ve borrosa o movida. </template>
                    Repite la foto con buena luz, la ficha plana y que se vean los bordes y el texto nítido.
                  </p>
                  <label class="flex items-center gap-2">
                    <input v-model="useAnyway" type="checkbox" />
                    Usarla igualmente
                  </label>
                </div>
              </div>

              <div class="space-y-2">
                <p class="text-sm font-medium">Reverso (opcional: inspecciones y reformas)</p>
                <FileSourcePicker
                  accept="image/jpeg,image/png,image/webp,image/heic,image/heif,application/pdf,.pdf"
                  @select="onFileBack"
                />
                <p v-if="fileBack" class="break-all text-xs text-muted-foreground">{{ fileBack.name }}</p>
                <p v-if="backQualityBad && backQuality" class="text-xs text-destructive">
                  El reverso también se ve borroso o con poca resolución.
                </p>
              </div>

              <p class="rounded-lg border border-border bg-muted/40 p-3 text-xs text-muted-foreground">
                Al leer, la ficha se envía a OpenRouter (su modelo gratuito puede conservar o usar lo enviado) y, si no responde, a
                DeepSeek (China). Tapa antes tu nombre y tu dirección si no hacen falta.
              </p>

              <div class="flex flex-wrap items-center gap-3">
                <Button type="button" :disabled="!canRead" @click="readFicha">
                  <Camera class="mr-1 h-4 w-4" />
                  {{ analyzing ? 'Leyendo la ficha…' : 'Leer ficha con IA' }}
                </Button>
                <p v-if="error" class="text-sm text-destructive" role="alert">{{ error }}</p>
              </div>

              <div v-if="readOk" class="space-y-3 rounded-lg border border-border bg-muted/30 p-3 text-sm">
                <p class="font-medium">Datos leídos. Revisa el formulario y completa lo que falte antes de guardar.</p>
                <div v-if="issueEntries.length" class="space-y-2">
                  <p class="text-xs font-medium">Comprobaciones:</p>
                  <ul class="space-y-2">
                    <li v-for="[key, check] in issueEntries" :key="key" class="text-xs">
                      <span :class="check.estado === 'no_valido' ? 'text-destructive' : 'text-amber-700'">
                        <strong>{{ fieldLabels[key] ?? key }}:</strong> {{ check.motivo }}
                      </span>
                      <label v-if="check.estado === 'dudoso'" class="ml-2 inline-flex items-center gap-1">
                        <input v-model="confirmed[key]" type="checkbox" /> Confirmar
                      </label>
                      <span v-else class="ml-2 text-muted-foreground">Corrígelo o vacíalo en el formulario.</span>
                    </li>
                  </ul>
                </div>
                <p v-else class="text-xs text-muted-foreground">Todos los campos comprobados están bien.</p>
              </div>
            </div>
          </div>

          <div v-else-if="mode === 'buscar'" class="space-y-3 rounded-lg border border-border p-4 text-sm">
            <p v-if="lookupEnabled">
              Escribe la matrícula o el bastidor en el formulario y pulsa «Rellenar datos». Si la consulta falla, puedes rellenar el
              resto a mano.
            </p>
            <p v-else class="text-muted-foreground">La búsqueda por matrícula o bastidor no está disponible ahora mismo. Rellena los datos a mano.</p>
            <Button v-if="lookupEnabled" type="button" variant="outline" @click="focusPlate">
              <FileSearch class="mr-1 h-4 w-4" /> Ir a la matrícula
            </Button>
          </div>

          <div v-else class="space-y-2 rounded-lg border border-border p-4 text-sm">
            <p>Rellena los datos a mano en el formulario. Puedes cambiar cualquier cosa antes de guardar.</p>
            <p class="text-xs text-muted-foreground">Si antes lees la ficha o buscas por matrícula, lo que ya hayas escrito no se pierde.</p>
          </div>

          <p class="flex items-center gap-2 text-xs text-muted-foreground">
            <ListChecks class="h-4 w-4" /> Al guardar verás la revisión «¿Es este tu coche?».
          </p>
        </div>
      </PageCard>

      <PageCard title="Datos del coche">
        <VehicleForm
          :garages="garages"
          :lookup-enabled="lookupEnabled"
          :prefill="prefill"
          :confirmed-fields="confirmedFields"
          :cancel-url="route('vehicles.index')"
        />
      </PageCard>
    </div>
  </WebLayout>
</template>
