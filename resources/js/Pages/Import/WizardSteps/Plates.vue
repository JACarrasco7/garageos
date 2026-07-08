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
import { CreditCard, CheckCircle2, Trophy, AlertCircle, Camera, Euro } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  newPlate?: string | null
}

const props = defineProps<Props>()

const emit = defineEmits(['step-completed', 'import-finished'])

const form = useForm({
  plates_provider: '',
  plates_cost: '',
  plates_installation_date: '',
  plates_photo_file: null as File | null,
  completed: false,
  final_notes: '',
})

const uploading = ref(false)

const platesProviders = [
  { id: 'taller', name: 'Taller oficial' },
  { id: 'shop', name: 'Tienda de accesorios' },
  { id: 'online', name: 'Proveedor online' },
]

const canSubmit = computed(() => form.plates_installation_date && form.plates_photo_file)

const submit = () => {
  uploading.value = true
  const formData = new FormData()
  Object.keys(form.data()).forEach(key => {
    if (key.includes('_file') && form[key] instanceof File) formData.append(key, form[key])
    else if (form[key]) formData.append(key, form[key])
  })
  formData.append('step', 'plates')
  formData.append('completed', 'true')
  form.post(`/imports/${props.importId}/upload`, {
    forceFormData: true,
    onSuccess: () => { uploading.value = false; emit('step-completed'); emit('import-finished') },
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
    <!-- Celebration Banner -->
    <Alert class="bg-[#0A3A2F]/10 border-[#0A3A2F]/20 rounded-xl">
      <Trophy class="h-5 w-5 text-[#0A3A2F]" />
      <AlertDescription class="text-[#0A3A2F] dark:text-[#22C55E] text-sm font-medium">
        ¡Último paso! Una vez colocadas las placas, tu vehículo estará matriculado en España.
      </AlertDescription>
    </Alert>

    <!-- New Plate Display -->
    <div v-if="newPlate" class="glass-panel rounded-xl p-6 text-center border border-[#0A3A2F]/20 bg-white/70 dark:bg-[#0f172a]/40 backdrop-blur-xl">
      <p class="text-xs text-slate-500 dark:text-slate-400 mb-2">Matrícula asignada</p>
      <p class="text-4xl font-bold tracking-[0.2em] text-[#0A3A2F] dark:text-[#22C55E]">{{ newPlate }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Left -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <CreditCard class="h-4 w-4 text-[#0A3A2F]" />
              Instalación
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label for="plates_provider">Proveedor</Label>
              <select id="plates_provider" v-model="form.plates_provider"
                class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white/60 dark:bg-white/5 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0A3A2F]/30">
                <option value="">Seleccionar...</option>
                <option v-for="p in platesProviders" :key="p.id" :value="p.id">{{ p.name }}</option>
              </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="plates_cost">Coste (€)</Label>
                <Input id="plates_cost" v-model="form.plates_cost" placeholder="35" class="bg-white/60 dark:bg-white/5" />
              </div>
              <div class="space-y-2">
                <Label for="plates_installation_date">Fecha instalación <span class="text-[#CC0000]">*</span></Label>
                <Input id="plates_installation_date" v-model="form.plates_installation_date" type="date" class="bg-white/60 dark:bg-white/5" />
              </div>
            </div>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Camera class="h-4 w-4 text-[#0A3A2F]" />
              Foto de las Placas
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <Alert v-if="!form.plates_photo_file" class="bg-[#FF8000]/5 border-[#FF8000]/20 rounded-xl">
              <AlertCircle class="h-4 w-4 text-[#FF8000]" />
              <AlertDescription class="text-xs text-slate-600 dark:text-slate-400">
                Foto obligatoria que muestre las placas delantera y trasera
              </AlertDescription>
            </Alert>
            <div class="space-y-2">
              <Label for="plates_photo_file">Foto <span class="text-[#CC0000]">*</span></Label>
              <input type="file" id="plates_photo_file" accept="image/*"
                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-[#0A3A2F]/10 file:text-[#0A3A2F] hover:file:bg-[#0A3A2F]/20 transition-colors"
                @change="handleFileUpload($event, 'plates_photo_file')"
              />
              <p v-if="form.plates_photo_file" class="text-xs text-[#0A3A2F] mt-1">✓ {{ form.plates_photo_file.name }}</p>
            </div>
          </CardContent>
        </PageCard>
      </div>

      <!-- Right -->
      <div class="space-y-6">
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Euro class="h-4 w-4 text-[#0A3A2F]" />
              Resumen de Costes
            </CardTitle>
          </CardHeader>
          <CardContent>
            <ul class="space-y-2 text-xs text-slate-500 dark:text-slate-400">
              <li class="flex justify-between"><span>Compra (documentación)</span><span>0-100€</span></li>
              <li class="flex justify-between"><span>Transporte</span><span>150-1.500€</span></li>
              <li class="flex justify-between"><span>ITV importación</span><span>60-80€</span></li>
              <li class="flex justify-between"><span>Impuestos (IEDMT+ITP+IVTM)</span><span>1.000-3.000€</span></li>
              <li class="flex justify-between"><span>Matriculación DGT</span><span>52€ + seguro</span></li>
              <li class="flex justify-between"><span>Placas físicas</span><span>30-50€</span></li>
              <li class="flex justify-between pt-2 border-t border-slate-200 dark:border-slate-700 font-medium text-slate-900 dark:text-white">
                <span>Total estimado</span><span>1.292-4.782€</span>
              </li>
            </ul>
          </CardContent>
        </PageCard>

        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <CheckCircle2 class="h-4 w-4 text-[#0A3A2F]" />
              Notas Finales
            </CardTitle>
          </CardHeader>
          <CardContent>
            <Textarea id="final_notes" v-model="form.final_notes" rows="3" placeholder="Comentarios finales sobre el proceso..." class="bg-white/60 dark:bg-white/5" />
          </CardContent>
        </PageCard>

        <PageCard>
          <CardContent class="pt-5">
            <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
              :disabled="!canSubmit || uploading" @click="submit"
            >
              {{ uploading ? 'Procesando...' : '🚗 Finalizar Importación' }}
            </Button>
          </CardContent>
        </PageCard>
      </div>
    </div>
  </div>
</template>
