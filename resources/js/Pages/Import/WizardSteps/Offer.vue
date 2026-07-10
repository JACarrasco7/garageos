<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import PageCard from '@/Components/PageCard.vue'
import CardHeader from '@/Components/ui/card/CardHeader.vue'
import CardTitle from '@/Components/ui/card/CardTitle.vue'
import CardContent from '@/Components/ui/card/CardContent.vue'
import Badge from '@/Components/ui/badge/Badge.vue'
import Alert from '@/Components/ui/alert/Alert.vue'
import AlertTitle from '@/Components/ui/alert/AlertTitle.vue'
import AlertDescription from '@/Components/ui/alert/AlertDescription.vue'
import Button from '@/Components/ui/button/Button.vue'
import Input from '@/Components/ui/input/Input.vue'
import Label from '@/Components/ui/label/Label.vue'
import { Car, ExternalLink, Info, MapPin, Calendar, Plus, CheckCircle2, User } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
  vehicleDetails?: {
    vin: string
    brand: string
    model: string
    year: string
    budget: string
    preferences: string
    targetLocation: string
  }
}

const props = defineProps<Props>()
const emit = defineEmits(['step-completed'])

const form = useForm({
  selected_importer_id: '' as string | number,
  listings: [] as any[]
})

const submitting = ref(false)
const showAddListing = ref(false)
const newListing = ref({
  url: '',
  title: '',
  dealer: '',
  price: '',
  mileage: '',
  year: '',
  location: ''
})

const importers = computed(() => {
  return [
    { id: 1, name: 'Importador Premium', rating: 4.8, completed: 125, avatar: 'IP' },
    { id: 2, name: 'MotorExpert Import', rating: 4.9, completed: 89, avatar: 'ME' },
    { id: 3, name: 'EuroCar Direct', rating: 4.7, completed: 156, avatar: 'EC' }
  ]
})

const vehicleListings = computed(() => {
  return props.stepData?.listings || form.listings
})

const hasListing = computed(() => {
  return props.stepData?.listing_url || vehicleListings.value.length > 0
})

const goToListing = (url: string) => {
  window.open(url, '_blank')
}

const addListing = () => {
  if (newListing.value.url && newListing.value.title) {
    form.listings.push({
      id: Date.now(),
      ...newListing.value
    })
    newListing.value = {
      url: '',
      title: '',
      dealer: '',
      price: '',
      mileage: '',
      year: '',
      location: ''
    }
    showAddListing.value = false
  }
}

const removeListing = (id: number) => {
  form.listings = form.listings.filter(l => l.id !== id)
}

const allRequiredFilled = computed(() => {
  return form.selected_importer_id
})

