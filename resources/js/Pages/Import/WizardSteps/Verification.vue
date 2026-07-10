<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Alert, AlertDescription, AlertTitle } from '@/Components/ui/alert'
import { Badge } from '@/Components/ui/badge'
import { Progress } from '@/Components/ui/progress'
import { Search, FileText, CheckCircle2, AlertCircle, Upload, Shield, Camera, Info } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  discoveryData?: {
    vin: string
    brand?: string
    model?: string
    year?: string
    source_link: string
    initial_price_eur: string
  }
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed', 'verification-certified'])

const form = useForm({
  vin: props.discoveryData?.vin || '',
  brand: props.discoveryData?.brand || '',
  model: props.discoveryData?.model || '',
  year: props.discoveryData?.year || '',
  engine_cc: '',
  power_kw: '',
  co2_emissions: '',
  fuel_type: '',
  transmission: '',
  odometer_km: '',
  has_coc: false,
  coc_file: null as File | null,
  technical_data_file: null as File | null,
  original_itv_file: null as File | null,
  photos_detailed: [] as File[],
  inspection_date: '',
  inspection_notes: '',
  verification_status: 'PENDING',
})

const photosInput = ref<HTMLInputElement | null>(null)

const getObjectUrl = (file: File) => URL.createObjectURL(file)

const uploading = ref(false)
const decoding = ref(false)
const autoDecoded = ref(false)

const fuelTypes = [
  { id: 'diesel', name: 'Diésel' },
  { id: 'petrol', name: 'Gasolina' },
  { id: 'hybrid', name: 'Híbrido' },
  { id: 'electric', name: 'Eléctrico' },
  { id: 'plugin_hybrid', name: 'Híbrido enchufable' },
]

const transmissionTypes = [
  { id: 'manual', name: 'Manual' },
  { id: 'automatic', name: 'Automático' },
  { id: 'dsg', name: 'DSG / Dual Clutch' },
  { id: 'cvt', name: 'CVT' },
]

const documentTypes = [
  { key: 'coc_file', label: 'Certificado de Conformidad (CoC)', required: true, description: 'Emite el fabricante, contiene datos técnicos homologados UE' },
  { key: 'technical_data_file', label: 'Ficha técnica alemana (Fahrzeugbrief)', required: true, description: 'Documento oficial del Kraftfahrt-Bundesamt' },
  { key: 'original_itv_file', label: 'Tarjeta ITV original (TÜV, DEKRA)', required: true, description: 'Certificado de inspección vigente' },
]

const verificationScore = computed(() => {
  let score = 0
  if (form.vin && form.vin.length === 17) score += 10
  if (form.brand && form.model) score += 10
  if (form.year) score += 5
  if (form.engine_cc) score += 5
  if (form.power_kw) score += 5
  if (form.co2_emissions) score += 5
  if (form.fuel_type) score += 5
  if (form.transmission) score += 5
  if (form.odometer_km) score += 5
  if (form.has_coc) score += 10
  if (form.coc_file) score += 15
  if (form.technical_data_file) score += 15
  if (form.original_itv_file) score += 10
  if (form.photos_detailed.length >= 4) score += 10
  if (form.inspection_notes) score += 5
  return score
})

const verificationStatus = computed(() => {
  const score = verificationScore.value
  if (score >= 80) return { status: 'EXCELLENT', text: 'Excelente', color: 'bg-green-600', icon: 'CheckCircle2' }
  if (score >= 60) return { status: 'GOOD', text: 'Bueno', color: 'bg-blue-600', icon: 'CheckCircle2' }
  if (score >= 40) return { status: 'ACCEPTABLE', text: 'Aceptable', color: 'bg-amber-600', icon: 'AlertCircle' }
  return { status: 'INCOMPLETE', text: 'Incompleto', color: 'bg-red-600', icon: 'AlertCircle' }
})

const allRequiredDocsUploaded = computed(() => {
  return documentTypes.filter(doc => doc.required).every(doc => form[doc.key] !== null)
})

const canRequestCertification = computed(() => {
  return allRequiredDocsUploaded.value &&
         form.vin.length === 17 &&
         form.brand &&
         form.model &&
         verificationScore.value >= 60
})

