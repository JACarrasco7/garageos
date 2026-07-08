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
import Textarea from '@/Components/ui/textarea/Textarea.vue'
import PageCard from '@/Components/PageCard.vue'
import CardHeader from '@/Components/ui/card/CardHeader.vue'
import CardTitle from '@/Components/ui/card/CardTitle.vue'
import CardContent from '@/Components/ui/card/CardContent.vue'
import Alert from '@/Components/ui/alert/Alert.vue'
import AlertDescription from '@/Components/ui/alert/AlertDescription.vue'
import { Truck, MapPin, FileText, AlertCircle } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  transportEvents?: any[]
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed'])

const form = useForm({
  transport_type: '',
  transport_provider: '',
  transport_cost: '',
  transport_eta: '',
  transport_date: '',
  insurance_file: null as File | null,
  tracking_number: '',
  notes: '',
})

const uploading = ref(false)

const transportProviders = [
  { id: 'clicktrans', name: 'ClickTrans' },
  { id: 'uship', name: 'uShip' },
  { id: 'direct', name: 'Transporte directo' },
  { id: 'self', name: 'Conducirlo yo mismo' },
]

const transportTypes = [
  { id: 'temporary_plates', name: 'Placas temporales' },
  { id: 'flatbed', name: 'Cama baja' },
  { id: 'open_trailer', name: 'Remolque abierto' },
  { id: 'enclosed_trailer', name: 'Remolque cerrado' },
]

const canSubmit = computed(() => form.transport_type && form.transport_provider && form.transport_cost && form.insurance_file)

const submit = () => {
  uploading.value = true
  const formData = new FormData()
  Object.keys(form.data()).forEach(key => {
    if (key.includes('_file') && form[key] instanceof File) {
      formData.append(key, form[key])
    } else if (form[key]) {
      formData.append(key, form[key])
    }
  })
  formData.append('step', 'transport')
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
    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Truck class="h-4 w-4 text-[#0A3A2F]" />
              Tipo y Proveedor
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label>Tipo <span class="text-[#CC0000]">*</span></Label>
              <Select v-model="form.transport_type">
                <SelectTrigger class="bg-white/60 dark:bg-white/5"><SelectValue placeholder="Seleccionar" /></SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="t in transportTypes" :key="t.id" :value="t.id">{{ t.name }}</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div class="space-y-2">
              <Label>Proveedor <span class="text-[#CC0000]">*</span></Label>
              <Select v-model="form.transport_provider">
                <SelectTrigger class="bg-white/60 dark:bg-white/5"><SelectValue placeholder="Seleccionar" /></SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="p in transportProviders" :key="p.id" :value="p.id">{{ p.name }}</SelectItem>
                </SelectContent>
              </Select>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="transport_cost">Coste (€) <span class="text-[#CC0000]">*</span></Label>
                <Input id="transport_cost" v-model="form.transport_cost" placeholder="500" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2">
                <Label for="transport_eta">Llegada estimada <span class="text-[#CC0000]">*</span></Label>
                <Input id="transport_eta" v-model="form.transport_eta" type="date" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <MapPin class="h-4 w-4 text-[#0A3A2F]" />
              Tracking y Notas
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="tracking_number">Nº seguimiento</Label>
                <Input id="tracking_number" v-model="form.tracking_number" placeholder="TRK123456789" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2">
                <Label for="transport_date">Recogida</Label>
                <Input id="transport_date" v-model="form.transport_date" type="date" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>
            <div class="space-y-2">
              <Label for="notes">Notas</Label>
              <Textarea id="notes" v-model="form.notes" rows="3" placeholder="Instrucciones para el conductor..." class="bg-white/60 dark:bg-white/5" />
            </div>
          </CardContent>
        </PageCard>
      </div>

      <!-- Right -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <FileText class="h-4 w-4 text-[#0A3A2F]" />
              Seguro de Transporte
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <Alert class="bg-[#FF8000]/5 border-[#FF8000]/20 rounded-xl">
              <AlertCircle class="h-4 w-4 text-[#FF8000]" />
              <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
                Obligatorio: seguro que cubra transporte internacional
              </AlertDescription>
            </Alert>
            <div class="space-y-2">
              <Label for="insurance_file">Certificado <span class="text-[#CC0000]">*</span></Label>
              <input type="file" id="insurance_file"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload($event, 'insurance_file')"
              />
              <p v-if="form.insurance_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.insurance_file.name }}</p>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardContent class="pt-5 space-y-4">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Resumen</h3>
            <div class="space-y-1.5 text-xs text-slate-500 dark:text-slate-400">
              <p v-if="form.transport_type">Tipo: {{ transportTypes.find(t => t.id === form.transport_type)?.name }}</p>
              <p v-if="form.transport_provider">Proveedor: {{ transportProviders.find(p => p.id === form.transport_provider)?.name }}</p>
              <p v-if="form.transport_eta">Llegada estimada: {{ form.transport_eta }}</p>
            </div>
            <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
              :disabled="!canSubmit || uploading" @click="submit"
            >
              {{ uploading ? 'Guardando...' : 'Confirmar Transporte' }}
            </Button>
          </CardContent>
        </PageCard>

        <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 rounded-xl">
          <Truck class="h-4 w-4 text-[#0A3A2F]" />
          <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
            <strong class="text-[#0A3A2F] dark:text-[#22C55E]">Tip:</strong> Solicita placas temporales (Ausfuhrkennzeichen) en la Zulassungsstelle alemana. Incluyen seguro por 1 mes.
          </AlertDescription>
        </Alert>
      </div>
    </div>
  </div>
</template>
