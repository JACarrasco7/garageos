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
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible'
import { FileText, CheckCircle2, Info, Upload, ShoppingCart, User, FileSpreadsheet, ChevronDown, ChevronRight, CreditCard, Truck } from 'lucide-vue-next'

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
  // Transacción de Compra
  purchase_price_eur: '',
  purchase_date: '',
  payment_method: 'transfer',
  purchase_receipt: null as File | null,

  // Documentación Alemana
  kaufvertrag_file: null as File | null,
  fahrzeugschein_file: null as File | null,
  fahrzeugbrief_file: null as File | null,
  export_certificate_file: null as File | null,

  // Logística
  transport_company: '',
  transport_date: '',
  transport_insurance: false,
  transport_insurance_file: null as File | null,

  // Placas Temporales
  temporary_plate_number: '',
  temporary_plate_expiry: '',
  temporary_plate_insurance_file: null as File | null,

  purchase_notes: ''
})

const uploading = ref(false)
const openAccordions = ref({
  transaction: true,
  documents: false,
  logistics: false,
  plates: false
})

const paymentMethods = [
  { id: 'transfer', name: 'Transferencia bancaria' },
  { id: 'cash', name: 'Efectivo' },
]

const accordionSections = [
  { key: 'transaction', label: 'Transacción de Compra', icon: 'ShoppingCart', desc: 'Datos de la compra al vendedor', required: true },
  { key: 'documents', label: 'Documentación Alemana', icon: 'FileText', desc: 'Papers originales del vehículo', required: true },
  { key: 'logistics', label: 'Logística', icon: 'Truck', desc: 'Transporte y seguro', required: false },
  { key: 'plates', label: 'Placas Temporales', icon: 'CreditCard', desc: 'Ausfuhrkennzeichen', required: false },
]

const transactionFields = computed(() => {
  return [
    { name: 'Precio de compra', value: form.purchase_price_eur },
    { name: 'Fecha de compra', value: form.purchase_date },
    { name: 'Método de pago', value: form.payment_method },
    { name: 'Recibo de compra', value: form.purchase_receipt },
  ]
})

const documentsFields = computed(() => {
  return [
    { name: 'Contrato de compraventa (Kaufvertrag)', value: form.kaufvertrag_file },
    { name: 'Permiso circulación (Fahrzeugschein)', value: form.fahrzeugschein_file },
    { name: 'Título propiedad (Fahrzeugbrief)', value: form.fahrzeugbrief_file },
  ]
})

const logisticsFields = computed(() => {
  return [
    { name: 'Transportista', value: form.transport_company },
    { name: 'Fecha de recogida', value: form.transport_date },
  ]
})

const platesFields = computed(() => {
  return [
    { name: 'Número de placa', value: form.temporary_plate_number },
    { name: 'Fecha caducidad', value: form.temporary_plate_expiry },
  ]
})

