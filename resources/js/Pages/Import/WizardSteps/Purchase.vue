<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Button from '@/Components/ui/button/Button.vue'
import Input from '@/Components/ui/input/Input.vue'
import Label from '@/Components/ui/label/Label.vue'
import Textarea from '@/Components/ui/textarea/Textarea.vue'
import Select from '@/Components/ui/select/Select.vue'
import SelectTrigger from '@/Components/ui/select/SelectTrigger.vue'
import SelectValue from '@/Components/ui/select/SelectValue.vue'
import SelectContent from '@/Components/ui/select/SelectContent.vue'
import SelectItem from '@/Components/ui/select/SelectItem.vue'
import PageCard from '@/Components/PageCard.vue'
import CardHeader from '@/Components/ui/card/CardHeader.vue'
import CardTitle from '@/Components/ui/card/CardTitle.vue'
import CardContent from '@/Components/ui/card/CardContent.vue'
import Alert from '@/Components/ui/alert/Alert.vue'
import AlertTitle from '@/Components/ui/alert/AlertTitle.vue'
import AlertDescription from '@/Components/ui/alert/AlertDescription.vue'
import Badge from '@/Components/ui/badge/Badge.vue'
import { FileText, CheckCircle2, Info, Upload, ShoppingCart, User, FileSpreadsheet } from 'lucide-vue-next'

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

