<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Button from '@/Components/ui/button/Button.vue'
import Input from '@/Components/ui/input/Input.vue'
import Label from '@/Components/ui/label/Label.vue'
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
import { Search, Calendar, FileText, AlertCircle, CheckCircle2 } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  itvDeadline?: string | null
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed'])

const form = useForm({
  itv_station: '',
  itv_date: '',
  itv_time: '',
  itv_result: '',
  itv_certificate_file: null as File | null,
  homologation_required: false,
  homologation_provider: '',
  homologation_cost: '',
  notes: '',
})

const uploading = ref(false)

const itvStations = [
  { id: 'itv_01', name: 'ITV Madrid - Centro', city: 'Madrid' },
  { id: 'itv_02', name: 'ITV Barcelona - Norte', city: 'Barcelona' },
  { id: 'itv_03', name: 'ITV Valencia - Sur', city: 'Valencia' },
  { id: 'itv_04', name: 'ITV Sevilla - Este', city: 'Sevilla' },
  { id: 'itv_05', name: 'ITV Bilbao - Centro', city: 'Bilbao' },
]

const itvResults = [
  { id: 'passed', label: 'Favorable', color: 'text-[#0A3A2F]' },
  { id: 'passed_repairs', label: 'Favorable con reparaciones', color: 'text-[#FF8000]' },
  { id: 'failed', label: 'Desfavorable', color: 'text-[#CC0000]' },
]

const canSubmit = computed(() => form.itv_certificate_file && form.itv_result)

const submit = () => {
  uploading.value = true
  const formData = new FormData()
  Object.keys(form.data()).forEach(key => {
    if (key.includes('_file') && form[key] instanceof File) formData.append(key, form[key])
    else if (form[key] !== null && form[key] !== '') formData.append(key, form[key])
  })
  formData.append('step', 'itv_inspection')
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
    <!-- Deadline Alert -->
    <Alert v-if="itvDeadline" class="bg-[#FF8000]/5 border-[#FF8000]/20 rounded-xl">
      <Calendar class="h-4 w-4 text-[#FF8000]" />
      <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
        <strong class="text-[#FF8000]">Fecha límite:</strong> {{ new Date(itvDeadline).toLocaleDateString('es-ES') }} — 30 días desde llegada
      </AlertDescription>
    </Alert>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Search class="h-4 w-4 text-[#0A3A2F]" />
              Cita ITV
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label>Estación <span class="text-[#CC0000]">*</span></Label>
              <Select v-model="form.itv_station">
                <SelectTrigger class="bg-white/60 dark:bg-white/5"><SelectValue placeholder="Seleccionar" /></SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="s in itvStations" :key="s.id" :value="s.id">{{ s.name }} ({{ s.city }})</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="itv_date">Fecha <span class="text-[#CC0000]">*</span></Label>
                <Input id="itv_date" v-model="form.itv_date" type="date" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2">
                <Label for="itv_time">Hora</Label>
                <Input id="itv_time" v-model="form.itv_time" type="time" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <FileText class="h-4 w-4 text-[#0A3A2F]" />
              Resultado
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label>Resultado <span class="text-[#CC0000]">*</span></Label>
              <Select v-model="form.itv_result">
                <SelectTrigger class="bg-white/60 dark:bg-white/5"><SelectValue placeholder="Seleccionar" /></SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="r in itvResults" :key="r.id" :value="r.id">{{ r.label }}</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div class="space-y-2">
              <Label for="notes">Notas</Label>
              <textarea id="notes" v-model="form.notes" rows="3" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white/60 dark:bg-white/5 px-3 py-2 text-sm placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0A3A2F]/30" placeholder="Observaciones..." />
            </div>
          </CardContent>
        </PageCard>

        <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 rounded-xl">
          <Search class="h-4 w-4 text-[#0A3A2F]" />
          <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
            <strong class="text-[#0A3A2F] dark:text-[#22C55E]">Pedir cita:</strong> <a href="https://www.itv.es/itv-web/" target="_blank" class="underline text-[#0A3A2F] dark:text-[#22C55E]">itv.es</a> — Documentación: DNI, factura, CoC, permiso de circulación original.
          </AlertDescription>
        </Alert>
      </div>

      <!-- Right -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <CheckCircle2 class="h-4 w-4 text-[#0A3A2F]" />
              Certificado ITV
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <Alert v-if="!form.itv_certificate_file" class="bg-[#CC0000]/5 border-[#CC0000]/20 rounded-xl">
              <AlertCircle class="h-4 w-4 text-[#CC0000]" />
              <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">Sube el certificado para continuar</AlertDescription>
            </Alert>
            <div class="space-y-2">
              <Label for="itv_certificate_file">Certificado <span class="text-[#CC0000]">*</span></Label>
              <input type="file" id="itv_certificate_file" accept=".pdf,.jpg,.jpeg,.png"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload($event, 'itv_certificate_file')"
              />
              <p v-if="form.itv_certificate_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.itv_certificate_file.name }}</p>
            </div>
          </CardContent>
        </PageCard>

        <!-- Homologación -->
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <AlertCircle class="h-4 w-4 text-[#FF8000]" />
              Homologación
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center gap-2">
              <input id="homologation_required" v-model="form.homologation_required" type="checkbox" class="h-4 w-4 accent-[#0A3A2F]" />
              <Label for="homologation_required" class="text-sm">Requiere homologación</Label>
            </div>
            <div v-if="form.homologation_required" class="grid grid-cols-2 gap-4 pl-4 border-l-2 border-[#FF8000]/30">
              <div class="space-y-2 col-span-2">
                <Label>Proveedor</Label>
                <Input v-model="form.homologation_provider" placeholder="Gestoría ABC" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2 col-span-2">
                <Label>Coste estimado</Label>
                <Input v-model="form.homologation_cost" placeholder="800" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardContent class="pt-5">
            <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
              :disabled="!canSubmit || uploading" @click="submit"
            >
              {{ uploading ? 'Guardando...' : 'Confirmar ITV' }}
            </Button>
          </CardContent>
        </PageCard>
      </div>
    </div>
  </div>
</template>
