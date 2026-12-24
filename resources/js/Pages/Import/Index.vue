<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import { Head } from '@inertiajs/vue3'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription } from '@/Components/ui/dialog'
import {
  Car,
  Plus,
  Clock,
  CheckCircle2,
  AlertCircle,
  Truck,
  Search,
  Calculator,
  FileCheck,
  CreditCard,
  Download,
} from 'lucide-vue-next'
import ImportRequestForm from '@/Components/ImportRequestForm.vue'
import IedmtCalculator from '@/Components/IedmtCalculator.vue'

interface VehicleImport {
  id: number
  plate_original: string | null
  plate_new: string | null
  brand: string
  model: string
  year: number
  co2_emissions: number | null
  origin_country: string
  purchase_date: string | null
  arrival_date: string | null
  itv_deadline: string | null
  current_step: string
  current_step_label: string
  current_step_order: number
  needs_homologation: boolean
  status: string
  progress_percentage: number
}

defineProps<{
  imports: {
    data: VehicleImport[]
    links: any[]
    meta: any
  }
}>()

const showRequestForm = ref(false)
const showCalculator = ref(false)

const getStepIcon = (step: string) => {
  const icons = {
    purchase: Car,
    transport: Truck,
    itv_inspection: Search,
    taxes: Calculator,
    dgt_registration: FileCheck,
    plates: CreditCard
  }
  return icons[step as keyof typeof icons] || Clock
}

const getStatusBadge = (vehicleImport: VehicleImport) => {
  if (vehicleImport.status === 'completed') {
    return { variant: 'default' as const, class: 'bg-green-600', text: 'Completado' }
  }
  if (vehicleImport.status === 'rejected') {
    return { variant: 'destructive' as const, class: '', text: 'Rechazado' }
  }
  return { variant: 'secondary' as const, class: 'bg-blue-600', text: 'En progreso' }
}
</script>

