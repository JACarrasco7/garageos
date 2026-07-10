<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Alert, AlertDescription, AlertTitle } from '@/Components/ui/alert'
import { Badge } from '@/Components/ui/badge'
import { Camera, MapPin, Car, ExternalLink, CheckCircle2, AlertCircle, Upload } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  offerDetails?: {
    brand?: string
    model?: string
    year_min?: number
    year_max?: number
    budget_min?: number
    budget_max?: number
    fuel_type?: string
  }
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed', 'vehicle-found'])

const fileInput = ref<HTMLInputElement | null>(null)

const openLink = (url: string) => {
  window.open(url, '_blank')
}

const getObjectUrl = (file: File) => {
  return URL.createObjectURL(file)
}

const form = useForm({
  vin: '',
  source_link: '',
  source_country: 'DE',
  city: '',
  distance_km: '',
  initial_price_eur: '',
  currency: 'EUR',
  photos_exterior: [] as File[],
  seller_type: 'dealer',
  notes: ''
})

const uploading = ref(false)

const countries = [
  { code: 'DE', name: 'Alemania' },
  { code: 'AT', name: 'Austria' },
  { code: 'FR', name: 'Francia' },
  { code: 'IT', name: 'Italia' },
  { code: 'NL', name: 'Holanda' },
  { code: 'BE', name: 'Bélgica' },
]

const sellerTypes = [
  { id: 'dealer', name: 'Concesionario', icon: 'Building2' },
  { id: 'private', name: 'Particular', icon: 'User' },
]

const requiredFields = computed(() => {
  return [
    { name: 'VIN', value: form.vin },
    { name: 'Link del anuncio', value: form.source_link },
    { name: 'Ciudad', value: form.city },
    { name: 'Precio', value: form.initial_price_eur },
  ]
})

const allRequiredFilled = computed(() => {
  return requiredFields.value.every(f => f.value && f.value.trim() !== '')
})

const minPhotos = 4
const photosUploaded = computed(() => form.photos_exterior.length)
const photosComplete = computed(() => photosUploaded.value >= minPhotos)

const isPriceInRange = computed(() => {
  if (!props.offerDetails?.budget_min || !props.offerDetails?.budget_max) return true
  const price = parseFloat(form.initial_price_eur)
  return price >= props.offerDetails.budget_min * 0.9 && price <= props.offerDetails.budget_max * 1.1
})

const priceStatus = computed(() => {
  if (!form.initial_price_eur) return null
  if (isPriceInRange.value) return { status: 'ok', text: 'Dentro del rango', color: 'text-green-600' }
  return { status: 'warning', text: 'Fuera del rango de la oferta', color: 'text-amber-600' }
})

const canSubmit = computed(() => {
  return allRequiredFilled.value && photosComplete.value && isPriceInRange.value
})

const handleFileUpload = (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files) {
    const files = Array.from(input.files)
    form.photos_exterior = [...form.photos_exterior, ...files].slice(0, 10)
  }
}

const removePhoto = (index: number) => {
  form.photos_exterior = form.photos_exterior.filter((_, i) => i !== index)
}