const allRequiredFilled = computed(() => {
  return transactionFields.value.every(f => f.value) &&
         documentsFields.value.every(f => f.value)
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

const toggleAccordion = (key: string) => {
  openAccordions.value[key] = !openAccordions.value[key]
}
</script>

<template>
  <div class="space-y-6">
    <!-- Vehicle Info Alert -->
    <Alert v-if="vehicleDetails" class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 dark:bg-[#0A3A2F]/10 dark:border-[#0A3A2F]/30 rounded-xl">
      <Info class="h-4 w-4 text-[#0A3A2F] dark:text-[#22C55E]" />
      <AlertTitle class="text-[#0A3A2F] dark:text-[#22C55E] text-sm font-semibold">Vehículo a Comprar</AlertTitle>
      <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
        {{ vehicleDetails.brand }} {{ vehicleDetails.model }} ({{ vehicleDetails.year }}) · VIN: {{ vehicleDetails.vin }}
      </AlertDescription>
    </Alert>

    <!-- Accordions -->
    <div class="space-y-4">
      <div v-for="section in accordionSections" :key="section.key" class="rounded-lg border">
        <Collapsible :open="openAccordions[section.key]" @open-change="() => toggleAccordion(section.key)">
          <CollapsibleTrigger class="flex w-full items-center justify-between p-4 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
            <div class="flex items-center gap-3">
              <component :is="section.icon" class="h-5 w-5 text-[#0A3A2F]" />
              <div>
                <div class="flex items-center gap-2">
                  <span class="font-medium text-foreground">{{ section.label }}</span>
                  <Badge v-if="section.required" class="text-[10px] bg-[#CC0000]/10 text-[#CC0000] border-[#CC0000]/20">Obligatorio</Badge>
                </div>
                <p class="text-xs text-muted-foreground">{{ section.desc }}</p>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <CheckCircle2
                v-if="section.key === 'transaction' && transactionFields.every(f => f.value)"
                class="h-4 w-4 text-green-600"
              />
              <CheckCircle2
                v-else-if="section.key === 'documents' && documentsFields.every(f => f.value)"
                class="h-4 w-4 text-green-600"
              />
              <ChevronDown
                :class="openAccordions[section.key] ? 'rotate-180' : ''"
                class="h-4 w-4 text-muted-foreground transition-transform"
              />
            </div>
          </CollapsibleTrigger>

          <CollapsibleContent class="p-4 pt-0">
            <!-- Transaction Section -->
            <div v-if="section.key === 'transaction'" class="space-y-4 pt-4">
              <div class="grid grid-cols-2 gap-4">
                <div class="space-y-2 col-span-2">
                  <Label for="purchase_price_eur">Precio pagado (€) <span class="text-[#CC0000]">*</span></Label>
                  <Input id="purchase_price_eur" v-model="form.purchase_price_eur" type="number" step="0.01" placeholder="Ej: 25000" class="bg-white/60 dark:bg-white/5" />
                </div>
                <div class="space-y-2 col-span-2">
                  <Label for="purchase_date">Fecha de compra <span class="text-[#CC0000]">*</span></Label>
                  <Input id="purchase_date" v-model="form.purchase_date" type="date" class="bg-white/60 dark:bg-white/5" />
                </div>
                <div class="space-y-2 col-span-2">
                  <Label for="payment_method">Método de pago <span class="text-[#CC0000]">*</span></Label>
                  <Select v-model="form.payment_method">
                    <SelectTrigger class="bg-white/60 dark:bg-white/5">
                      <SelectValue placeholder="Seleccionar" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem v-for="m in paymentMethods" :key="m.id" :value="m.id">{{ m.name }}</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
              </div>

              <div class="space-y-2">
                <Label for="purchase_receipt">Recibo de compra <span class="text-[#CC0000]">*</span></Label>
                <input
                  type="file"
                  id="purchase_receipt"
                  accept=".pdf,.jpg,.jpeg,.png"
                  class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                  @change="handleFileUpload('purchase_receipt', $event)"
                />
                <p v-if="form.purchase_receipt" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.purchase_receipt.name }}</p>
              </div>
            </div>

            <!-- Documents Section -->
            <div v-else-if="section.key === 'documents'" class="space-y-4 pt-4">
              <div class="space-y-4">
                <div class="space-y-2">
                  <Label>Contrato de compraventa (Kaufvertrag) <span class="text-[#CC0000]">*</span></Label>
                  <input
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                    @change="handleFileUpload('kaufvertrag_file', $event)"
                  />
                  <p v-if="form.kaufvertrag_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.kaufvertrag_file.name }}</p>
                </div>

                <div class="space-y-2">
                  <Label>Permiso circulación (Fahrzeugschein) <span class="text-[#CC0000]">*</span></Label>
                  <input
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                    @change="handleFileUpload('fahrzeugschein_file', $event)"
                  />
                  <p v-if="form.fahrzeugschein_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.fahrzeugschein_file.name }}</p>
                </div>

                <div class="space-y-2">
                  <Label>Título propiedad (Fahrzeugbrief) <span class="text-[#CC0000]">*</span></Label>
                  <input
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                    @change="handleFileUpload('fahrzeugbrief_file', $event)"
                  />
                  <p v-if="form.fahrzeugbrief_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.fahrzeugbrief_file.name }}</p>
                </div>

                <div class="space-y-2">
                  <Label>Certificado de baja temporal (opcional)</Label>
                  <input
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                    @change="handleFileUpload('export_certificate_file', $event)"
                  />
                  <p v-if="form.export_certificate_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.export_certificate_file.name }}</p>
                </div>
              </div>
            </div>

            <!-- Logistics Section -->
            <div v-else-if="section.key === 'logistics'" class="space-y-4 pt-4">
              <div class="grid grid-cols-2 gap-4">
                <div class="space-y-2 col-span-2">
                  <Label for="transport_company">Empresa transportista</Label>
                  <Input id="transport_company" v-model="form.transport_company" placeholder="Ej: Transportes Internacionales S.L." class="bg-white/60 dark:bg-white/5" />
                </div>
                <div class="space-y-2">
                  <Label for="transport_date">Fecha de recogida</Label>
                  <Input id="transport_date" v-model="form.transport_date" type="date" class="bg-white/60 dark:bg-white/5" />
                </div>
                <div class="space-y-2 flex items-center pt-6">
                  <input id="transport_insurance" v-model="form.transport_insurance" type="checkbox" class="h-4 w-4 accent-[#0A3A2F]" />
                  <Label for="transport_insurance" class="text-sm font-medium ml-2">Seguro de transporte</Label>
                </div>
              </div>

              <div v-if="form.transport_insurance" class="space-y-2">
                <Label>Póliza de seguro de transporte</Label>
                <input
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                  @change="handleFileUpload('transport_insurance_file', $event)"
                />
                <p v-if="form.transport_insurance_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.transport_insurance_file.name }}</p>
              </div>
            </div>

            <!-- Plates Section -->
            <div v-else-if="section.key === 'plates'" class="space-y-4 pt-4">
              <Alert class="bg-[#FF8000]/5 border-[#FF8000]/20 dark:bg-[#FF8000]/10 dark:border-[#FF8000]/30">
                <Info class="h-4 w-4 text-[#FF8000]" />
                <AlertTitle class="text-[#FF8000] text-sm font-semibold">Ausfuhrkennzeichen</AlertTitle>
                <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
                  Placas temporales para exportar el vehículo de Alemania a España. Necesario para circular por Europa.
                </AlertDescription>
              </Alert>

              <div class="grid grid-cols-2 gap-4">
                <div class="space-y-2">
                  <Label for="temporary_plate_number">Número de placa</Label>
                  <Input id="temporary_plate_number" v-model="form.temporary_plate_number" placeholder="Ej: 04-A-1234" class="bg-white/60 dark:bg-white/5" />
                </div>
                <div class="space-y-2">
                  <Label for="temporary_plate_expiry">Fecha caducidad</Label>
                  <Input id="temporary_plate_expiry" v-model="form.temporary_plate_expiry" type="date" class="bg-white/60 dark:bg-white/5" />
                </div>
              </div>

              <div class="space-y-2">
                <Label>Carta verde / Seguro placa temporal</Label>
                <input
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                  @change="handleFileUpload('temporary_plate_insurance_file', $event)"
                />
                <p v-if="form.temporary_plate_insurance_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.temporary_plate_insurance_file.name }}</p>
              </div>
            </div>
          </CollapsibleContent>
        </Collapsible>
      </div>
    </div>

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

    <!-- Validation and Submit -->
    <PageCard :class="allRequiredFilled ? 'border-[#0A3A2F]/20' : ''">
      <CardContent class="pt-5 space-y-4">
        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Validación</h3>
        <div class="space-y-1.5">
          <div v-for="field in transactionFields" :key="field.name" class="flex items-center gap-2 text-xs">
            <CheckCircle2 :class="field.value ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
            <span :class="field.value ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">{{ field.name }}</span>
          </div>
          <div v-for="field in documentsFields" :key="field.name" class="flex items-center gap-2 text-xs">
            <CheckCircle2 :class="field.value ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
            <span :class="field.value ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">{{ field.name }}</span>
          </div>
        </div>
        <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
          :disabled="!allRequiredFilled || uploading" @click="submit"
        >
          {{ uploading ? 'Guardando...' : 'Confirmar Compra y Salida' }}
        </Button>
      </CardContent>
    </PageCard>
  </div>
</template>