<template>
  <Head title="Importaciones" />
  <WebLayout>
    <template #header>
      <h1 class="text-lg font-semibold tracking-tight text-foreground whitespace-nowrap">
        Mis Importaciones
      </h1>
      <p class="text-xs text-muted-foreground/70">
        Gestiona tus trámites de importación DE→ES
      </p>
    </template>

    <div class="space-y-6">
      <div v-if="imports.data.length === 0" class="text-center py-16">
        <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-2xl bg-[#0053A0] text-white border border-[#0053A0]/20 backdrop-blur-md shadow-[0_8px_32px_0_rgba(0,83,160,0.15)] mb-6">
          <Car class="h-10 w-10 text-white" />
        </div>
        <h3 class="text-xl font-semibold mb-2">No tienes importaciones</h3>
        <p class="text-muted-foreground mb-6 max-w-md mx-auto">Solicita una nueva importación de vehículo. Un representante te contactará para coordinar todos los detalles.</p>
        <Button size="lg" class="shadow-lg" @click="showRequestForm = true">
          <Plus class="h-5 w-5 mr-2" />
          Solicitar primera importación
        </Button>
      </div>

      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card v-for="importItem in imports.data" :key="importItem.id"
          class="group overflow-hidden transition-all duration-300 hover:shadow-2xl hover:-translate-y-1 glass-panel-card flex flex-col">
          <CardHeader class="p-5 pb-4 space-y-4 border-b border-slate-100 dark:border-slate-800">
            <div class="flex items-start justify-between gap-3">
              <div class="flex items-center gap-3 min-w-0">
                <div class="h-12 w-12 shrink-0 rounded-xl bg-[#0A3A2F]/10 dark:bg-[#0A3A2F]/20 flex items-center justify-center group-hover:bg-[#0A3A2F] group-hover:text-white transition-all duration-300 shadow-sm">
                  <component :is="getStepIcon(importItem.current_step)" class="h-6 w-6 text-[#0A3A2F] dark:text-[#22C55E] group-hover:text-white" />
                </div>
                <div class="min-w-0">
                  <CardTitle class="text-base md:text-lg font-bold leading-tight group-hover:text-[#0A3A2F] transition-colors truncate">
                    {{ importItem.brand }} {{ importItem.model }}
                  </CardTitle>
                  <CardDescription class="mt-1 flex items-center gap-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{ importItem.year }}</span>
                    <span v-if="importItem.plate_original" class="text-[10px] px-2 py-0.5 bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-400 rounded-full font-mono uppercase">
                      {{ importItem.plate_original }}
                    </span>
                  </CardDescription>
                </div>
              </div>
              <Badge :variant="getStatusBadge(importItem).variant"
                :class="[
                  getStatusBadge(importItem).class,
                  'text-[10px] md:text-xs px-2 py-1 font-bold shadow-sm whitespace-nowrap shrink-0'
                ]">
                {{ getStatusBadge(importItem).text }}
              </Badge>
            </div>

            <!-- Progreso -->
            <div class="pt-2">
              <div class="flex justify-between text-xs mb-1.5">
                <span class="text-muted-foreground font-medium">Progreso general</span>
                <span class="font-bold text-[#0A3A2F] dark:text-[#22C55E]">{{ importItem.progress_percentage }}%</span>
              </div>
              <div class="h-2.5 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden shadow-inner">
                <div class="h-full bg-gradient-to-r from-[#0A3A2F] to-[#22C55E] dark:from-[#22C55E] dark:to-[#0A3A2F] rounded-full transition-all duration-700 ease-out"
                  :style="{ width: `${importItem.progress_percentage}%` }" />
              </div>
            </div>
          </CardHeader>

          <CardContent class="p-5 space-y-4 flex-1">
            <!-- Paso actual -->
            <div class="flex items-center justify-between p-3 rounded-xl border border-slate-100 dark:border-slate-800 transition-colors hover:bg-white/5">
              <div class="flex items-center gap-2">
                <Clock class="h-4 w-4 text-[#0A3A2F] dark:text-[#22C55E]" />
                <span class="text-xs text-muted-foreground font-medium">Paso actual:</span>
              </div>
              <span class="text-xs font-bold text-slate-900 dark:text-white truncate ml-2">{{ importItem.current_step_label }}</span>
            </div>

            <!-- Detalles adicionales -->
            <div class="grid grid-cols-2 gap-3">
              <div v-if="importItem.origin_country" class="p-3 rounded-xl border border-slate-100 dark:border-slate-800">
                <p class="text-[10px] uppercase tracking-wider text-muted-foreground mb-1 font-bold">Origen</p>
                <p class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ importItem.origin_country }}</p>
              </div>
              <div v-if="importItem.plate_new" class="p-3 rounded-xl border border-slate-100 dark:border-slate-800">
                <p class="text-[10px] uppercase tracking-wider text-muted-foreground mb-1 font-bold">Matrícula ES</p>
                <p class="text-sm font-bold text-slate-900 dark:text-white font-mono">{{ importItem.plate_new }}</p>
              </div>
            </div>

            <!-- Botón de acción -->
            <div class="flex gap-2">
              <Link :href="route('import.wizard', importItem.id)" class="flex-1">
                <Button class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 text-white font-medium h-10 group-hover:shadow-lg transition-all">
                  Ver Detalles
                  <Truck class="h-4 w-4 ml-2" />
                </Button>
              </Link>
              <Button
                size="sm"
                variant="outline"
                :title="'Descargar resumen PDF'"
                @click="router.get(route('import.summary', importItem.id))"
              >
                <Download class="h-4 w-4" />
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Floating Action Buttons -->
      <div class="fixed bottom-6 right-6 z-50 flex flex-col items-end gap-3">
        <Button
          size="icon"
          class="h-12 w-12 rounded-full shadow-lg bg-orange-600 hover:bg-orange-700"
          :title="'Abrir calculadora de impuestos'"
          aria-label="Abrir calculadora de impuestos"
          @click="showCalculator = true"
        >
          <Calculator class="h-5 w-5" />
        </Button>
        <Button
          size="icon"
          class="h-14 w-14 rounded-full shadow-lg bg-blue-600 hover:bg-blue-700"
          :title="'Nueva solicitud de importación'"
          aria-label="Nueva solicitud de importación"
          @click="showRequestForm = true"
        >
          <Plus class="h-6 w-6" />
        </Button>
      </div>

      <!-- Import Request Form Modal -->
      <ImportRequestForm :open="showRequestForm" @open-change="showRequestForm = $event" />

      <!-- IEDMT Calculator Modal -->
      <Dialog :open="showCalculator" @update:open="showCalculator = $event">
        <DialogContent class="max-w-5xl max-h-[90vh] overflow-y-auto">
          <DialogHeader>
            <DialogTitle class="flex items-center gap-2">
              <Calculator class="h-5 w-5" />
              Calculadora de Importación
            </DialogTitle>
            <DialogDescription>
              Estima IEDMT, ITP/IVA e IVTM. Los datos no se guardan al cerrar.
            </DialogDescription>
          </DialogHeader>
          <IedmtCalculator embedded />
          <p class="mt-2 text-xs text-muted-foreground">
            ¿Quieres guardar el histórico? Abre la
            <Link :href="route('imports.calculator.index')" class="underline hover:text-primary">
              calculadora completa
            </Link>
            para guardar simulaciones.
          </p>
        </DialogContent>
      </Dialog>
    </div>
  </WebLayout>
</template>