const submit = () => {
  if (!allRequiredFilled.value) return

  submitting.value = true
  const formData = new FormData()

  Object.keys(form.data()).forEach(key => {
    if (key === 'listings' && form.listings.length > 0) {
      formData.append(key, JSON.stringify(form.listings))
    } else if (form[key] !== null && form[key] !== '' && form[key] !== false) {
      formData.append(key, form[key])
    }
  })

  form.post(`/imports/${props.importId}/offer`, {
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
</script>

<template>
  <div class="space-y-6">
    <!-- Alerta principal -->
    <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 dark:bg-[#0A3A2F]/10 dark:border-[#0A3A2F]/30 rounded-xl">
      <Info class="h-4 w-4 text-[#0A3A2F] dark:text-[#22C55E]" />
      <AlertTitle class="text-[#0A3A2F] dark:text-[#22C55E] text-sm font-semibold">Configura tu Importación</AlertTitle>
      <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
        Elige tu importador y añade los anuncios de vehículos que te interesan.
      </AlertDescription>
    </Alert>

    <div class="grid gap-6 lg:grid-cols-3">
      <!-- Columna 1: Selector de Importador -->
      <PageCard class="lg:col-span-1">
        <CardHeader class="pb-3">
          <CardTitle class="flex items-center gap-2 text-base">
            <User class="h-4 w-4 text-[#0A3A2F]" />
            Elige Importador
          </CardTitle>
        </CardHeader>
        <CardContent class="space-y-3">
          <div v-for="importer in importers" :key="importer.id"
            class="p-4 rounded-lg border-2 cursor-pointer transition-all"
            :class="form.selected_importer_id === importer.id
              ? 'border-[#0A3A2F] bg-[#0A3A2F]/5 dark:bg-[#0A3A2F]/10'
              : 'border-slate-200 dark:border-slate-700 hover:border-slate-300 dark:hover:border-slate-600'"
            @click="form.selected_importer_id = importer.id"
          >
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-full bg-[#0A3A2F]/10 flex items-center justify-center text-[#0A3A2F] font-bold text-sm">
                {{ importer.avatar }}
              </div>
              <div class="flex-1">
                <p class="text-sm font-medium text-slate-900 dark:text-white">{{ importer.name }}</p>
                <div class="flex items-center gap-2 mt-1">
                  <span class="text-xs text-slate-500 dark:text-slate-400">★ {{ importer.rating }}</span>
                  <span class="text-xs text-slate-400">•</span>
                  <span class="text-xs text-slate-500 dark:text-slate-400">{{ importer.completed }} importaciones</span>
                </div>
              </div>
              <CheckCircle2 v-if="form.selected_importer_id === importer.id" class="h-5 w-5 text-[#0A3A2F]" />
            </div>
          </div>
        </CardContent>
      </PageCard>

      <div class="lg:col-span-2 space-y-6">
        <!-- Columna 2: Detalles del Cliente -->
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <Car class="h-4 w-4 text-[#0A3A2F]" />
              Tu Búsqueda
            </CardTitle>
          </CardHeader>
        <CardContent class="space-y-4">
          <div v-if="vehicleDetails">
            <div class="grid grid-cols-2 gap-3">
              <div class="p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
                <p class="text-xs text-slate-500 dark:text-slate-400">Marca</p>
                <p class="font-semibold text-slate-900 dark:text-white">{{ vehicleDetails.brand }}</p>
              </div>
              <div class="p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
                <p class="text-xs text-slate-500 dark:text-slate-400">Modelo</p>
                <p class="font-semibold text-slate-900 dark:text-white">{{ vehicleDetails.model }}</p>
              </div>
              <div class="p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
                <p class="text-xs text-slate-500 dark:text-slate-400">Año</p>
                <p class="font-semibold text-slate-900 dark:text-white">{{ vehicleDetails.year }}</p>
              </div>
              <div class="p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
                <p class="text-xs text-slate-500 dark:text-slate-400">VIN</p>
                <p class="font-semibold text-slate-900 dark:text-white font-mono text-sm">{{ vehicleDetails.vin }}</p>
              </div>
              <div class="p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
                <p class="text-xs text-slate-500 dark:text-slate-400">Presupuesto</p>
                <p class="font-semibold text-slate-900 dark:text-white">{{ vehicleDetails.budget }}</p>
              </div>
              <div class="p-3 bg-slate-50 dark:bg-white/5 rounded-lg">
                <p class="text-xs text-slate-500 dark:text-slate-400">Ubicación</p>
                <div class="flex items-center gap-1">
                  <MapPin class="h-3 w-3 text-slate-500" />
                  <p class="font-semibold text-slate-900 dark:text-white">{{ vehicleDetails.targetLocation }}</p>
                </div>
              </div>
            </div>

            <div v-if="vehicleDetails.preferences" class="p-3 bg-[#0A3A2F]/5 dark:bg-[#0A3A2F]/10 rounded-lg">
              <p class="text-xs text-slate-500 dark:text-slate-400 mb-1">Preferencias</p>
              <p class="text-sm text-slate-900 dark:text-white">{{ vehicleDetails.preferences }}</p>
            </div>
          </div>
          <div v-else class="p-6 text-center text-slate-500 dark:text-slate-400">
            <p>No hay detalles disponibles</p>
          </div>
        </CardContent>
      </PageCard>

        <!-- Columna 3: Anuncios Propuestos -->
        <PageCard v-if="hasListing">
          <CardHeader class="flex items-center justify-between pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <ExternalLink class="h-4 w-4 text-[#0A3A2F]" />
              Anuncios Propuestos
            </CardTitle>
            <Button size="sm" variant="outline" class="gap-2" @click="showAddListing = !showAddListing">
              <Plus class="h-3.5 w-3.5" />
              Añadir
            </Button>
          </CardHeader>
          <CardContent class="space-y-3">
            <!-- Formulario para añadir anuncio -->
            <div v-if="showAddListing" class="p-4 bg-[#0A3A2F]/5 dark:bg-[#0A3A2F]/10 rounded-lg space-y-3">
              <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2 space-y-2">
                  <Label for="listing_url" class="text-xs">Enlace del anuncio *</Label>
                  <Input id="listing_url" v-model="newListing.url" placeholder="https://mobile.de/..." class="bg-white/60 dark:bg-white/5 text-sm" />
                </div>
                <div class="col-span-2 space-y-2">
                  <Label for="listing_title" class="text-xs">Título *</Label>
                  <Input id="listing_title" v-model="newListing.title" placeholder="Ej: BMW 320d M Sport" class="bg-white/60 dark:bg-white/5 text-sm" />
                </div>
                <div class="space-y-2">
                  <Label for="listing_dealer" class="text-xs">Vendedor</Label>
                  <Input id="listing_dealer" v-model="newListing.dealer" placeholder="Ej: Autohaus Müller" class="bg-white/60 dark:bg-white/5 text-sm" />
                </div>
                <div class="space-y-2">
                  <Label for="listing_price" class="text-xs">Precio (€)</Label>
                  <Input id="listing_price" v-model="newListing.price" type="number" placeholder="Ej: 25000" class="bg-white/60 dark:bg-white/5 text-sm" />
                </div>
                <div class="space-y-2">
                  <Label for="listing_mileage" class="text-xs">Km</Label>
                  <Input id="listing_mileage" v-model="newListing.mileage" type="number" placeholder="Ej: 85000" class="bg-white/60 dark:bg-white/5 text-sm" />
                </div>
                <div class="space-y-2">
                  <Label for="listing_year" class="text-xs">Año</Label>
                  <Input id="listing_year" v-model="newListing.year" type="number" placeholder="Ej: 2020" class="bg-white/60 dark:bg-white/5 text-sm" />
                </div>
                <div class="col-span-2 space-y-2">
                  <Label for="listing_location" class="text-xs">Ubicación</Label>
                  <Input id="listing_location" v-model="newListing.location" placeholder="Ej: Múnich, Alemania" class="bg-white/60 dark:bg-white/5 text-sm" />
                </div>
              </div>
              <div class="flex gap-2">
                <Button size="sm" class="bg-[#0A3A2F] hover:bg-[#0A3A2F]/90" @click="addListing">
                  Añadir Anuncio
                </Button>
                <Button size="sm" variant="outline" @click="showAddListing = false">
                  Cancelar
                </Button>
              </div>
            </div>

            <!-- Lista de anuncios -->
            <div v-if="vehicleListings.length > 0" class="space-y-3">
            <div v-for="listing in vehicleListings" :key="listing.id"
              class="p-4 border border-slate-200 dark:border-slate-700 rounded-lg hover:border-[#0A3A2F]/30 transition-colors cursor-pointer"
              @click="goToListing(listing.url)"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="flex-1">
                  <h4 class="font-medium text-slate-900 dark:text-white text-sm">{{ listing.title }}</h4>
                  <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ listing.dealer }}</p>
                </div>
                <Badge class="bg-[#0A3A2F] text-white text-xs">{{ listing.price }} €</Badge>
              </div>

              <div class="flex items-center gap-3 mt-2 text-xs text-slate-500 dark:text-slate-400">
                <span>{{ listing.mileage }} km</span>
                <span>•</span>
                <span>{{ listing.year }}</span>
                <span>•</span>
                <span>{{ listing.location }}</span>
              </div>
            </div>
          </div>
          <div v-else class="p-6 text-center text-slate-500 dark:text-slate-400">
            <p>No hay anuncios propuestos. Añade el primero con el botón de arriba.</p>
          </div>
          </CardContent>
        </PageCard>
      </div>
    </div>

    <!-- Botón de Submit -->
    <PageCard>
      <CardContent class="pt-5">
        <div class="space-y-4">
          <div class="space-y-2">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Validación</h3>
            <div class="space-y-1.5">
              <div class="flex items-center gap-2 text-xs">
                <CheckCircle2 :class="form.selected_importer_id ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
                <span :class="form.selected_importer_id ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">Importador seleccionado</span>
              </div>
            </div>
          </div>
          <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white rounded-xl h-10 text-sm font-medium"
            :disabled="!allRequiredFilled || submitting" @click="submit"
          >
            {{ submitting ? 'Enviando...' : 'Continuar al siguiente paso' }}
          </Button>
        </div>
      </CardContent>
    </PageCard>
  </div>
</template>
