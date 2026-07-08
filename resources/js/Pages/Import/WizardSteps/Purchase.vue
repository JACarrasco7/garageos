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
import { FileText, CheckCircle2, Info, Upload } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  vehicleDetails?: {
    vin: string
    brand: string
    model: string
    year: string
  }
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed'])

const form = useForm({
  purchase_price_eur: '',
  purchase_date: '',
  seller_name: '',
  seller_type: 'dealer',
  seller_contact: '',
  seller_verified: false,
  payment_method: 'transfer',
  contract_file: null as File | null,
  invoice_file: null as File | null,
  purchase_notes: ''
})

const uploading = ref(false)

const paymentMethods = [
  { id: 'transfer', name: 'Transferencia bancaria' },
  { id: 'cash', name: 'Efectivo' },
  { id: 'financed', name: 'Financiado' },
]

const sellerTypes = [
  { id: 'dealer', name: 'Concesionario' },
  { id: 'private', name: 'Particular' },
]

const documentTypes = [
  { key: 'contract_file', label: 'Contrato de compraventa (Kaufvertrag)', required: true, description: 'Contrato firmado por ambas partes' },
  { key: 'invoice_file', label: 'Factura de compra (Rechnung)', required: true, description: 'Factura oficial del vendedor' },
]

const requiredFields = computed(() => {
  return [
    { name: 'Precio de compra', value: form.purchase_price_eur },
    { name: 'Fecha de compra', value: form.purchase_date },
    { name: 'Nombre del vendedor', value: form.seller_name },
    { name: 'Contacto del vendedor', value: form.seller_contact },
  ]
})

const requiredDocsUploaded = computed(() => {
  return documentTypes.filter(doc => doc.required).every(doc => form[doc.key] !== null)
})

const allRequiredFilled = computed(() => {
  return requiredFields.value.every(f => f.value && f.value.trim() !== '') &&
         requiredDocsUploaded.value
})