const submit = () => {
  if (!canSubmit.value) return

  uploading.value = true
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key === 'photos_exterior') {
      form.photos_exterior.forEach((file, index) => {
        formData.append(`photos_exterior[${index}]`, file)
      })
    } else if (form[key]) {
      formData.append(key, form[key])
    }
  })

  formData.append('step', 'discovery')

  form.post(`/imports/${props.importId}/discovery`, {
    forceFormData: true,
    onSuccess: () => {
      uploading.value = false
      emit('vehicle-found', {
        vin: form.vin,
        source_link: form.source_link,
        price: form.initial_price_eur,
        city: form.city
      })
    },
    onError: () => {
      uploading.value = false
    }
  })
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex items-start justify-between">
      <div>
        <h2 class="text-2xl font-bold text-foreground">Encontrar Vehículo</h2>
        <p class="text-sm text-muted-foreground mt-1">
          Busca un vehículo que cumpla con los criterios de la oferta aceptada
        </p>
      </div>
      <Badge variant="outline" class="text-sm">
        <Camera class="w-3 h-3 mr-1" />
        {{ photosUploaded }}/{{ minPhotos }} fotos
      </Badge>
    </div>

    <!-- Offer Summary -->
    <Alert v-if="offerDetails" class="bg-blue-50 border-blue-200 dark:bg-blue-950 dark:border-blue-800">
      <Car class="h-4 w-4 text-blue-600 dark:text-blue-400" />
      <AlertTitle class="text-blue-900 dark:text-blue-100">Criterios de la oferta</AlertTitle>
      <AlertDescription class="text-blue-800 dark:text-blue-200">
        Buscando: {{ offerDetails.brand }} {{ offerDetails.model }}
        ({{ offerDetails.year_min }}-{{ offerDetails.year_max }}) •
        Precio: {{ offerDetails.budget_min }}-{{ offerDetails.budget_max }}€
      </AlertDescription>
    </Alert>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left Column: Basic Info -->
      <div class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Información Básica</CardTitle>
            <CardDescription>Datos del vehículo encontrado</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label for="vin">VIN <span class="text-red-500">*</span></Label>
              <Input
                id="vin"
                v-model="form.vin"
                placeholder="Ej: WBA12345678901234"
                maxlength="17"
                :class="{ 'border-red-500': form.vin && form.vin.length !== 17 }"
              />
              <p class="text-xs text-muted-foreground">
                17 caracteres alfanuméricos
              </p>
            </div>

            <div class="space-y-2">
              <Label for="source_link">Link del anuncio <span class="text-red-500">*</span></Label>
              <div class="flex gap-2">
                <Input
                  id="source_link"
                  v-model="form.source_link"
                  placeholder="https://www.mobile.de/..."
                  class="flex-1"
                />
                <Button
                  v-if="form.source_link"
                  variant="outline"
                  size="icon"
                  @click="openLink(form.source_link)"
                >
                  <ExternalLink class="h-4 w-4" />
                </Button>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="source_country">País <span class="text-red-500">*</span></Label>
                <Select v-model="form.source_country">
                  <SelectTrigger>
                    <SelectValue placeholder="Seleccionar" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem v-for="country in countries" :key="country.code" :value="country.code">
                      {{ country.name }}
                    </SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <div class="space-y-2">
                <Label for="city">Ciudad <span class="text-red-500">*</span></Label>
                <div class="relative">
                  <MapPin class="absolute left-3 top-3 h-4 w-4 text-muted-foreground" />
                  <Input
                    id="city"
                    v-model="form.city"
                    class="pl-9"
                    placeholder="Ej: Múnich"
                  />
                </div>
              </div>
            </div>

            <div class="space-y-2">
              <Label for="distance_km">Distancia (km)</Label>
              <Input
                id="distance_km"
                v-model="form.distance_km"
                type="number"
                placeholder="Ej: 850"
              />
            </div>

            <div class="space-y-2">
              <Label for="initial_price_eur">Precio del anuncio (€) <span class="text-red-500">*</span></Label>
              <div class="flex gap-2">
                <Input
                  id="initial_price_eur"
                  v-model="form.initial_price_eur"
                  type="number"
                  step="0.01"
                  placeholder="Ej: 25000"
                  :class="{ 'border-amber-500': !isPriceInRange }"
                />
                <Badge v-if="priceStatus" :class="priceStatus.color" variant="outline">
                  {{ priceStatus.text }}
                </Badge>
              </div>
              <p v-if="!isPriceInRange" class="text-xs text-amber-600">
                El precio debe estar dentro del rango de la oferta (±10%)
              </p>
            </div>

            <div class="space-y-2">
              <Label for="seller_type">Tipo de vendedor</Label>
              <Select v-model="form.seller_type">
                <SelectTrigger>
                  <SelectValue placeholder="Seleccionar" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="type in sellerTypes" :key="type.id" :value="type.id">
                    {{ type.name }}
                  </SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div class="space-y-2">
              <Label for="notes">Observaciones</Label>
              <Textarea
                id="notes"
                v-model="form.notes"
                rows="3"
                placeholder="Notas sobre el vehículo, vendedor, condición..."
              />
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Right Column: Photos -->
      <div class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Camera class="h-5 w-5" />
              Fotos del Vehículo
            </CardTitle>
            <CardDescription>
              Mínimo {{ minPhotos }} fotos (exterior frontal, lateral, trasero, interior)
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <!-- Upload Area -->
            <div
              class="border-2 border-dashed border-muted-foreground/25 rounded-lg p-6 text-center hover:border-primary/50 transition-colors cursor-pointer"
              @click="(fileInput as any)?.click()"
            >
              <Upload class="h-10 w-10 mx-auto text-muted-foreground mb-2" />
              <p class="text-sm font-medium text-foreground">Haz clic para subir fotos</p>
              <p class="text-xs text-muted-foreground mt-1">JPG, PNG (máx. 5MB cada una)</p>
            </div>
            <input
              ref="fileInput"
              type="file"
              multiple
              accept="image/*"
              class="hidden"
              @change="handleFileUpload"
            />

            <!-- Photos Grid -->
            <div v-if="form.photos_exterior.length > 0" class="grid grid-cols-2 gap-3">
              <div
                v-for="(photo, index) in form.photos_exterior"
                :key="index"
                class="relative group aspect-video bg-muted rounded-lg overflow-hidden"
              >
                <img
                  :src="getObjectUrl(photo)"
                  alt="Foto vehículo"
                  class="w-full h-full object-cover"
                />
                <button
                  class="absolute top-2 right-2 p-1 bg-red-600 text-white rounded-full opacity-0 group-hover:opacity-100 transition-opacity"
                  @click="removePhoto(index)"
                >
                  <CheckCircle2 class="h-4 w-4" />
                </button>
                <Badge variant="secondary" class="absolute bottom-2 left-2">
                  {{ index + 1 }}
                </Badge>
              </div>
            </div>

            <!-- Photo Progress -->
            <div class="flex items-center justify-between text-sm">
              <span :class="photosComplete ? 'text-green-600' : 'text-muted-foreground'">
                {{ photosComplete ? '✓' : '○' }} Fotos completadas
              </span>
              <span class="text-muted-foreground">
                {{ photosUploaded }} de {{ minPhotos }} mínimo (máx. 10)
              </span>
            </div>
          </CardContent>
        </Card>

        <!-- Validation Card -->
        <Card :class="canSubmit ? 'border-green-200 bg-green-50 dark:bg-green-950' : ''">
          <CardContent class="pt-6">
            <h3 class="font-semibold mb-3">Validación</h3>
            <div class="space-y-2">
              <div v-for="field in requiredFields" :key="field.name" class="flex items-center gap-2 text-sm">
                <CheckCircle2
                  :class="field.value ? 'text-green-600' : 'text-muted-foreground'"
                  class="h-4 w-4"
                />
                <span :class="field.value ? 'text-foreground' : 'text-muted-foreground'">
                  {{ field.name }}
                </span>
              </div>
              <div class="flex items-center gap-2 text-sm">
                <CheckCircle2
                  :class="photosComplete ? 'text-green-600' : 'text-muted-foreground'"
                  class="h-4 w-4"
                />
                <span :class="photosComplete ? 'text-foreground' : 'text-muted-foreground'">
                  Fotos completas ({{ minPhotos }}+)
                </span>
              </div>
              <div class="flex items-center gap-2 text-sm">
                <CheckCircle2
                  :class="isPriceInRange ? 'text-green-600' : 'text-muted-foreground'"
                  class="h-4 w-4"
                />
                <span :class="isPriceInRange ? 'text-foreground' : 'text-muted-foreground'">
                  Precio dentro del rango
                </span>
              </div>
            </div>

            <Button
              class="w-full mt-4"
              :disabled="!canSubmit || uploading"
              @click="submit"
            >
              {{ uploading ? 'Guardando...' : 'Confirmar Vehículo Encontrado' }}
            </Button>
          </CardContent>
        </Card>
      </div>
    </div>
  </div>
</template>
