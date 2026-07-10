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
import { FileText, CheckCircle2, Info, Clock, Calendar, Upload, AlertTriangle, ShieldCheck } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  itvDeadline: string | null
}

const props = defineProps<Props>()
const emit = defineEmits(['step-completed'])

const form = useForm({
  itv_date: '',
  itv_passed: false,
  itv_result: '',
  itv_certificate_file: null as File | null,
  matriculation_requested: false,
  matriculation_date: '',
  matriculation_number: '',
  new_plate_number: '',
  payment_2_amount: '',
  payment_2_reference: '',
  payment_2_proof_file: null as File | null,
  registration_notes: ''
})

const uploading = ref(false)

const daysUntilDeadline = computed(() => {
  if (!props.itvDeadline) return null
  const deadline = new Date(props.itvDeadline)
  const today = new Date()
  return Math.ceil((deadline.getTime() - today.getTime()) / (1000 * 60 * 60 * 24))
})

const deadlineStatus = computed(() => {
  const days = daysUntilDeadline.value
  if (days === null) return { color: 'bg-slate-500', text: 'Sin fecha límite' }
  if (days < 0) return { color: 'bg-red-600', text: 'Expirado' }
  if (days <= 7) return { color: 'bg-orange-600', text: `¡Solo ${days} días!` }
  if (days <= 14) return { color: 'bg-yellow-600', text: `${days} días restantes` }
  return { color: 'bg-green-600', text: `${days} días restantes` }
})

