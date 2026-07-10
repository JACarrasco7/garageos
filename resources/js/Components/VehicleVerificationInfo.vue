<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'

declare global {
  interface Window {
    URL: typeof URL;
  }
}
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

const emit = defineEmits(['vehicle-verified'])

const getObjectUrl = (file: File | Blob) => {
  return (globalThis as any).URL.createObjectURL(file)
}

const form = useForm({
  vin: '',
  source_link: '',
  source_country: 'DE',
  city: '',
  distance_km: '',
  initial_price_eur: '',
  photos: [] as File[],
  seller_name: '',
  seller_contact: '',
  has_coc: false,
  coc_file: null as File | null,
  technical_data_file: null as File | null,
  original_itv_file: null as File | null,
  inspection_notes: ''
})

const uploading = ref(false)
const decoding = ref(false)
const verificationScore = ref(0)

const canSubmit = computed(() => {
  return form.vin.length === 17 &&
         form.source_link &&
         form.initial_price_eur &&
         form.photos.length >= 4 &&
         (form.has_coc || (!form.has_coc && form.technical_data_file && form.original_itv_file))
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
      verificationScore.value = 25
    }
  } catch (e) {
    console.error('Error decoding VIN:', e)
  } finally {
    decoding.value = false
  }
}

const handlePhotosUpload = (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files) {
    const files = Array.from(input.files)
    form.photos = [...form.photos, ...files].slice(0, 10)
    if (form.photos.length >= 4) verificationScore.value += 25
  }
}