const submit = () => {
  if (!allRequiredFilled.value) return

  uploading.value = true
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key.includes('_file') && form[key] instanceof File) {
      formData.append(key, form[key])
    } else if (form[key] !== null && form[key] !== '') {
      formData.append(key, form[key])
    }
  })

  formData.append('step', 'purchase')

  form.post(`/imports/${props.importId}/purchase`, {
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

const handleFileUpload = (field: string, event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files && input.files[0]) {
    form[field] = input.files[0]
  }
}

const formatPrice = (value: string) => {
  return value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div>
      <h2 class="text-2xl font-bold text-foreground">Confirmación de Compra</h2>
      <p class="text-sm text-muted-foreground mt-1">
        Sube los documentos de la compra realizada en Alemania
      </p>
    </div>

    <!-- Vehicle Info Alert -->
    <Alert v-if="vehicleDetails" class="bg-blue-50 border-blue-200 dark:bg-blue-950 dark:border-blue-800">
      <Info class="h-4 w-4 text-blue-600 dark:text-blue-400" />
      <AlertTitle class="text-blue-900 dark:text-blue-100">Vehículo Verificado</AlertTitle>
      <AlertDescription class="text-blue-800 dark:text-blue-200">
        {{ vehicleDetails.brand }} {{ vehicleDetails.model }} ({{ vehicleDetails.year }}) •
        VIN: {{ vehicleDetails.vin }}
      </AlertDescription>
    </Alert>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left Column -->
      <div class="space-y-6">
        <!-- Purchase Details Card -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <FileText class="h-5 w-5" />
              Detalles de la Transacción
            </CardTitle>
            <CardDescription>
              Información de la compra del vehículo
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2 col-span-2">
                <Label for="purchase_price_eur">Precio pagado (€) <span class="text-red-500">*</span></Label>
                <Input
                  id="purchase_price_eur"
                  v-model="form.purchase_price_eur"
                  type="number"
                  step="0.01"
                  placeholder="Ej: 25000"
                />
              </div>

              <div class="space-y-2 col-span-2">
                <Label for="purchase_date">Fecha de compra <span class="text-red-500">*</span></Label>
                <Input
                  id="purchase_date"
                  v-model="form.purchase_date"
                  type="date"
                />
              </div>
            </div>

            <div class="space-y-2">
              <Label for="payment_method">Método de pago</Label>
              <Select v-model="form.payment_method">
                <SelectTrigger>
                  <SelectValue placeholder="Seleccionar" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="method in paymentMethods" :key="method.id" :value="method.id">
                    {{ method.name }}
                  </SelectItem>
                </SelectContent>
              </Select>
            </div>
          </CardContent>
        </Card>

        <!-- Seller Card -->
        <Card>
          <CardHeader>
            <CardTitle>Información del Vendedor</CardTitle>
            <CardDescription>
              Datos del vendedor en Alemania
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2 col-span-2">
                <Label for="seller_name">Nombre del vendedor <span class="text-red-500">*</span></Label>
                <Input
                  id="seller_name"
                  v-model="form.seller_name"
                  placeholder="Ej. Autohaus Müller GmbH"
                />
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
                <Label for="seller_contact">Contacto <span class="text-red-500">*</span></Label>
                <Input
                  id="seller_contact"
                  v-model="form.seller_contact"
                  placeholder="Ej: +49 123 456789"
                />
              </div>
            </div>

            <div class="flex items-center gap-2 p-3 bg-amber-50 dark:bg-amber-950 rounded-lg border border-amber-200 dark:border-amber-800">
              <CheckCircle2 class="h-5 w-5 text-amber-600 dark:text-amber-400" />
              <div>
                <p class="font-medium text-amber-900 dark:text-amber-100">Vendedor Verificado</p>
                <p class="text-xs text-amber-800 dark:text-amber-200 mt-1">
                  Confirma que has verificado la identidad del vendedor (NIF, registro comercial, etc.)
                </p>
              </div>
            </div>

            <div class="flex items-center gap-2">
              <input
                id="seller_verified"
                v-model="form.seller_verified"
                type="checkbox"
                class="h-4 w-4"
              />
              <Label for="seller_verified" class="font-medium">
                Confirmo que he verificado al vendedor
              </Label>
            </div>
          </CardContent>
        </Card>

        <!-- Notes Card -->
        <Card>
          <CardHeader>
            <CardTitle>Notas de Compra</CardTitle>
          </CardHeader>
          <CardContent>
            <div class="space-y-2">
              <Label for="purchase_notes">Observaciones</Label>
              <Textarea
                id="purchase_notes"
                v-model="form.purchase_notes"
                rows="3"
                placeholder="Notas sobre la compra, condiciones, extras, etc."
              />
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Right Column -->
      <div class="space-y-6">
        <!-- Documents Card -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Upload class="h-5 w-5" />
              Documentos de Compra
            </CardTitle>
            <CardDescription>
              Sube los documentos oficiales de la transacción
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label>Documentos requeridos</Label>
              <div class="space-y-3">
                <div
                  v-for="doc in documentTypes"
                  :key="doc.key"
                  class="border border-border rounded-lg p-4"
                  :class="{ 'border-green-500 bg-green-50 dark:bg-green-950': form[doc.key] }"
                >
                  <div class="flex items-center gap-2 mb-2">
                    <CheckCircle2
                      :class="form[doc.key] ? 'text-green-600' : 'text-muted-foreground'"
                      class="h-4 w-4"
                    />
                    <span class="font-medium">{{ doc.label }}</span>
                    <Badge v-if="doc.required" variant="destructive" class="text-xs">Obligatorio</Badge>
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

        <!-- Validation Card -->
        <Card :class="allRequiredFilled ? 'border-green-200 bg-green-50 dark:bg-green-950' : ''">
          <CardContent class="pt-6 space-y-4">
            <h3 class="font-semibold">Validación</h3>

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
              <div v-for="doc in documentTypes" :key="doc.key" class="flex items-center gap-2 text-sm">
                <CheckCircle2
                  :class="form[doc.key] ? 'text-green-600' : 'text-muted-foreground'"
                  class="h-4 w-4"
                />
                <span :class="form[doc.key] ? 'text-foreground' : 'text-muted-foreground'">
                  {{ doc.label }}
                </span>
              </div>
            </div>

            <Button
              class="w-full mt-4"
              :disabled="!allRequiredFilled || uploading"
              @click="submit"
            >
              {{ uploading ? 'Guardando...' : 'Confirmar Compra' }}
            </Button>

            <Alert v-if="!allRequiredFilled" class="bg-amber-50 border-amber-200 dark:bg-amber-950 dark:border-amber-800">
              <CheckCircle2 class="h-4 w-4 text-amber-600 dark:text-amber-400" />
              <AlertDescription class="text-amber-900 dark:text-amber-100 text-sm">
                Completa todos los campos y documentos para continuar.
              </AlertDescription>
            </Alert>
          </CardContent>
        </Card>
      </div>
    </div>
  </div>
</template>