const allRequiredFilled = computed(() => {
  return form.itv_date && form.itv_passed && form.itv_certificate_file &&
         form.payment_2_amount && form.payment_2_reference && form.payment_2_proof_file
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

  form.post(`/imports/${props.importId}/registration`, {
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
    <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 dark:bg-[#0A3A2F]/10 dark:border-[#0A3A2F]/30 rounded-xl">
      <Info class="h-4 w-4 text-[#0A3A2F] dark:text-[#22C55E]" />
      <AlertTitle class="text-[#0A3A2F] dark:text-[#22C55E] text-sm font-semibold">ITV y Matriculación</AlertTitle>
      <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
        Realiza la ITV del vehículo y gestiona su matriculación en España.
      </AlertDescription>
    </Alert>

    <div v-if="itvDeadline" class="flex items-center gap-3 p-4 rounded-lg" :class="deadlineStatus.color.replace('bg-', 'bg-') + '/10 border border-' + deadlineStatus.color.replace('bg-', '') + '/20'">
      <Clock class="h-5 w-5" :class="deadlineStatus.color" />
      <div class="flex-1">
        <p class="text-sm font-medium text-slate-900 dark:text-white">Fecha límite ITV</p>
        <p class="text-xs text-slate-500 dark:text-slate-400">{{ deadlineStatus.text }}</p>
      </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <ShieldCheck class="h-4 w-4 text-[#0A3A2F]" />
              Inspección Técnica Vehicular (ITV)
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2 col-span-2">
                <Label for="itv_date">Fecha de ITV <span class="text-[#CC0000]">*</span></Label>
                <div class="relative">
                  <Calendar class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                  <Input id="itv_date" v-model="form.itv_date" type="date" class="pl-10 bg-white/60 dark:bg-white/5" />
                </div>
              </div>

              <div class="col-span-2 flex items-center gap-3 p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
                <input id="itv_passed" v-model="form.itv_passed" type="checkbox" class="h-4 w-4 accent-[#0A3A2F]" />
                <div class="flex-1">
                  <Label for="itv_passed" class="text-sm font-medium text-slate-900 dark:text-white">ITV Aprobada</Label>
                  <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Confirmar que el vehículo pasó la ITV</p>
                </div>
              </div>

              <div v-if="form.itv_passed" class="col-span-2 space-y-2">
                <Label for="itv_result">Resultado/Obsevaciones</Label>
                <Textarea id="itv_result" v-model="form.itv_result" rows="2" placeholder="Detalles del resultado ITV..." class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>

            <div v-if="form.itv_passed" class="space-y-2">
              <Label>Certificado ITV <span class="text-[#CC0000]">*</span></Label>
              <input
                type="file"
                accept=".pdf,.jpg,.jpeg,.png"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload('itv_certificate_file', $event)"
              />
              <p v-if="form.itv_certificate_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.itv_certificate_file.name }}</p>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <FileText class="h-4 w-4 text-[#0A3A2F]" />
              Matriculación
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
              <input id="matriculation_requested" v-model="form.matriculation_requested" type="checkbox" class="h-4 w-4 accent-[#0A3A2F]" />
              <div class="flex-1">
                <Label for="matriculation_requested" class="text-sm font-medium text-slate-900 dark:text-white">Matriculación solicitada</Label>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Gestión de matrícula en DGT</p>
              </div>
            </div>

            <div v-if="form.matriculation_requested" class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="matriculation_date">Fecha solicitud</Label>
                <Input id="matriculation_date" v-model="form.matriculation_date" type="date" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2">
                <Label for="matriculation_number">Nº expediente</Label>
                <Input id="matriculation_number" v-model="form.matriculation_number" placeholder="Ej: 2025/0001234" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2 col-span-2">
                <Label for="new_plate_number">Matrícula nueva</Label>
                <Input id="new_plate_number" v-model="form.new_plate_number" placeholder="Ej: 1234 BBB" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>
          </CardContent>
        </PageCard>
      </div>

      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Badge class="text-[10px] bg-[#0A3A2F]">50%</Badge>
              <span class="text-base">Pago 2: ITV y Matrícula</span>
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <Alert class="bg-[#FF8000]/5 border-[#FF8000]/20 dark:bg-[#FF8000]/10 dark:border-[#FF8000]/30">
              <AlertTriangle class="h-4 w-4 text-[#FF8000]" />
              <AlertTitle class="text-[#FF8000] text-xs font-semibold">Pagamiento obligatorio</AlertTitle>
              <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
                Este pago del 50% es obligatorio antes de la ITV y matriculación.
              </AlertDescription>
            </Alert>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="payment_2_amount">Importe (€) <span class="text-[#CC0000]">*</span></Label>
                <Input id="payment_2_amount" v-model="form.payment_2_amount" type="number" step="0.01" placeholder="Ej: 12500" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2">
                <Label for="payment_2_reference">Referencia <span class="text-[#CC0000]">*</span></Label>
                <Input id="payment_2_reference" v-model="form.payment_2_reference" placeholder="Ej: TRF-2025-002" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>

            <div class="space-y-2">
              <Label>Comprobante <span class="text-[#CC0000]">*</span></Label>
              <input
                type="file"
                accept=".pdf,.jpg,.jpeg,.png"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload('payment_2_proof_file', $event)"
              />
              <p v-if="form.payment_2_proof_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.payment_2_proof_file.name }}</p>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Upload class="h-4 w-4 text-[#0A3A2F]" />
              Notas
            </CardTitle>
          </CardHeader>
          <CardContent>
            <Textarea id="registration_notes" v-model="form.registration_notes" rows="3" placeholder="Notas sobre ITV, matriculación, etc." class="bg-white/60 dark:bg-white/5" />
          </CardContent>
        </PageCard>

        <PageCard :class="allRequiredFilled ? 'border-[#0A3A2F]/20' : ''">
          <CardContent class="pt-5 space-y-4">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Validación</h3>
            <div class="space-y-1.5">
              <div v-for="field in ['Fecha ITV', 'ITV aprobada', 'Certificado ITV', 'Importe 50%', 'Referencia', 'Comprobante']" :key="field" class="flex items-center gap-2 text-xs">
                <CheckCircle2 :class="allRequiredFilled ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
                <span :class="allRequiredFilled ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">{{ field }}</span>
              </div>
            </div>
            <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl aso h-10 text-sm font-medium"
              :disabled="!allRequiredFilled || uploading" @click="submit"
            >
              {{ uploading ? 'Guardando...' : 'Confirmar ITV y Matrícula' }}
            </Button>
          </CardContent>
        </PageCard>
      </div>
    </div>
  </div>
</template>
