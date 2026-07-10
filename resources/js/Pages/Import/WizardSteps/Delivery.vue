<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Button from '@/Components/ui/button/Button.vue'
import Input from '@/Components/ui/input/Input.vue'
import Label from '@/Components/ui/label/Label.vue'
import Textarea from '@/Components/ui/textarea/Textarea.vue'
import PageCard from '@/Components/PageCard.vue'
import CardHeader from '@/Components/ui/card/CardHeader.vue'
import CardTitle from '@/Components/ui/card/CardTitle.vue'
import CardContent from '@/Components/ui/card/CardContent.vue'
import Alert from '@/Components/ui/alert/Alert.vue'
import AlertTitle from '@/Components/ui/alert/AlertTitle.vue'
import AlertDescription from '@/Components/ui/alert/AlertDescription.vue'
import Badge from '@/Components/ui/badge/Badge.vue'
import { Truck, CheckCircle2, Info, Calendar, MapPin, BadgeCheck, DollarSign, FileCheck, Star } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
}

const props = defineProps<Props>()
const emit = defineEmits(['step-completed', 'import-finished'])

const form = useForm({
  delivery_date: '',
  delivery_location: '',
  delivery_confirmed: false,
  vehicle_delivered: false,
  client_signature: null as File | null,
  payment_3_amount: '',
  payment_3_reference: '',
  payment_3_proof_file: null as File | null,
  client_rating: 0,
  client_feedback: '',
  delivery_notes: ''
})

const uploading = ref(false)

const allRequiredFilled = computed(() => {
  return form.delivery_date && form.delivery_confirmed && form.vehicle_delivered &&
         form.payment_3_amount && form.payment_3_reference && form.payment_3_proof_file
})

