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
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible'
import { FileText, CheckCircle2, Info, ChevronDown, FileImage, Phone, ClipboardList } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
}

const props = defineProps<Props>()
const emit = defineEmits(['step-completed'])

const form = useForm({
  vehicle_notes: '',
  inspection_report: null as File | null,
  photos: [] as File[],
  seller_contact: '',
  seller_notes: '',
  additional_info: ''
})

const submitting = ref(false)

const openAccordions = ref({
  vehicle_info: true,
  reports: false,
  photos: false,
  contact: false
})

const accordionSections = [
  { key: 'vehicle_info', label: 'Información del Vehículo', icon: 'FileText', desc: 'Datos técnicos y notas' },
  { key: 'reports', label: 'Informes', icon: 'ClipboardList', desc: 'Reportes de inspección' },
  { key: 'photos', label: 'Fotografías', icon: 'FileImage', desc: 'Imágenes del vehículo' },
  { key: 'contact', label: 'Contacto con Vendedor', icon: 'Phone', desc: 'Información de contacto' },
]

const submit = () => {
  submitting.value = true
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key === 'photos' && form.photos.length > 0) {
      form.photos.forEach((file, index) => {
        formData.append(`photos[${index}]`, file)
      })
    } else if (key.includes('_file') && form[key] instanceof File) {
      formData.append(key, form[key])
    } else if (form[key] !== null && form[key] !== '' && form[key] !== false) {
      formData.append(key, form[key])
    }
  })

  // Si hay datos, enviar
  const hasData = form.vehicle_notes || form.seller_contact || form.photos.length > 0

  if (!hasData) {
    submitting.value = false
    return
  }

  form.post(`/imports/${props.importId}/vehicle-info`, {
    forceFormData: true,
    onSuccess: () => {
      submitting.value = false
      emit('step-completed')
    },
    onError: () => {
      submitting.value = false
    }
  })
}

const handleFileUpload = (field: string, event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files && input.files[0]) {
    form[field] = input.files[0]
  }
}

const handlePhotoUpload = (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files) {
    form.photos = Array.from(input.files)
  }
}

const toggleAccordion = (key: string) => {
  openAccordions.value[key] = !openAccordions.value[key]
}

const allRequiredFilled = computed(() => {
  return form.vehicle_notes || form.seller_contact || form.photos.length > 0
})
</script>

<template>
  <div class="space-y-6">
    <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 dark:bg-[#0A3A2F]/10 dark:border-[#0A3A2F]/30 rounded-xl">
      <Info class="h-4 w-4 text-[#0A3A2F] dark:text-[#22C55E]" />
      <AlertTitle class="text-[#0A3A2F] dark:text-[#22C55E] text-sm font-semibold">Información del Vehículo</AlertTitle>
      <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
        Detalles, informes y fotografías del vehículo seleccionado.
      </AlertDescription>
    </Alert>

    <!-- Accordions -->
    <div class="space-y-4">
      <div v-for="section in accordionSections" :key="section.key" class="rounded-lg border-2 bg-white/40 backdrop-blur-lg border-slate-200 dark:border-slate-700 transition-all">
        <Collapsible :open="openAccordions[section.key]" @update:open="(val) => openAccordions[section.key] = val">
          <CollapsibleTrigger class="flex w-full items-center justify-between p-4 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-full bg-[#0A3A2F]/10 flex items-center justify-center">
                <component :is="section.icon" class="h-5 w-5 text-[#0A3A2F]" />
              </div>
              <div>
                <span class="font-medium text-foreground text-sm">{{ section.label }}</span>
                <p class="text-xs text-muted-foreground">{{ section.desc }}</p>
              </div>
            </div>
            <ChevronDown :class="openAccordions[section.key] ? 'rotate-180' : ''" class="h-4 w-4 text-muted-foreground transition-transform" />
          </CollapsibleTrigger>

          <CollapsibleContent class="p-4 pt-0">
            <!-- Vehicle Info Section -->
            <div v-if="section.key === 'vehicle_info'" class="space-y-4 pt-4">
              <div class="space-y-2">
                <Label for="vehicle_notes">Notas del vehículo</Label>
                <Textarea id="vehicle_notes" v-model="form.vehicle_notes" rows="4" placeholder="Detalles técnicos, opciones extras, historial del vehículo..." class="bg-white/80 dark:bg-white/10 backdrop-blur" />
              </div>
            </div>

            <!-- Reports Section -->
            <div v-else-if="section.key === 'reports'" class="space-y-4 pt-4">
              <div class="space-y-2">
                <Label>Informe de inspección</Label>
                <input
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                  @change="handleFileUpload('inspection_report', $event)"
                />
                <p v-if="form.inspection_report" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.inspection_report.name }}</p>
              </div>

              <div class="space-y-2">
                <Label for="additional_info">Información adicional</Label>
                <Textarea id="additional_info" v-model="form.additional_info" rows="3" placeholder="Otros informes o documentos relevantes..." class="bg-white/80 dark:bg-white/10 backdrop-blur" />
              </div>
            </div>

            <!-- Photos Section -->
            <div v-else-if="section.key === 'photos'" class="space-y-4 pt-4">
              <div class="space-y-2">
                <Label>Fotografías del vehículo</Label>
                <input
                  type="file"
                  accept=".jpg,.jpeg,.png"
                  multiple
                  class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                  @change="handlePhotoUpload"
                />
                <p v-if="form.photos.length > 0" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.photos.length }} foto(s) seleccionada(s)</p>
              </div>
            </div>

            <!-- Contact Section -->
            <div v-else-if="section.key === 'contact'" class="space-y-4 pt-4">
              <div class="space-y-2">
                <Label for="seller_contact">Contacto del vendedor</Label>
                <Input id="seller_contact" v-model="form.seller_contact" placeholder="Nombre, teléfono, email, dirección..." class="bg-white/80 dark:bg-white/10 backdrop-blur" />
              </div>

              <div class="space-y-2">
                <Label for="seller_notes">Notas del contacto</Label>
                <Textarea id="seller_notes" v-model="form.seller_notes" rows="3" placeholder="Detalles de la conversación, condiciones, horarios..." class="bg-white/80 dark:bg-white/10 backdrop-blur" />
              </div>
            </div>
          </CollapsibleContent>
        </Collapsible>
      </div>
    </div>

    <!-- Submit -->
    <PageCard>
      <CardContent class="pt-5 space-y-4">
        <div class="space-y-2">
          <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Estado</h3>
          <div class="space-y-1.5">
            <div class="flex items-center gap-2 text-xs">
              <CheckCircle2 :class="form.vehicle_notes ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
              <span :class="form.vehicle_notes ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">Notas del vehículo</span>
            </div>
            <div class="flex items-center gap-2 text-xs">
              <CheckCircle2 :class="form.seller_contact ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
              <span :class="form.seller_contact ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">Contacto del vendedor</span>
            </div>
            <div class="flex items-center gap-2 text-xs">
              <CheckCircle2 :class="form.photos.length > 0 ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
              <span :class="form.photos.length > 0 ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">Fotografías adjuntas</span>
            </div>
          </div>
        </div>
        <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
          :disabled="submitting" @click="submit"
        >
          {{ submitting ? 'Guardando...' : 'Guardar Información' }}
        </Button>
        <p class="text-xs text-center text-slate-500 dark:text-slate-400">
          Al menos completa un campo para continuar
        </p>
      </CardContent>
    </PageCard>
  </div>
</template>
