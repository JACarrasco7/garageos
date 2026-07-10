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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs'
import { Camera, MapPin, Car, ExternalLink, CheckCircle2, AlertCircle, Upload, AlertTriangle, Info, XCircle } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  vehicleDetails?: {
    vin: string
    brand: string
    model: string
    year: string
    plate: string
  }
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed', 'inspection-rejected'])

const fileInput = ref<HTMLInputElement | null>(null)
const showRejectModal = ref(false)
const rejectReason = ref('')
const activeTab = ref('general')

const openLink = (url: string) => {
  window.open(url, '_blank')
}

const getObjectUrl = (file: File) => {
  return URL.createObjectURL(file)
}

const form = useForm({
  // General
  plate: props.vehicleDetails?.plate || '',
  odometer_km: '',
  inspection_date: new Date().toISOString().split('T')[0],
  location: '',
  source_link: '',

  // Fotos (organizadas por categoría)
  photos: {
    engine: [] as File[],
    exterior: [] as File[],
    interior: [] as File[],
    wheels: [] as File[],
    chassis: [] as File[]
  },

  // Revisión Mecánica (Checklist)
  mechanical_check: {
    brakes: null as 'good' | 'fair' | 'poor' | null,
    suspension: null as 'good' | 'fair' | 'poor' | null,
    engine: null as 'good' | 'fair' | 'poor' | null,
    bodywork: null as 'good' | 'fair' | 'poor' | null,
    tires: null as 'good' | 'fair' | 'poor' | null,
  },

  // Notas y OBD
  inspection_notes: '',
  obd_codes: '' as string,
})

const uploading = ref(false)

const photoCategories = [
  { key: 'engine', label: 'Motor', icon: 'Car', desc: 'Capó abierto, motor, compartimiento' },
  { key: 'exterior', label: 'Exterior', icon: 'Camera', desc: 'Carrocería, pintura, daños visibles' },
  { key: 'interior', label: 'Interior', icon: 'Car', desc: 'Tapicería, salpicadero, electrónica' },
  { key: 'wheels', label: 'Ruedas', icon: 'AlertCircle', desc: 'Llantas, neumáticos, frenos visibles' },
  { key: 'chassis', label: 'Chasis/Números', icon: 'Info', desc: 'VIN en chasis, números de serie' },
]

const mechanicalChecks = [
  { key: 'brakes', label: 'Frenos (Pastillas/Discos)' },
  { key: 'suspension', label: 'Suspensión (Amortiguadores)' },
  { key: 'engine', label: 'Motor (Ruidos, Fugas, Aceite)' },
  { key: 'bodywork', label: 'Carrocería (Golpes, Puertas)' },
  { key: 'tires', label: 'Neumáticos (Marcado, Profundidad)' },
]

const conditionLabels = {
  good: 'Buen estado',
  fair: 'Estado regular',
  poor: 'Malo/Requiere reparación'
}

const conditionColors = {
  good: 'bg-green-100 text-green-800 border-green-200',
  fair: 'bg-amber-100 text-amber-800 border-amber-200',
  poor: 'bg-red-100 text-red-800 border-red-200'
}

// Validaciones
const requiredFields = computed(() => {
  return [
    { name: 'Placa', value: form.plate },
    { name: 'Kilometraje', value: form.odometer_km },
    { name: 'Fecha inspección', value: form.inspection_date },
    { name: 'Ubicación', value: form.location },
    { name: 'Notas de inspección', value: form.inspection_notes },
  ]
})

const allRequiredFilled = computed(() => {
  return requiredFields.value.every(f => f.value && f.value.trim() !== '')
})

const minPhotosPerCategory = 1
const photosComplete = computed(() => {
  return photoCategories.every(cat => form.photos[cat.key as keyof typeof form.photos].length >= minPhotosPerCategory)
})

const mechanicalComplete = computed(() => {
  return Object.values(form.mechanical_check).every(val => val !== null)
})

const totalPhotos = computed(() => {
  return Object.values(form.photos).reduce((acc, arr) => acc + arr.length, 0)
})

const canSubmit = computed(() => {
  return allRequiredFilled.value && photosComplete.value && mechanicalComplete.value
})

const canReject = computed(() => {
  return form.inspection_notes && form.inspection_notes.trim().length > 20
})

const handleFileUpload = (category: string, event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files) {
    const files = Array.from(input.files)
    form.photos[category as keyof typeof form.photos] = [
      ...form.photos[category as keyof typeof form.photos],
      ...files
    ].slice(0, 5) // Máximo 5 fotos por categoría
  }
}