const submit = () => {
  if (!canSubmit.value) return

  uploading.value = true
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key === 'photos') {
      form.photos.forEach((file, index) => {
        formData.append(`photos[${index}]`, file)
      })
    } else if (key.includes('_file') && form[key] instanceof File) {
      formData.append(key, form[key])
    } else if (form[key]) {
      formData.append(key, form[key])
    }
  })

  formData.append('action', 'verify_vehicle')

  form.post(`/imports/${props.importId}/verify`, {
    forceFormData: true,
    onSuccess: () => {
      uploading.value = false
      emit('vehicle-verified', {
        vin: form.vin,
        source_link: form.source_link,
        price: form.initial_price_eur,
        score: verificationScore.value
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
        <h2 class="text-2xl font-bold text-foreground">Verificación del Vehículo</h2>
        <p class="text-sm text-muted-foreground mt-1">
          Busca y verifica el vehículo antes de iniciar el proceso de importación
        </p>
      </div>
      <div class="text-right">
        <p class="text-xs text-muted-foreground">Puntuación</p>
        <p class="text-2xl font-bold" :class="verificationScore >= 75 ? 'text-green-600' : 'text-foreground'">
          {{ verificationScore }} / 100
        </p>
      </div>
    </div>

    <!-- Offer Summary -->
    <Alert v-if="offerDetails" class="bg-blue-50 border-blue-200 dark:bg-blue-950 dark:border-blue-800">
      <Info class="h-4 w-4 text-blue-600 dark:text-blue-400" />
      <AlertTitle class="text-blue-900 dark:text-blue-100">Criterios de la oferta</AlertTitle>
      <AlertDescription class="text-blue-800 dark:text-blue-200">
        Buscando: {{ offerDetails.brand }} {{ offerDetails.model }}
        ({{ offerDetails.year_min }}-{{ offerDetails.year_max }}) •
        Precio: {{ offerDetails.budget_min }}-{{ offerDetails.budget_max }}€
      </AlertDescription>
    </Alert>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left Column -->
      <div class="space-y-6">
        <!-- Vehicle Info -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Search class="h-5 w-5" />
              Información del Vehículo
            </CardTitle>
            <CardDescription>
              Datos del vehículo encontrado en Alemania
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label for="vin">VIN <span class="text-red-500">*</span></Label>
              <div class="flex gap-2">
                <Input
                  id="vin"
                  v-model="form.vin"
                  placeholder="WBA12345678901234"
                  maxlength="17"
                  class="flex-1"
                />
                <Button
                  v-if="form.vin"
                  variant="outline"
                  size="sm"
                  :disabled="decoding"
                  @click="decodeVin"
                >
                  {{ decoding ? 'Decodificando...' : 'Verificar' }}
                </Button>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="source_link">Link del anuncio <span class="text-red-500">*</span></Label>
                <Input
                  id="source_link"
                  v-model="form.source_link"
                  placeholder="https://www.mobile.de/..."
                />
              </div>
              <div class="space-y-2">
                <Label for="initial_price_eur">Precio (€) <span class="text-red-500">*</span></Label>
                <Input
                  id="initial_price_eur"
                  v-model="form.initial_price_eur"
                  type="number"
                  step="0.01"
                  placeholder="25000"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="city">Ciudad <span class="text-red-500">*</span></Label>
                <Input
                  id="city"
                  v-model="form.city"
                  placeholder="Múnich"
                />
              </div>
              <div class="space-y-2">
                <Label for="distance_km">Distancia (km)</Label>
                <Input
                  id="distance_km"
                  v-model="form.distance_km"
                  type="number"
                  placeholder="850"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="seller_name">Vendedor <span class="text-red-500">*</span></Label>
                <Input
                  id="seller_name"
                  v-model="form.seller_name"
                  placeholder="Autohaus Müller"
                />
              </div>
              <div class="space-y-2">
                <Label for="seller_contact">Contacto <span class="text-red-500">*</span></Label>
                <Input
                  id="seller_contact"
                  v-model="form.seller_contact"
                  placeholder="+49 123 456789"
                />
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Photos -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Camera class="h-5 w-5" />
              Fotos del Vehículo
            </CardTitle>
            <CardDescription>
              Mínimo 4 fotos (exterior frontal, lateral, trasero, interior)
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div
              class="border-2 border-dashed border-muted-foreground/25 rounded-lg p-6 text-center hover:border-primary/50 transition-colors cursor-pointer"
              @click="($refs.photosInput as any)?.click()"
            >
              <Upload class="h-10 w-10 mx-auto text-muted-foreground mb-2" />
              <p class="text-sm font-medium text-foreground">Haz clic para subir fotos</p>
            </div>
            <input
              ref="photosInput"
              type="file"
              multiple
              accept="image/*"
              class="hidden"
              @change="handlePhotosUpload"
            />

            <div v-if="form.photos.length > 0" class="grid grid-cols-2 gap-3">
              <div
                v-for="(photo, index) in form.photos"
                :key="index"
                class="relative group aspect-video bg-muted rounded-lg overflow-hidden"
              >
                <img
                  :src="getObjectUrl(photo)"
                  alt="Foto vehículo"
                  class="w-full h-full object-cover"
                />
                <Badge variant="secondary" class="absolute bottom-2 left-2">
                  {{ index + 1 }}
                </Badge>
              </div>
            </div>

            <div class="flex items-center justify-between text-sm">
              <span :class="form.photos.length >= 4 ? 'text-green-600' : 'text-muted-foreground'">
                {{ form.photos.length >= 4 ? '✓' : '○' }} Fotos completadas
              </span>
              <span class="text-muted-foreground">
                {{ form.photos.length }} / 4 mínimo
              </span>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Right Column -->
      <div class="space-y-6">
        <!-- Documents -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <FileText class="h-5 w-5" />
              Documentos
            </CardTitle>
            <CardDescription>
              Documentos del vehículo disponibles
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center gap-2 p-3 bg-blue-50 dark:bg-blue-950 rounded-lg border border-blue-200 dark:border-blue-800">
              <CheckCircle2 class="h-5 w-5 text-blue-600 dark:text-blue-400" />
              <div class="flex-1">
                <p class="font-medium text-blue-900 dark:text-blue-100">Tiene Certificado de Conformidad (CoC)</p>
                <p class="text-xs text-blue-800 dark:text-blue-200">Si hay CoC, no se necesita homologación</p>
              </div>
              <input
                id="has_coc"
                v-model="form.has_coc"
                type="checkbox"
                class="h-4 w-4"
              />
            </div>

            <div v-if="!form.has_coc" class="space-y-3">
              <div class="space-y-2">
                <Label for="technical_data_file">Ficha técnica alemana <span class="text-red-500">*</span></Label>
                <input
                  id="technical_data_file"
                  type="file"
                  accept=".pdf"
                  class="block w-full text-sm"
                  @change="(e: any) => form.technical_data_file = e.target.files[0]"
                />
              </div>

              <div class="space-y-2">
                <Label for="original_itv_file">Tarjeta ITV original <span class="text-red-500">*</span></Label>
                <input
                  id="original_itv_file"
                  type="file"
                  accept=".pdf"
                  class="block w-full text-sm"
                  @change="(e: any) => form.original_itv_file = e.target.files[0]"
                />
              </div>
            </div>

            <div v-if="form.has_coc" class="space-y-2">
              <Label for="coc_file">Certificado de Conformidad (CoC)</Label>
              <input
                id="coc_file"
                type="file"
                accept=".pdf"
                class="block w-full text-sm"
                @change="(e: any) => form.coc_file = e.target.files[0]"
              />
            </div>
          </CardContent>
        </Card>

        <!-- Inspection Notes -->
        <Card>
          <CardHeader>
            <CardTitle>Notas de Verificación</CardTitle>
          </CardHeader>
          <CardContent>
            <div class="space-y-2">
              <Label for="inspection_notes">Observaciones</Label>
              <Textarea
                id="inspection_notes"
                v-model="form.inspection_notes"
                rows="4"
                placeholder="Describe el estado del vehículo: golpes, óxido, mecánica, neumáticos, etc."
              />
            </div>
          </CardContent>
        </Card>

        <!-- Submit -->
        <Card :class="canSubmit ? 'border-green-200 bg-green-50 dark:bg-green-950' : ''">
          <CardContent class="pt-6 space-y-4">
            <h3 class="font-semibold">Validación</h3>
            <Progress :value="verificationScore" class="h-2" />
            <p class="text-xs text-muted-foreground text-right">
              {{ verificationScore >= 75 ? '✓ Listo para certificar' : '○ Necesitas 75+ puntos' }}
            </p>

            <Button
              class="w-full"
              :disabled="!canSubmit || uploading"
              @click="submit"
            >
              {{ uploading ? 'Verificando...' : 'Solicitar Verificación' }}
            </Button>
          </CardContent>
        </Card>
      </div>
    </div>
  </div>
</template>