const requiredFields = computed(() => {
  return [
    { name: 'VIN (17 caracteres)', value: form.vin && form.vin.length === 17 },
    { name: 'Marca', value: !!form.brand },
    { name: 'Modelo', value: !!form.model },
    { name: 'Kilometraje', value: !!form.odometer_km },
  ]
})

const requiredDocuments = computed(() => {
  return documentTypes.filter(doc => doc.required)
})

const decodeVin = async () => {
  if (!form.vin || form.vin.length !== 17) return

  decoding.value = true
  try {
    const response = await fetch(route('vin.decode'), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify({ vin: form.vin }),
    })

    const data = await response.json()
    if (data.success) {
      form.brand = data.data.make || form.brand
      form.model = data.data.model || form.model
      form.year = data.data.year?.toString() || form.year
      form.engine_cc = data.data.engine_cc?.toString() || ''
      form.power_kw = data.data.power_kw?.toString() || ''
      form.co2_emissions = data.data.co2_emissions?.toString() || ''
      form.fuel_type = data.data.fuel_type || ''
      autoDecoded.value = true
    }
  } catch (e) {
    console.error('Error decoding VIN:', e)
  } finally {
    decoding.value = false
  }
}

const handleFileUpload = (field: string, event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files && input.files[0]) {
    form[field] = input.files[0]
  }
}

const handlePhotosUpload = (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files) {
    const files = Array.from(input.files)
    form.photos_detailed = [...form.photos_detailed, ...files].slice(0, 10)
  }
}

const removePhoto = (index: number) => {
  form.photos_detailed = form.photos_detailed.filter((_, i) => i !== index)
}

const requestCertification = () => {
  uploading.value = true
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key === 'photos_detailed') {
      form.photos_detailed.forEach((file, index) => {
        formData.append(`photos_detailed[${index}]`, file)
      })
    } else if (key.includes('_file') && form[key] instanceof File) {
      formData.append(key, form[key])
    } else if (form[key]) {
      formData.append(key, form[key])
    }
  })

  formData.append('step', 'verification')
  formData.append('action', 'request_certification')

  form.post(`/imports/${props.importId}/verification`, {
    forceFormData: true,
    onSuccess: () => {
      uploading.value = false
      emit('verification-certified', {
        vin: form.vin,
        score: verificationScore.value,
        status: verificationStatus.value.status
      })
    },
    onError: () => {
      uploading.value = false
    }
  })
}

const saveProgress = () => {
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key === 'photos_detailed') {
      form.photos_detailed.forEach((file, index) => {
        formData.append(`photos_detailed[${index}]`, file)
      })
    } else if (key.includes('_file') && form[key] instanceof File) {
      formData.append(key, form[key])
    } else if (form[key]) {
      formData.append(key, form[key])
    }
  })

  formData.append('step', 'verification')
  formData.append('action', 'save_progress')

  form.post(`/imports/${props.importId}/verification`, {
    forceFormData: true,
    preserveScroll: true
  })
}