const removePhoto = (category: string, index: number) => {
  form.photos[category as keyof typeof form.photos] = form.photos[category as keyof typeof form.photos].filter((_, i) => i !== index)
}

const handleReject = () => {
  if (!canReject.value) return
  emit('inspection-rejected', {
    reason: rejectReason.value,
    notes: form.inspection_notes
  })
  showRejectModal.value = false
}

const submit = () => {
  if (!canSubmit.value) return

  uploading.value = true
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key === 'photos') {
      Object.keys(form.photos).forEach(catKey => {
        form.photos[catKey as keyof typeof form.photos].forEach((file, index) => {
          formData.append(`photos[${catKey}][${index}]`, file)
        })
      })
    } else if (key === 'mechanical_check') {
      Object.keys(form.mechanical_check).forEach(checkKey => {
        formData.append(`mechanical_check[${checkKey}]`, form.mechanical_check[checkKey as keyof typeof form.mechanical_check])
      })
    } else if (form[key]) {
      formData.append(key, form[key])
    }
  })

  formData.append('step', 'inspection')

  form.post(`/imports/${props.importId}/inspection`, {
    forceFormData: true,
    onSuccess: () => {
      uploading.value = false
      emit('step-completed')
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
        <h2 class="text-2xl font-bold text-foreground">Inspección en Origen</h2>
        <p class="text-sm text-muted-foreground mt-1">
          Verificación física del vehículo antes de la compra
        </p>
      </div>
      <Badge variant="outline" class="text-sm">
        <Camera class="w-3 h-3 mr-1" />
        {{ totalPhotos }} fotos
      </Badge>
    </div>

    <!-- Vehicle Info Alert -->
    <Alert v-if="vehicleDetails" class="bg-blue-50 border-blue-200 dark:bg-blue-950 dark:border-blue-800">
      <Car class="h-4 w-4 text-blue-600 dark:text-blue-400" />
      <AlertTitle class="text-blue-900 dark:text-blue-100">Vehículo a Inspeccionar</AlertTitle>
      <AlertDescription class="text-blue-800 dark:text-blue-200">
        {{ vehicleDetails.brand }} {{ vehicleDetails.model }} ({{ vehicleDetails.year }}) •
        VIN: {{ vehicleDetails.vin }} •
        Placa: {{ vehicleDetails.plate }}
      </AlertDescription>
    </Alert>

    <!-- Main Tabs -->
    <Tabs v-model="activeTab" class="w-full">
      <TabsList class="grid w-full grid-cols-4">
        <TabsTrigger value="general">General</TabsTrigger>
        <TabsTrigger value="photos">Fotos ({{ totalPhotos }})</TabsTrigger>
        <TabsTrigger value="mechanical">Revisión</TabsTrigger>
        <TabsTrigger value="notes">Notas y OBD</TabsTrigger>
      </TabsList>

      <!-- Tab 1: General -->
      <TabsContent value="general" class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Información General</CardTitle>
            <CardDescription>Datos básicos de la visita física</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="plate">Placa <span class="text-red-500">*</span></Label>
                <Input
                  id="plate"
                  v-model="form.plate"
                  placeholder="Ej: M-XY-123"
                  :class="{ 'border-red-500': !form.plate }"
                />
              </div>

              <div class="space-y-2">
                <Label for="odometer_km">Kilometraje (KM) <span class="text-red-500">*</span></Label>
                <Input
                  id="odometer_km"
                  v-model="form.odometer_km"
                  type="number"
                  placeholder="Ej: 85000"
                  :class="{ 'border-red-500': !form.odometer_km }"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="inspection_date">Fecha de visita <span class="text-red-500">*</span></Label>
                <Input
                  id="inspection_date"
                  v-model="form.inspection_date"
                  type="date"
                  :class="{ 'border-red-500': !form.inspection_date }"
                />
              </div>

              <div class="space-y-2">
                <Label for="location">Ubicación <span class="text-red-500">*</span></Label>
                <div class="relative">
                  <MapPin class="absolute left-3 top-3 h-4 w-4 text-muted-foreground" />
                  <Input
                    id="location"
                    v-model="form.location"
                    class="pl-9"
                    placeholder="Ej: Concesionario Autohaus Müller, Múnich"
                    :class="{ 'border-red-500': !form.location }"
                  />
                </div>
              </div>
            </div>

            <div class="space-y-2">
              <Label for="source_link">Link del anuncio original</Label>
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
          </CardContent>
        </Card>
      </TabsContent>

      <!-- Tab 2: Fotos -->
      <TabsContent value="photos" class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-2">
          <div v-for="category in photoCategories" :key="category.key" class="space-y-4">
            <Card>
              <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base">
                  <Camera class="h-4 w-4" />
                  {{ category.label }}
                </CardTitle>
                <CardDescription class="text-xs">
                  {{ category.desc }} • Mínimo {{ minPhotosPerCategory }} foto (máx. 5)
                </CardDescription>
              </CardHeader>
              <CardContent class="space-y-4">
                <!-- Upload Area -->
                <div
                  class="border-2 border-dashed border-muted-foreground/25 rounded-lg p-4 text-center hover:border-primary/50 transition-colors cursor-pointer"
                  @click="(fileInput as any)?.click()"
                >
                  <Upload class="h-8 w-8 mx-auto text-muted-foreground mb-2" />
                  <p class="text-sm font-medium text-foreground">Subir fotos</p>
                </div>
                <input
                  ref="fileInput"
                  type="file"
                  multiple
                  accept="image/*"
                  class="hidden"
                  @change="(e) => handleFileUpload(category.key, e)"
                />

                <!-- Photos Grid -->
                <div v-if="form.photos[category.key as keyof typeof form.photos].length > 0" class="grid grid-cols-2 gap-2">
                  <div
                    v-for="(photo, index) in form.photos[category.key as keyof typeof form.photos]"
                    :key="index"
                    class="relative group aspect-video bg-muted rounded-lg overflow-hidden"
                  >
                    <img
                      :src="getObjectUrl(photo)"
                      :alt="`Foto ${category.label} ${index + 1}`"
                      class="w-full h-full object-cover"
                    />
                    <button
                      class="absolute top-1 right-1 p-1 bg-red-600 text-white rounded-full opacity-0 group-hover:opacity-100 transition-opacity"
                      @click="removePhoto(category.key, index)"
                    >
                      <XCircle class="h-3 w-3" />
                    </button>
                    <Badge variant="secondary" class="absolute bottom-1 left-1 text-[10px]">
                      {{ index + 1 }}
                    </Badge>
                  </div>
                </div>

                <!-- Category Progress -->
                <div class="flex items-center justify-between text-xs">
                  <span :class="form.photos[category.key as keyof typeof form.photos].length >= minPhotosPerCategory ? 'text-green-600' : 'text-muted-foreground'">
                    {{ form.photos[category.key as keyof typeof form.photos].length >= minPhotosPerCategory ? '✓' : '○' }} Completado
                  </span>
                  <span class="text-muted-foreground">
                    {{ form.photos[category.key as keyof typeof form.photos].length }}/{{ minPhotosPerCategory }}
                  </span>
                </div>
              </CardContent>
            </Card>
          </div>
        </div>
      </TabsContent>

      <!-- Tab 3: Revisión Mecánica -->
      <TabsContent value="mechanical" class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <AlertTriangle class="h-5 w-5" />
              Checklist Mecánico
            </CardTitle>
            <CardDescription>
              Evalúa el estado de cada componente del vehículo
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-6">
            <div v-for="check in mechanicalChecks" :key="check.key" class="space-y-3 p-4 border rounded-lg">
              <Label class="text-base font-medium">{{ check.label }}</Label>
              <div class="grid grid-cols-3 gap-3">
                <Button
                  v-for="condition in ['good', 'fair', 'poor'] as const"
                  :key="condition"
                  :variant="form.mechanical_check[check.key as keyof typeof form.mechanical_check] === condition ? 'default' : 'outline'"
                  :class="form.mechanical_check[check.key as keyof typeof form.mechanical_check] === condition ? conditionColors[condition] : ''"
                  size="sm"
                  @click="form.mechanical_check[check.key as keyof typeof form.mechanical_check] = condition"
                >
                  {{ conditionLabels[condition] }}
                </Button>
              </div>
            </div>

            <!-- Mechanical Progress -->
            <div class="flex items-center justify-between text-sm border-t pt-4">
              <span :class="mechanicalComplete ? 'text-green-600' : 'text-muted-foreground'">
                {{ mechanicalComplete ? '✓' : '○' }} Revisión completada
              </span>
              <span class="text-muted-foreground">
                {{ Object.values(form.mechanical_check).filter(v => v !== null).length }}/{{ mechanicalChecks.length }} items
              </span>
            </div>
          </CardContent>
        </Card>
      </TabsContent>

      <!-- Tab 4: Notas y OBD -->
      <TabsContent value="notes" class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Notas de Inspección</CardTitle>
            <CardDescription>
              Observaciones detalladas sobre el estado del vehículo
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label for="inspection_notes">Notas detalladas <span class="text-red-500">*</span></Label>
              <Textarea
                id="inspection_notes"
                v-model="form.inspection_notes"
                rows="6"
                placeholder="Describe el estado general del vehículo, detalles específicos observados, comportamiento del motor, cualquier anomalía, impresión general del vendedor, etc."
                :class="{ 'border-red-500': !form.inspection_notes }"
              />
              <p class="text-xs text-muted-foreground">
                Mínimo 20 caracteres. Sé específico: "El motor arranca bien, el cambio es suave, hay un pequeño golpe en el paragolpes trasero izquierdo..."
              </p>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Códigos OBD (Opcional)</CardTitle>
            <CardDescription>
              Códigos de error del escáner OBD si está disponible
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label for="obd_codes">Códigos OBD</Label>
              <Textarea
                id="obd_codes"
                v-model="form.obd_codes"
                rows="3"
                placeholder="Ej: P0300, P0420 (si no hay errores, deja en blanco)"
              />
              <p class="text-xs text-muted-foreground">
                Separa los códigos con comas. Si no hay errores, deja este campo vacío.
              </p>
            </div>
          </CardContent>
        </Card>
      </TabsContent>
    </Tabs>

    <!-- Action Buttons -->
    <div class="flex gap-4">
      <!-- Approve Button -->
      <Button
        class="flex-1"
        :disabled="!canSubmit || uploading"
        @click="submit"
      >
        {{ uploading ? 'Procesando...' : 'Aprobar Inspección y Continuar' }}
      </Button>

      <!-- Reject Button -->
      <Button
        variant="destructive"
        :disabled="!canReject"
        @click="showRejectModal = true"
      >
        Rechazar Inspección
      </Button>
    </div>

    <!-- Validation Summary -->
    <Card :class="canSubmit ? 'border-green-200 bg-green-50 dark:bg-green-950' : ''">
      <CardContent class="pt-6">
        <h3 class="font-semibold mb-3">Estado de Validación</h3>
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
              Fotos completas (mínimo 1 por categoría)
            </span>
          </div>
          <div class="flex items-center gap-2 text-sm">
            <CheckCircle2
              :class="mechanicalComplete ? 'text-green-600' : 'text-muted-foreground'"
              class="h-4 w-4"
            />
            <span :class="mechanicalComplete ? 'text-foreground' : 'text-muted-foreground'">
              Revisión mecánica completada
            </span>
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Reject Modal -->
    <div v-if="showRejectModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
      <Card class="w-full max-w-md">
        <CardHeader>
          <CardTitle class="text-red-600">Rechazar Inspección</CardTitle>
          <CardDescription>
            Esta acción procesará el reembolso según la política vigente
          </CardDescription>
        </CardHeader>
        <CardContent class="space-y-4">
          <Alert class="bg-amber-50 border-amber-200 dark:bg-amber-950 dark:border-amber-800">
            <AlertTriangle class="h-4 w-4 text-amber-600 dark:text-amber-400" />
            <AlertTitle class="text-amber-900 dark:text-amber-100 text-sm">Política de Reembolso</AlertTitle>
            <AlertDescription class="text-amber-800 dark:text-amber-200 text-xs">
              Si rechazas después de la visita física, se devolverá el 80% de la reserva. El 20% restante se queda como compensación por los gastos del importador.
            </AlertDescription>
          </Alert>

          <div class="space-y-2">
            <Label for="reject_reason">Motivo del rechazo</Label>
            <Select v-model="rejectReason">
              <SelectTrigger>
                <SelectValue placeholder="Seleccionar motivo" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="not_as_expected">No es lo que esperaba</SelectItem>
                <SelectItem value="major_damage">Daños graves encontrados</SelectItem>
                <SelectItem value="price_too_high">Precio muy alto tras inspección</SelectItem>
                <SelectItem value="mechanical_issues">Problemas mecánicos importantes</SelectItem>
                <SelectItem value="other">Otro motivo</SelectItem>
              </SelectContent>
            </Select>
          </div>

          <div class="flex gap-3 pt-4">
            <Button variant="outline" class="flex-1" @click="showRejectModal = false">
              Cancelar
            </Button>
            <Button variant="destructive" class="flex-1" :disabled="!rejectReason" @click="handleReject">
              Confirmar Rechazo
            </Button>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
