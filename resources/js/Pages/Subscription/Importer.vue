<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Shield, Truck, FileText, Euro, CheckCircle, Star } from 'lucide-vue-next'

const features = [
  {
    title: 'Gestión de Importaciones',
    description: 'Administra múltiples importaciones de vehículos desde Alemania hasta España',
    icon: Truck,
  },
  {
    title: 'Documentos Verificados',
    description: 'Sube y gestiona todos los documentos necesarios para tu importación',
    icon: FileText,
  },
  {
    title: 'Protección de Pagos',
    description: 'Pagos seguros con retención hasta confirmar recepción del vehículo',
    icon: Euro,
  },
  {
    title: 'Soporte 24/7',
    description: 'Asistencia técnica y legal durante todo el proceso de importación',
    icon: Shield,
  },
]
</script>

<template>
  <Head title="Convertirse en Importador" />
  <WebLayout>
    <template #header>
      Conviértete en Importador
    </template>

    <div class="max-w-4xl mx-auto py-8 space-y-8">
      <!-- Hero -->
      <div class="text-center space-y-4">
        <div class="flex justify-center">
          <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-[#0053A0] text-white border border-[#0053A0]/20 backdrop-blur-md shadow-[0_8px_32px_0_rgba(0,83,160,0.15)]">
            <Star class="h-10 w-10 text-white" />
          </div>
        </div>
        <h1 class="text-3xl font-bold">Plan Importador</h1>
        <p class="text-muted-foreground max-w-2xl mx-auto">
          Especializado para profesionales que gestionan múltiples importaciones de vehículos.
          Accede a herramientas avanzadas y sin límites de vehículos.
        </p>
      </div>

      <!-- Features -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <Card v-for="(feature, i) in features" :key="i" class="glass-panel-card">
          <CardHeader class="pb-3">
            <div class="flex items-center gap-3">
              <component :is="feature.icon" class="h-8 w-8 text-primary" />
              <CardTitle class="text-lg">{{ feature.title }}</CardTitle>
            </div>
          </CardHeader>
          <CardContent>
            <p class="text-muted-foreground">{{ feature.description }}</p>
          </CardContent>
        </Card>
      </div>

      <!-- Pricing -->
      <Card class="glass-panel-card">
        <CardHeader>
          <CardTitle class="text-2xl">Precio del Plan</CardTitle>
          <CardDescription>Acceso ilimitado a todas las funcionalidades</CardDescription>
        </CardHeader>
        <CardContent class="space-y-4">
          <div class="flex items-baseline gap-2">
            <span class="text-4xl font-bold">49.99 €</span>
            <span class="text-muted-foreground">/mes</span>
          </div>
          <ul class="space-y-2 text-sm">
            <li class="flex items-center gap-2">
              <CheckCircle class="h-4 w-4 text-green-500" />
              <span>Importaciones ilimitadas</span>
            </li>
            <li class="flex items-center gap-2">
              <CheckCircle class="h-4 w-4 text-green-500" />
              <span>Documentos ilimitados</span>
            </li>
            <li class="flex items-center gap-2">
              <CheckCircle class="h-4 w-4 text-green-500" />
              <span>Soporte prioritario 24/7</span>
            </li>
            <li class="flex items-center gap-2">
              <CheckCircle class="h-4 w-4 text-green-500" />
              <span>Certificados ilimitados</span>
            </li>
          </ul>
          <Button as-child class="w-full mt-4" size="lg">
            <Link :href="route('subscription.checkout', 'importer')">
              Convertirse en Importador
            </Link>
          </Button>
        </CardContent>
      </Card>

      <!-- Comparison -->
      <Card class="glass-panel-card">
        <CardHeader>
          <CardTitle>Comparación de Planes</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead>
                <tr class="border-b">
                  <th class="text-left py-2">Característica</th>
                  <th class="text-center py-2">Gratis</th>
                  <th class="text-center py-2">Pro</th>
                  <th class="text-center py-2">Importador</th>
                </tr>
              </thead>
              <tbody class="space-y-2">
                <tr class="border-b">
                  <td class="py-2">Límite de vehículos</td>
                  <td class="text-center py-2">1</td>
                  <td class="text-center py-2">5</td>
                  <td class="text-center py-2">Ilimitado</td>
                </tr>
                <tr class="border-b">
                  <td class="py-2">Documentos</td>
                  <td class="text-center py-2">Sí</td>
                  <td class="text-center py-2">Sí</td>
                  <td class="text-center py-2">Sí</td>
                </tr>
                <tr class="border-b">
                  <td class="py-2">Soporte</td>
                  <td class="text-center py-2">Email</td>
                  <td class="text-center py-2">Email</td>
                  <td class="text-center py-2">Prioritario 24/7</td>
                </tr>
                <tr>
                  <td class="py-2">Precio</td>
                  <td class="text-center py-2">Gratis</td>
                  <td class="text-center py-2">9.99 €</td>
                  <td class="text-center py-2 font-bold text-primary">49.99 €</td>
                </tr>
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>
    </div>
  </WebLayout>
</template>