onMounted(() => {
  if (form.vin && !autoDecoded.value) {
    decodeVin()
  }
})
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex items-start justify-between">
      <div>
        <h2 class="text-2xl font-bold text-foreground">Verificación del Vehículo</h2>
        <p class="text-sm text-muted-foreground mt-1">
          Sube los documentos y genera el informe certificado antes de aprobar la compra
        </p>
      </div>
      <div class="flex items-center gap-3">
        <div class="text-right">
          <p class="text-xs text-muted-foreground">Puntuación de verificación</p>
          <p class="text-2xl font-bold" :class="verificationStatus.text.includes('Excelente') ? 'text-green-600' : 'text-foreground'">
            {{ verificationScore }} / 100
          </p>
        </div>
        <div :class="`${verificationStatus.color} text-white px-3 py-1 rounded-full text-sm flex items-center gap-1`">
          <Shield class="h-4 w-4" />
          {{ verificationStatus.text }}
        </div>
      </div>
    </div>

    <!-- Progress Bar -->
    <div class="space-y-2">
      <Progress :value="verificationScore" class="h-2" />
      <p class="text-xs text-muted-foreground text-right">
        {{ verificationScore >= 60 ? '✓ Mínimo requerido para certificar' : '○ Necesitas 60+ puntos para certificar' }}
      </p>
    </div>

    <!-- Discovery Data Alert -->
    <Alert v-if="discoveryData" class="bg-blue-50 border-blue-200 dark:bg-blue-950 dark:border-blue-800">
      <Info class="h-4 w-4 text-blue-600 dark:text-blue-400" />
      <AlertTitle class="text-blue-900 dark:text-blue-100">Datos del vehículo encontrado</AlertTitle>
      <AlertDescription class="text-blue-800 dark:text-blue-200">
        VIN: {{ discoveryData.vin }} •
        Precio DE: {{ discoveryData.initial_price_eur }}€
      </AlertDescription>
    </Alert>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left Column -->
      <div class="space-y-6">
        <!-- Technical Data Card -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Search class="h-5 w-5" />
              Datos Técnicos
            </CardTitle>
            <CardDescription>
              Introduce los datos del vehículo o decodifica el VIN automáticamente
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <div class="flex items-center gap-2">
                <Label for="vin">VIN <span class="text-red-500">*</span></Label>
                <Button
                  v-if="form.vin && !autoDecoded"
                  variant="ghost"
                  size="sm"
                  class="h-6 text-xs"
                  :disabled="decoding"
                  @click="decodeVin"
                >
                  {{ decoding ? 'Decodificando...' : '🔍 Autocompletar' }}
                </Button>
                <Badge v-if="autoDecoded" variant="secondary" class="text-xs">
                  ✓ Autocompletado
                </Badge>
              </div>
              <Input
                id="vin"
                v-model="form.vin"
                placeholder="WBA12345678901234"
                maxlength="17"
                :class="{ 'border-green-500': form.vin.length === 17 }"
                @blur="decodeVin"
              />
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="brand">Marca <span class="text-red-500">*</span></Label>
                <Input id="brand" v-model="form.brand" placeholder="BMW" />
              </div>
              <div class="space-y-2">
                <Label for="model">Modelo <span class="text-red-500">*</span></Label>
                <Input id="model" v-model="form.model" placeholder="320d" />
              </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
              <div class="space-y-2">
                <Label for="year">Año</Label>
                <Input id="year" v-model="form.year" type="number" placeholder="2019" />
              </div>
              <div class="space-y-2">
                <Label for="engine_cc">Cilindrada (cc)</Label>
                <Input id="engine_cc" v-model="form.engine_cc" type="number" placeholder="1995" />
              </div>
              <div class="space-y-2">
                <Label for="power_kw">Potencia (kW)</Label>
                <Input id="power_kw" v-model="form.power_kw" type="number" placeholder="140" />
              </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
              <div class="space-y-2">
                <Label for="co2_emissions">CO₂ (g/km)</Label>
                <Input id="co2_emissions" v-model="form.co2_emissions" type="number" placeholder="115" />
              </div>
              <div class="space-y-2">
                <Label for="fuel_type">Combustible</Label>
                <select
                  id="fuel_type"
                  v-model="form.fuel_type"
                  class="w-full px-3 py-2 border border-input rounded-md bg-background"
                >
                  <option value="">Seleccionar</option>
                  <option v-for="type in fuelTypes" :key="type.id" :value="type.id">
                    {{ type.name }}
                  </option>
                </select>
              </div>
              <div class="space-y-2">
                <Label for="transmission">Transmisión</Label>
                <select
                  id="transmission"
                  v-model="form.transmission"
                  class="w-full px-3 py-2 border border-input rounded-md bg-background"
                >
                  <option value="">Seleccionar</option>
                  <option v-for="type in transmissionTypes" :key="type.id" :value="type.id">
                    {{ type.name }}
                  </option>
                </select>
              </div>
            </div>

            <div class="space-y-2">
              <Label for="odometer_km">Kilometraje (km) <span class="text-red-500">*</span></Label>
              <Input id="odometer_km" v-model="form.odometer_km" type="number" placeholder="85000" />
            </div>

            <div class="flex items-center gap-2 p-3 bg-amber-50 dark:bg-amber-950 rounded-lg border border-amber-200 dark:border-amber-800">
              <AlertCircle class="h-5 w-5 text-amber-600 dark:text-amber-400" />
              <p class="text-sm text-amber-900 dark:text-amber-100">
                El CO₂ es crítico para calcular el IEDMT. Si no hay CoC, este valor debe ser exacto.
              </p>
            </div>
          </CardContent>
        </Card>

        <!-- Documents Card -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <FileText class="h-5 w-5" />
              Documentos Oficiales
            </CardTitle>
            <CardDescription>
              Sube los documentos originales del vehículo
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center gap-2 p-3 bg-blue-50 dark:bg-blue-950 rounded-lg border border-blue-200 dark:border-blue-800">
              <CheckCircle2 class="h-5 w-5 text-blue-600 dark:text-blue-400" />
              <div>
                <p class="font-medium text-blue-900 dark:text-blue-100">Tiene Certificado de Conformidad (CoC)</p>
                <p class="text-xs text-blue-800 dark:text-blue-200 mt-1">
                  Si hay CoC, no se necesita homologación. Esto reduce costes y tiempo.
                </p>
              </div>
            </div>

            <div class="space-y-2">
              <Label>Documentos requeridos</Label>
              <div class="space-y-3">
                <div
                  v-for="doc in requiredDocuments"
                  :key="doc.key"
                  class="border border-border rounded-lg p-4"
                  :class="{ 'border-green-500 bg-green-50 dark:bg-green-950': form[doc.key] }"
                >
                  <div class="flex items-start justify-between mb-2">
                    <div class="flex items-center gap-2">
                      <CheckCircle2
                        :class="form[doc.key] ? 'text-green-600' : 'text-muted-foreground'"
                        class="h-4 w-4"
                      />
                      <span class="font-medium">{{ doc.label }}</span>
                      <Badge v-if="doc.required" variant="destructive" class="text-xs">Obligatorio</Badge>
                    </div>
                  </div>
                  <p class="text-xs text-muted-foreground mb-3">{{ doc.description }}</p>
                  <input
                    type="file"
                    :id="doc.key"
                    class="block w-full text-sm text-slate-500
                      file:mr-4 file:py-2 file:px-4
                      file:rounded-full file:border-0
                      file:text-sm file:font-semibold
                      file:bg-blue-50 file:text-blue-700
                      hover:file:bg-blue-100"
                    accept=".pdf,.jpg,.jpeg,.png"
                    @change="handleFileUpload(doc.key, $event)"
                  />
                  <p v-if="form[doc.key]" class="text-xs text-green-600 mt-2">
                    ✓ {{ (form[doc.key] as File).name }}
                  </p>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Right Column -->
      <div class="space-y-6">
        <!-- Photos Card -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Camera class="h-5 w-5" />
              Fotos Detalladas
            </CardTitle>
            <CardDescription>
              Mínimo 4 fotos (motor, chasis, neumáticos, detalles)
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div
              class="border-2 border-dashed border-muted-foreground/25 rounded-lg p-6 text-center hover:border-primary/50 transition-colors cursor-pointer"
              @click="(photosInput as any)?.click()"
            >
              <Upload class="h-10 w-10 mx-auto text-muted-foreground mb-2" />
              <p class="text-sm font-medium text-foreground">Haz clic para subir fotos</p>
              <p class="text-xs text-muted-foreground mt-1">Motor, chasis, neumáticos, golpes, óxido</p>
            </div>
            <input
              ref="photosInput"
              type="file"
              multiple
              accept="image/*"
              class="hidden"
              @change="handlePhotosUpload"
            />

            <div v-if="form.photos_detailed.length > 0" class="grid grid-cols-2 gap-3">
              <div
                v-for="(photo, index) in form.photos_detailed"
                :key="index"
                class="relative group aspect-video bg-muted rounded-lg overflow-hidden"
              >
                <img
                  :src="getObjectUrl(photo)"
                  alt="Foto detalle"
                  class="w-full h-full object-cover"
                />
                <button
                  class="absolute top-2 right-2 p-1 bg-red-600 text-white rounded-full opacity-0 group-hover:opacity-100 transition-opacity"
                  @click="removePhoto(index)"
                >
                  <CheckCircle2 class="h-4 w-4" />
                </button>
              </div>
            </div>

            <div class="flex items-center justify-between text-sm">
              <span :class="form.photos_detailed.length >= 4 ? 'text-green-600' : 'text-muted-foreground'">
                {{ form.photos_detailed.length >= 4 ? '✓' : '○' }} Fotos completadas
              </span>
              <span class="text-muted-foreground">
                {{ form.photos_detailed.length }} fotos
              </span>
            </div>
          </CardContent>
        </Card>

        <!-- Inspection Notes Card -->
        <Card>
          <CardHeader>
            <CardTitle>Notas de Inspección</CardTitle>
            <CardDescription>
              Observaciones del importador sobre el estado del vehículo
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label for="inspection_date">Fecha de inspección</Label>
              <Input
                id="inspection_date"
                v-model="form.inspection_date"
                type="date"
              />
            </div>

            <div class="space-y-2">
              <Label for="inspection_notes">Notas detalladas</Label>
              <Textarea
                id="inspection_notes"
                v-model="form.inspection_notes"
                rows="5"
                placeholder="Describe el estado del vehículo: golpes, óxido, mecánica, neumáticos, interior, etc."
              />
            </div>
          </CardContent>
        </Card>

        <!-- Summary Card -->
        <Card :class="canRequestCertification ? 'border-green-200 bg-green-50 dark:bg-green-950' : ''">
          <CardContent class="pt-6 space-y-4">
            <h3 class="font-semibold">Resumen de Validación</h3>

            <div class="space-y-2">
              <p class="text-sm font-medium">Campos requeridos:</p>
              <div class="space-y-1">
                <div v-for="field in requiredFields" :key="field.name" class="flex items-center gap-2 text-sm">
                  <CheckCircle2
                    :class="field.value ? 'text-green-600' : 'text-muted-foreground'"
                    class="h-4 w-4"
                  />
                  <span :class="field.value ? 'text-foreground' : 'text-muted-foreground'">
                    {{ field.name }}
                  </span>
                </div>
              </div>
            </div>

            <div class="space-y-2">
              <p class="text-sm font-medium">Documentos:</p>
              <div v-for="doc in requiredDocuments" :key="doc.key" class="flex items-center gap-2 text-sm">
                <CheckCircle2
                  :class="form[doc.key] ? 'text-green-600' : 'text-muted-foreground'"
                  class="h-4 w-4"
                />
                <span :class="form[doc.key] ? 'text-foreground' : 'text-muted-foreground'">
                  {{ doc.label }}
                </span>
              </div>
            </div>

            <div class="space-y-2">
              <p class="text-sm font-medium">Puntuación:</p>
              <div class="flex items-center gap-2">
                <Progress :value="verificationScore" class="flex-1 h-2" />
                <span class="text-sm font-medium">{{ verificationScore }}/100</span>
              </div>
            </div>

            <div class="flex gap-2">
              <Button
                variant="outline"
                class="flex-1"
                :disabled="uploading"
                @click="saveProgress"
              >
                Guardar progreso
              </Button>
              <Button
                class="flex-1"
                :disabled="!canRequestCertification || uploading"
                @click="requestCertification"
              >
                {{ uploading ? 'Procesando...' : 'Solicitar Certificación' }}
              </Button>
            </div>

            <Alert v-if="!canRequestCertification" class="bg-amber-50 border-amber-200 dark:bg-amber-950 dark:border-amber-800">
              <AlertCircle class="h-4 w-4 text-amber-600 dark:text-amber-400" />
              <AlertDescription class="text-amber-900 dark:text-amber-100 text-sm">
                Completa todos los campos requeridos y documentos para solicitar la certificación.
              </AlertDescription>
            </Alert>
          </CardContent>
        </Card>
      </div>
    </div>
  </div>
</template>
