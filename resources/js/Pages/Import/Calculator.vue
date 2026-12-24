<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { Trash2, Calculator as CalcIcon, History } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { Separator } from '@/Components/ui/separator'
import IedmtCalculator from '@/Components/IedmtCalculator.vue'

interface Province { id: string; rate: number }
interface CalcItem {
  id: number
  display_name: string
  brand: string | null
  model: string | null
  year: number | null
  purchase_price: number
  co2_emissions: number | null
  is_new: boolean
  province: string
  locality: string | null
  transport_mode: string | null
  total_taxes: number
  total_landed: number
  opportunity_score: number | null
  created_at: string | null
}

defineProps<{
  calculations: CalcItem[]
  provinces: Record<string, number>
  co2Bands: Array<{ max: number | null; rate: number; label: string }>
  gestoria: Record<string, number>
  transportPresets: { origins: string[]; distances: Record<string, number>; modes: string[] }
}>()

const formatEur = (n: number) =>
  new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(n ?? 0)

function destroyCalc(id: number): void {
  if (!confirm('¿Eliminar este cálculo guardado?')) return
  router.delete(route('imports.calculator.destroy', id))
}

function scoreColor(score: number | null): string {
  if (score === null) return 'bg-gray-400 text-white'
  if (score >= 80) return 'bg-green-500 text-white'
  if (score >= 65) return 'bg-emerald-500 text-white'
  if (score >= 50) return 'bg-yellow-500 text-white'
  if (score >= 35) return 'bg-orange-500 text-white'
  return 'bg-red-500 text-white'
}
</script>

<template>
  <Head title="Calculadora de Importación" />
  <WebLayout>
    <template #header>
      <h1 class="text-lg font-semibold tracking-tight text-foreground whitespace-nowrap">
        Calculadora de Importación
      </h1>
      <p class="text-xs text-muted-foreground/70">
        Estima impuestos IEDMT, ITP/IVA y IVTM para tus importaciones DE→ES.
      </p>
    </template>

    <div class="space-y-6">
      <IedmtCalculator
  :provinces="provinces"
  :co2-bands="co2Bands"
  :gestoria="gestoria"
  :transport-presets="transportPresets"
/>

      <Card v-if="calculations.length > 0">
        <CardHeader>
          <CardTitle class="flex items-center gap-2">
            <History class="h-5 w-5" />
            Cálculos guardados
          </CardTitle>
          <CardDescription>Histórico de tus últimas 20 simulaciones.</CardDescription>
        </CardHeader>
        <CardContent>
          <div class="divide-y divide-border">
            <div v-for="calc in calculations" :key="calc.id" class="grid grid-cols-12 items-center gap-3 py-3">
              <div class="col-span-12 md:col-span-5">
                <div class="flex items-center gap-2 flex-wrap">
                  <CalcIcon class="h-4 w-4 text-muted-foreground" />
                  <span class="font-medium">{{ calc.display_name }}</span>
                  <Badge v-if="calc.is_new" variant="outline" class="text-[10px]">Nuevo</Badge>
                  <Badge v-if="calc.opportunity_score !== null" :class="scoreColor(calc.opportunity_score)" class="text-[10px]">
                    {{ calc.opportunity_score }}/100
                  </Badge>
                </div>
                <p class="text-xs text-muted-foreground">
                  {{ calc.co2_emissions ?? '—' }} g/km CO₂ · {{ calc.locality || calc.province }} ·
                  {{ calc.transport_mode === 'self' ? 'autoconducción' : 'camión' }} ·
                  {{ calc.created_at }}
                </p>
              </div>
              <div class="col-span-6 md:col-span-3 text-right md:text-left">
                <p class="text-xs text-muted-foreground">Compra</p>
                <p class="font-medium">{{ formatEur(calc.purchase_price) }}</p>
              </div>
              <div class="col-span-6 md:col-span-3 text-right">
                <p class="text-xs text-muted-foreground">Total tasas</p>
                <p class="font-medium text-orange-600">{{ formatEur(calc.total_taxes) }}</p>
                <p class="text-xs text-muted-foreground">Total destino: {{ formatEur(calc.total_landed) }}</p>
              </div>
              <div class="col-span-12 md:col-span-1 md:text-right">
                <Button variant="ghost" size="icon" @click="destroyCalc(calc.id)">
                  <Trash2 class="h-4 w-4 text-destructive" />
                </Button>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </WebLayout>
</template>
