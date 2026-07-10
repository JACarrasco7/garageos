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
import AlertDescription from '@/Components/ui/alert/AlertDescription.vue'
import { Calculator, FileText, AlertCircle, CheckCircle2, Info } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  vehicleData: {
    co2_emissions?: number | null
    year?: number
  }
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed'])

const form = useForm({
  iedmt_paid: false,
  iedmt_amount: '',
  iedmt_file: null as File | null,
  itp_paid: false,
  itp_amount: '',
  itp_file: null as File | null,
  ivtm_paid: false,
  ivtm_amount: '',
  ivtm_file: null as File | null,
  tax_provider: '',
  tax_provider_cost: '',
  notes: '',
})

const uploading = ref(false)

const countryRates: Record<string, { vat: number; label: string }> = {
  DE: { vat: 19, label: 'Alemania' },
  FR: { vat: 20, label: 'Francia' },
  IT: { vat: 22, label: 'Italia' },
  NL: { vat: 21, label: 'Holanda' },
  ES: { vat: 21, label: 'España' },
}

const taxTypes = [
  { id: 'iedmt', label: 'IEDMT', description: 'Impuesto especial sobre medios de transporte', formField: 'iedmt' },
  { id: 'itp', label: 'ITP', description: 'Impuesto de transmisiones patrimoniales', formField: 'itp' },
  { id: 'ivtm', label: 'IVTM', description: 'Impuesto municipal de circulación', formField: 'ivtm' },
]

const canSubmit = computed(() => {
  return (form.iedmt_paid || form.itp_paid || form.ivtm_paid) &&
    (!form.iedmt_paid || form.iedmt_file) &&
    (!form.itp_paid || form.itp_file) &&
    (!form.ivtm_paid || form.ivtm_file)
})

const submit = () => {
  if (!canSubmit.value) return
  uploading.value = true
  const formData = new FormData()
  Object.keys(form.data()).forEach(key => {
    if (key.includes('_file') && form[key] instanceof File) formData.append(key, form[key])
    else if (form[key] !== null && form[key] !== '') formData.append(key, form[key])
  })
  formData.append('step', 'taxes')
  form.post(`/imports/${props.importId}/upload`, {
    forceFormData: true,
    onSuccess: () => { uploading.value = false; emit('step-completed') },
    onError: () => { uploading.value = false },
  })
}

const handleFileUpload = (event: Event, field: string) => {
  const target = event.target as HTMLInputElement
  if (target.files?.[0]) form[field] = target.files[0]
}
</script>

<template>
  <div class="space-y-6">
    <!-- Info banners -->
    <div class="grid gap-4 lg:grid-cols-2">
      <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 rounded-xl">
        <Info class="h-4 w-4 text-[#0A3A2F]" />
        <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
          <strong class="text-[#0A3A2F] dark:text-[#22C55E]">País origen:</strong> {{ countryRates[stepData?.origin_country || 'ES']?.label || 'España' }} ·
          <strong class="text-[#0A3A2F] dark:text-[#22C55E]">IVA:</strong> {{ countryRates[stepData?.origin_country || 'ES']?.vat || 21 }}%
        </AlertDescription>
      </Alert>
      <Alert class="bg-[#FF8000]/5 border-[#FF8000]/20 rounded-xl">
        <Calculator class="h-4 w-4 text-[#FF8000]" />
        <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
          <strong class="text-[#FF8000]">IEDMT:</strong> Basado en CO₂ ({{ vehicleData.co2_emissions || '?' }} g/km) ·
          <a href="https://www.boe.es/buscar/act.php?id=BOE-A-2023-12921" target="_blank" class="underline">Tramos BOE</a>
        </AlertDescription>
      </Alert>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left: Tax Types -->
      <div class="space-y-6">
        <PageCard v-for="tax in taxTypes" :key="tax.id">
          <CardHeader class="pb-3">
            <div class="flex items-center justify-between">
              <CardTitle class="flex items-center gap-2 text-base">
                <FileText class="h-4 w-4 text-[#0A3A2F]" />
                {{ tax.label }}
              </CardTitle>
              <div class="flex items-center gap-2">
                <Label :for="tax.formField + '_paid'" class="text-xs text-slate-500 cursor-pointer">Pagado</Label>
                <input :id="tax.formField + '_paid'" :checked="!!form[tax.formField + '_paid' as keyof typeof form]" type="checkbox"
                  class="h-4 w-4 accent-[#0A3A2F]" @change="(form[tax.formField + '_paid' as keyof typeof form] as any) = !(form[tax.formField + '_paid' as keyof typeof form] as any)" />
              </div>
            </div>
          </CardHeader>
          <CardContent class="space-y-4">
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ tax.description }}</p>
            <div v-if="form[tax.formField + '_paid' as keyof typeof form]" class="grid grid-cols-2 gap-4">
              <div class="space-y-2 col-span-2">
                <Label :for="tax.formField + '_amount'">Importe (€)</Label>
                <Input :id="tax.formField + '_amount'" :value="form[tax.formField + '_amount' as keyof typeof form] as string"
                  @input="(e: any) => (form[tax.formField + '_amount' as keyof typeof form] as any) = e.target.value"
                  placeholder="Ej. 1500" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2 col-span-2">
                <Label :for="tax.formField + '_file'">Justificante <span class="text-[#CC0000]">*</span></Label>
                <input type="file" :id="tax.formField + '_file'" accept=".pdf,.jpg,.jpeg,.png"
                  class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                  @change="handleFileUpload($event, tax.formField + '_file')"
                />
                <p v-if="form[tax.formField + '_file' as keyof typeof form]" class="text-xs text-[#0A3A2F] mt-1">✓ {{ (form[tax.formField + '_file' as keyof typeof form] as File).name }}</p>
              </div>
            </div>
          </CardContent>
        </PageCard>
      </div>

      <!-- Right: Gestoria + Submit -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Calculator class="h-4 w-4 text-[#0A3A2F]" />
              Gestión por Gestoría
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2 col-span-2">
                <Label for="tax_provider">Nombre</Label>
                <Input id="tax_provider" v-model="form.tax_provider" placeholder="Gestoría Import Autos S.L." class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2 col-span-2">
                <Label for="tax_provider_cost">Coste (€)</Label>
                <Input id="tax_provider_cost" v-model="form.tax_provider_cost" placeholder="500" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>
            <div class="space-y-2">
              <Label for="notes">Notas</Label>
              <Textarea id="notes" v-model="form.notes" rows="3" placeholder="Detalles sobre los pagos..." class="bg-white/60 dark:bg-white/5" />
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardContent class="pt-5 space-y-4">
            <div v-if="!canSubmit" class="flex items-center gap-2 text-xs text-[#CC0000]">
              <AlertCircle class="h-3.5 w-3.5" />
              <span>Marca al menos un impuesto como pagado y sube su justificante</span>
            </div>
            <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
              :disabled="!canSubmit || uploading" @click="submit"
            >
              {{ uploading ? 'Guardando...' : 'Confirmar Impuestos' }}
            </Button>
          </CardContent>
        </PageCard>

        <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 rounded-xl">
          <Calculator class="h-4 w-4 text-[#0A3A2F]" />
          <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
            <strong class="text-[#0A3A2F] dark:text-[#22C55E]">Enlaces:</strong>
            <a href="https://sede.agenciatributaria.gob.es/acciona05i/Inicio.html" target="_blank" class="underline ml-1">Modelo 576 AEAT</a>
          </AlertDescription>
        </Alert>
      </div>
    </div>
  </div>
</template>