const allRequiredFilled = computed(() => {
  return form.purchase_price_eur && form.purchase_date && form.seller_name && form.seller_contact &&
         documentTypes.filter(d => d.required).every(d => form[d.key as keyof typeof form])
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
</script>

<template>
  <div class="space-y-6">
    <!-- Vehicle Info Alert -->
    <Alert v-if="vehicleDetails" class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 dark:bg-[#0A3A2F]/10 dark:border-[#0A3A2F]/30 rounded-xl">
      <Info class="h-4 w-4 text-[#0A3A2F] dark:text-[#22C55E]" />
      <AlertTitle class="text-[#0A3A2F] dark:text-[#22C55E] text-sm font-semibold">Vehículo Verificado</AlertTitle>
      <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
        {{ vehicleDetails.brand }} {{ vehicleDetails.model }} ({{ vehicleDetails.year }}) · VIN: {{ vehicleDetails.vin }}
      </AlertDescription>
    </Alert>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left Column -->
      <div class="space-y-6">
        <!-- Purchase Details -->
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <ShoppingCart class="h-4 w-4 text-[#0A3A2F]" />
              Detalles de la Transacción
            </CardTitle>
          </CardHeader>
          <CardContent class="grid grid-cols-2 gap-4">
            <div class="space-y-2 col-span-2">
              <Label for="purchase_price_eur">Precio pagado (€) <span class="text-[#CC0000]">*</span></Label>
              <Input id="purchase_price_eur" v-model="form.purchase_price_eur" type="number" step="0.01" placeholder="Ej: 25000" class="bg-white/60 dark:bg-white/5" />
            </div>
            <div class="space-y-2 col-span-2">
              <Label for="purchase_date">Fecha de compra <span class="text-[#CC0000]">*</span></Label>
              <Input id="purchase_date" v-model="form.purchase_date" type="date" class="bg-white/60 dark:bg-white/5" />
            </div>
            <div class="space-y-2 col-span-2">
              <Label for="payment_method">Método de pago</Label>
              <Select v-model="form.payment_method">
                <SelectTrigger class="bg-white/60 dark:bg-white/5">
                  <SelectValue placeholder="Seleccionar" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="m in paymentMethods" :key="m.id" :value="m.id">{{ m.name }}</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </CardContent>
        </PageCard>

        <!-- Seller Info -->
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <User class="h-4 w-4 text-[#0A3A2F]" />
              Información del Vendedor
            </CardTitle>
          </CardHeader>
          <CardContent class="grid grid-cols-2 gap-4">
            <div class="space-y-2 col-span-2">
              <Label for="seller_name">Nombre <span class="text-[#CC0000]">*</span></Label>
              <Input id="seller_name" v-model="form.seller_name" placeholder="Autohaus Müller GmbH" class="bg-white/60 dark:bg-white/5" />
            </div>
            <div class="space-y-2">
              <Label for="seller_type">Tipo</Label>
              <Select v-model="form.seller_type">
                <SelectTrigger class="bg-white/60 dark:bg-white/5"><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="t in sellerTypes" :key="t.id" :value="t.id">{{ t.name }}</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div class="space-y-2">
              <Label for="seller_contact">Contacto <span class="text-[#CC0000]">*</span></Label>
              <Input id="seller_contact" v-model="form.seller_contact" placeholder="+49 123 456789" class="bg-white/60 dark:bg-white/5" />
            </div>
            <div class="col-span-2 flex items-center gap-3 p-3 bg-[#FF8000]/5 rounded-lg border border-[#FF8000]/20">
              <CheckCircle2 class="h-5 w-5 text-[#FF8000] shrink-0" />
              <div class="text-xs">
                <p class="font-medium text-[#0A3A2F] dark:text-white">Vendedor Verificado</p>
                <p class="text-slate-500 dark:text-slate-400 mt-0.5">Confirma que has verificado su identidad</p>
              </div>
            </div>
            <div class="col-span-2 flex items-center gap-2">
              <input id="seller_verified" v-model="form.seller_verified" type="checkbox" class="h-4 w-4 accent-[#0A3A2F]" />
              <Label for="seller_verified" class="text-sm font-medium">Confirmo verificación</Label>
            </div>
          </CardContent>
        </PageCard>

        <!-- Notes -->
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <FileSpreadsheet class="h-4 w-4 text-[#0A3A2F]" />
              Notas de Compra
            </CardTitle>
          </CardHeader>
          <CardContent>
            <Textarea id="purchase_notes" v-model="form.purchase_notes" rows="3" placeholder="Notas sobre la compra, condiciones, extras..." class="bg-white/60 dark:bg-white/5" />
          </CardContent>
        </PageCard>
      </div>

      <!-- Right Column -->
      <div class="space-y-6">
        <!-- Documents -->
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Upload class="h-4 w-4 text-[#0A3A2F]" />
              Documentos de Compra
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div v-for="doc in documentTypes" :key="doc.key"
              class="border border-slate-200 dark:border-slate-700 rounded-xl p-4 transition-colors"
              :class="form[doc.key as keyof typeof form] ? 'border-[#0A3A2F]/30 bg-[#0A3A2F]/5 dark:bg-[#0A3A2F]/10' : 'bg-white/40 dark:bg-transparent'"
            >
              <div class="flex items-center gap-2 mb-2">
                <CheckCircle2 class="h-4 w-4" :class="form[doc.key as keyof typeof form] ? 'text-[#0A3A2F]' : 'text-slate-300'" />
                <span class="text-sm font-medium text-slate-900 dark:text-white">{{ doc.label }}</span>
                <Badge v-if="doc.required" class="text-[10px] bg-[#CC0000]/10 text-[#CC0000] border-[#CC0000]/20">Obligatorio</Badge>
              </div>
              <p class="text-xs text-slate-500 dark:text-slate-400 mb-3">{{ doc.description }}</p>
              <input type="file" :id="doc.key" accept=".pdf,.jpg,.jpeg,.png"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload(doc.key, $event)"
              />
              <p v-if="form[doc.key as keyof typeof form]" class="text-xs text-[#0A3A2F] mt-1">✓ {{ (form[doc.key as keyof typeof form] as File).name }}</p>
            </div>
          </CardContent>
        </PageCard>

        <!-- Submit -->
        <PageCard :class="allRequiredFilled ? 'border-[#0A3A2F]/20' : ''">
          <CardContent class="pt-5 space-y-4">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Validación</h3>
            <div class="space-y-1.5">
              <div v-for="field in ['Precio', 'Fecha', 'Vendedor', 'Contacto']" :key="field" class="flex items-center gap-2 text-xs">
                <CheckCircle2 :class="allRequiredFilled ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
                <span :class="allRequiredFilled ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">{{ field }}</span>
              </div>
            </div>
            <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
              :disabled="!allRequiredFilled || uploading" @click="submit"
            >
              {{ uploading ? 'Guardando...' : 'Confirmar Compra' }}
            </Button>
          </CardContent>
        </PageCard>
      </div>
    </div>
  </div>
</template>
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