const submit = () => {
  if (!allRequiredFilled.value) return

  uploading.value = true
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key.includes('_file') && form[key] instanceof File) {
      formData.append(key, form[key])
    } else if (form[key] !== null && form[key] !== '' && form[key] !== false) {
      formData.append(key, form[key])
    }
  })

  form.post(`/imports/${props.importId}/delivery`, {
    forceFormData: true,
    onSuccess: () => {
      uploading.value = false
      emit('step-completed')
      emit('import-finished')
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

const setRating = (rating: number) => {
  form.client_rating = rating
}
</script>

<template>
  <div class="space-y-6">
    <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 dark:bg-[#0A3A2F]/10 dark:border-[#0A3A2F]/30 rounded-xl">
      <Info class="h-4 w-4 text-[#0A3A2F] dark:text-[#22C55E]" />
      <AlertTitle class="text-[#0A3A2F] dark:text-[#22C55E] text-sm font-semibold">Entrega Final y Liquidación</AlertTitle>
      <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
        Confirma la entrega del vehículo y realiza el pago final del 30%.
      </AlertDescription>
    </Alert>

    <div class="grid gap-6 lg:grid-cols-2">
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Truck class="h-4 w-4 text-[#0A3A2F]" />
              Programación de Entrega
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2 col-span-2">
                <Label for="delivery_date">Fecha de entrega <span class="text-[#CC0000]">*</span></Label>
                <div class="relative">
                  <Calendar class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <Input id="delivery_date" v-model="form.delivery_date" type="date" class="pl-10 bg-white/60 dark:bg-white/5" />
                </div>
              </div>

              <div class="space-y-2 col-span-2">
                <Label for="delivery_location">Ubicación de entrega <span class="text-[#CC0000]">*</span></Label>
                <div class="relative">
                  <MapPin class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <Input id="delivery_location" v-model="form.delivery_location" placeholder="Ej: Calle Principal, Barcelona" class="pl-10 bg-white/60 dark:bg-white/5" />
                </div>
              </div>
            </div>

            <div class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
              <input id="delivery_confirmed" v-model="form.delivery_confirmed" type="checkbox" class="h-4 w-4 accent-[#0A3A2F]" />
              <div class="flex-1">
                <Label for="delivery_confirmed" class="text-sm font-medium text-slate-900 dark:text-white">Confirmar entrega</Label>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Confirmo la fecha y ubicación de entrega</p>
              </div>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <BadgeCheck class="h-4 w-4 text-[#0A3A2F]" />
              Confirmación de Recepción
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
              <input id="vehicle_delivered" v-model="form.vehicle_delivered" type="checkbox" class="h-4 w-4 accent-[#0A3A2F]" />
              <div class="flex-1">
                <Label for="vehicle_delivered" class="text-sm font-medium text-slate-900 dark:text-white">Vehículo recibido</Label>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Confirmo haber recibido el vehículo en condiciones correctas</p>
              </div>
            </div>

            <div v-if="form.vehicle_delivered" class="space-y-2">
              <Label>Firma de recepción</Label>
              <input
                type="file"
                accept=".jpg,.jpeg,.png"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload('client_signature', $event)"
              />
              <p v-if="form.client_signature" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.client_signature.name }}</p>
            </div>
          </CardContent>
        </PageCard>
      </div>

      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Badge class="text-[10px] bg-[#0A3A2F]">30%</Badge>
              <span class="text-base">Pago 3: Entrega Final</span>
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 dark:bg-[#0A3A2F]/10 dark:border-[#0A3A2F]/30">
              <DollarSign class="h-4 w-4 text-[#0A3A2F]" />
              <AlertTitle class="text-[#0A3A2F] text-xs font-semibold">Último pago pendiente</AlertTitle>
              <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
                El pago del 30% restante es obligatorio antes de la entrega.
              </AlertDescription>
            </Alert>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="payment_3_amount">Importe (€) <span class="text-[#CC0000]">*</span></Label>
                <Input id="payment_3_amount" v-model="form.payment_3_amount" type="number" step="0.01" placeholder="Ej: 7500" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2">
                <Label for="payment_3_reference">Referencia <span class="text-[#CC0000]">*</span></Label>
                <Input id="payment_3_reference" v-model="form.payment_3_reference" placeholder="Ej: TRF-2025-003" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>

            <div class="space-y-2">
              <Label>Comprobante <span class="text-[#CC0000]">*</span></Label>
              <input
                type="file"
                accept=".pdf,.jpg,.jpeg,.png"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload('payment_3_proof_file', $event)"
              />
              <p v-if="form.payment_3_proof_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.payment_3_proof_file.name }}</p>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Star class="h-4 w-4 text-[#0A3A2F]" />
              Valoración del Servicio
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center gap-2 justify-center">
              <button v-for="star in 5" :key="star"
                @click="setRating(star)"
                class="transition-transform hover:scale-110"
              >
                <Star class="h-6 w-6"
                  :class="star <= form.client_rating ? 'fill-yellow-400 text-yellow-400' : 'text-slate-300'"
                />
              </button>
            </div>

            <div class="space-y-2">
              <Label for="client_feedback">Comentarios</Label>
              <Textarea id="client_feedback" v-model="form.client_feedback" rows="2" placeholder="¿Qué te pareció nuestro servicio?" class="bg-white/60 dark:bg-white/5" />
            </div>

            <div class="space-y-2">
              <Label for="delivery_notes">Notas de entrega</Label>
              <Textarea id="delivery_notes" v-model="form.delivery_notes" rows="2" placeholder="Notas adicionales sobre la entrega..." class="bg-white/60 dark:bg-white/5" />
            </div>
          </CardContent>
        </PageCard>

        <PageCard :class="allRequiredFilled ? 'border-[#0A3A2F]/20' : ''">
          <CardContent class="pt-5 space-y-4">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Validación</h3>
            <div class="space-y-1.5">
              <div v-for="field in ['Fecha de entrega', 'Confirmación', 'Vehículo recibido', 'Importe 30%', 'Referencia', 'Comprobante']" :key="field" class="flex items-center gap-2 text-xs">
                <CheckCircle2 :class="allRequiredFilled ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
                <span :class="allRequiredFilled ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">{{ field }}</span>
              </div>
            </div>
            <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
              :disabled="!allRequiredFilled || uploading" @click="submit"
            >
              {{ uploading ? 'Finalizando...' : 'Confirmar Entrega y Finalizar' }}
            </Button>
          </CardContent>
        </PageCard>
      </div>
    </div>
  </div>
</template>
