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
import AlertDescription from '@/Components/ui/alert/AlertDescription.vue'
import { FileCheck, FileText, AlertCircle, CheckCircle2, Info } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed'])

const form = useForm({
  dgt_provider: '',
  dgt_file_number: '',
  dgt_submission_date: '',
  dgt_submission_file: null as File | null,
  permit_circulation_file: null as File | null,
  vehicle_card_file: null as File | null,
  insurance_policy_file: null as File | null,
  notes: '',
})

const uploading = ref(false)

const requiredFiles = [
  { name: 'Justificante presentación DGT', field: 'dgt_submission_file' },
  { name: 'Permiso de circulación', field: 'permit_circulation_file' },
  { name: 'Tarjeta ITV', field: 'vehicle_card_file' },
  { name: 'Póliza de seguro', field: 'insurance_policy_file' },
]

const canSubmit = computed(() => form.dgt_file_number && requiredFiles.every(f => form[f.field as keyof typeof form]))

const submit = () => {
  uploading.value = true
  const formData = new FormData()
  Object.keys(form.data()).forEach(key => {
    if (key.includes('_file') && form[key] instanceof File) formData.append(key, form[key])
    else if (form[key]) formData.append(key, form[key])
  })
  formData.append('step', 'dgt_registration')
  form.post(`/imports/${props.importId}/upload`, {
    forceFormData: true,
    onSuccess: () => { uploading.value = false; emit('step-completed') },
    onError: () => { uploading.value = false },
  })
}

const handleFileUpload = (event: Event, field: string) => {
  const target = event.target as HTMLInputElement
  if (target.files?.[0]) form[field as keyof typeof form] = target.files[0]
}
</script>

<template>
  <div class="space-y-6">
    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <FileCheck class="h-4 w-4 text-[#0A3A2F]" />
              Presentación DGT
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label>Forma <span class="text-[#CC0000]">*</span></Label>
              <Select v-model="form.dgt_provider">
                <SelectTrigger class="bg-white/60 dark:bg-white/5"><SelectValue placeholder="Seleccionar" /></SelectTrigger>
                <SelectContent>
                  <SelectItem value="self">Presentación directa (DGT online)</SelectItem>
                  <SelectItem value="gestoria">A través de gestoría</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="dgt_file_number">Expediente DGT <span class="text-[#CC0000]">*</span></Label>
                <Input id="dgt_file_number" v-model="form.dgt_file_number" placeholder="2024-12345678" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2">
                <Label for="dgt_submission_date">Fecha presentación <span class="text-[#CC0000]">*</span></Label>
                <Input id="dgt_submission_date" v-model="form.dgt_submission_date" type="date" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <FileText class="h-4 w-4 text-[#0A3A2F]" />
              Notas
            </CardTitle>
          </CardHeader>
          <CardContent>
            <Textarea id="notes" v-model="form.notes" rows="3" placeholder="Detalles del proceso de matriculación..." class="bg-white/60 dark:bg-white/5" />
          </CardContent>
        </PageCard>
      </div>

      <!-- Right -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <CheckCircle2 class="h-4 w-4 text-[#0A3A2F]" />
              Documentos Obligatorios
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <Alert v-if="!canSubmit" class="bg-[#CC0000]/5 border-[#CC0000]/20 rounded-xl">
              <AlertCircle class="h-4 w-4 text-[#CC0000]" />
              <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
                Sube todos los documentos para continuar
              </AlertDescription>
            </Alert>
            <div v-for="doc in requiredFiles" :key="doc.field" class="space-y-2 pb-3 border-b border-slate-100 dark:border-slate-800 last:border-0">
              <Label class="text-sm">{{ doc.name }} <span class="text-[#CC0000]">*</span></Label>
              <input type="file" accept=".pdf,.jpg,.jpeg,.png"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload($event, doc.field)"
              />
              <p v-if="form[doc.field as keyof typeof form]" class="text-xs text-[#0A3A2F]">✓ {{ (form[doc.field as keyof typeof form] as File).name }}</p>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardContent class="pt-5">
            <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
              :disabled="!canSubmit || uploading" @click="submit"
            >
              {{ uploading ? 'Guardando...' : 'Confirmar Matriculación' }}
            </Button>
          </CardContent>
        </PageCard>

        <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 rounded-xl">
          <Info class="h-4 w-4 text-[#0A3A2F]" />
          <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
            <strong class="text-[#0A3A2F] dark:text-[#22C55E]">Documentos necesarios:</strong> DNI/NIE, factura de compra, justificante impuestos (IEDMT/ITP), certificado ITV, permiso circulación original, tarjeta ITV, póliza seguro.
          </AlertDescription>
        </Alert>

        <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 rounded-xl">
          <FileCheck class="h-4 w-4 text-[#0A3A2F]" />
          <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
            <strong class="text-[#0A3A2F] dark:text-[#22C55E]">Online:</strong>
            <a href="https://sede.dgt.gob.es/es/tramites-y-multas/vehiculo/matriculacion/" target="_blank" class="underline">Sede Electrónica DGT</a>
          </AlertDescription>
        </Alert>
      </div>
    </div>
  </div>
</template>
