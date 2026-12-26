<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { Bell, Car, Check, FileText, Gauge, KeyRound, Link2, Wallet } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'

const loggedIn = computed(() => Boolean(usePage().props.auth.user))

const example = [
  { date: '14 mar 2026', km: '118.400 km', title: 'Correa de distribución y bomba de agua' },
  { date: '2 oct 2025', km: '109.700 km', title: 'Aceite 5W-30 y filtros' },
  { date: '20 ene 2025', km: '101.250 km', title: 'Discos y pastillas delanteras' },
]

const features = [
  { icon: Bell, title: 'Te avisa a tiempo', text: 'ITV, seguro y aceite, por fecha o por kilómetros.' },
  { icon: FileText, title: 'Todo en su sitio', text: 'Facturas e ITV guardadas en privado, junto a cada trabajo.' },
  { icon: Gauge, title: 'Kilómetros que cuadran', text: 'Cada lectura se comprueba con las demás y se ve en una gráfica.' },
  { icon: Wallet, title: 'Lo que cuesta de verdad', text: 'Gastos por año, coste por kilómetro y consumo real.' },
]

const steps = [
  { icon: Car, text: 'Apuntas lo que le haces al coche y guardas la factura.' },
  { icon: Link2, text: 'Cuando lo vendes, pones el enlace o el QR en el anuncio.' },
  { icon: KeyRound, text: 'Al entregarlo, el nuevo dueño recibe el historial en su cuenta.' },
]
</script>

<template>
  <Head title="El historial de tu coche, listo para enseñar" />

  <div class="min-h-screen bg-background text-foreground">
    <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5">
      <span class="flex items-center gap-2 text-lg font-bold"><Car class="h-6 w-6 text-primary" /> GarageOS</span>
      <nav class="flex gap-2">
        <Button v-if="loggedIn" as-child><Link :href="route('dashboard')">Ir a mi garaje</Link></Button>
        <template v-else>
          <Button as-child variant="ghost"><Link :href="route('login')">Entrar</Link></Button>
          <Button as-child class="hidden sm:inline-flex"><Link :href="route('register')">Crear cuenta</Link></Button>
        </template>
      </nav>
    </header>

    <main>
      <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-12 lg:grid-cols-2 lg:py-20">
        <div class="space-y-6">
          <h1 class="text-4xl font-bold leading-tight sm:text-5xl">El historial de tu coche, listo para enseñar.</h1>
          <p class="max-w-prose text-lg text-muted-foreground">
            Guarda cada revisión con su factura. El día que lo vendas, el comprador abre un enlace y ve qué se le ha hecho, cuándo y con
            cuántos kilómetros.
          </p>
          <Button as-child size="lg">
            <Link :href="loggedIn ? route('vehicles.index') : route('register')">
              {{ loggedIn ? 'Ver mis coches' : 'Empezar gratis' }}
            </Link>
          </Button>
        </div>

        <figure class="rounded-2xl bg-primary p-3 shadow-xl">
          <div class="space-y-5 rounded-xl bg-card p-6">
            <div>
              <p class="text-xl font-semibold">Seat León 1.4 TSI</p>
              <p class="text-sm text-muted-foreground">2016 · 121.300 km · ITV hasta mayo de 2028</p>
            </div>
            <ol class="space-y-4">
              <li v-for="item in example" :key="item.title" class="border-l-2 border-primary pl-4">
                <p class="text-sm text-muted-foreground">{{ item.date }} · {{ item.km }}</p>
                <p class="font-medium">{{ item.title }}</p>
                <p class="flex items-center gap-1 text-sm text-primary"><Check class="h-4 w-4" /> Con factura</p>
              </li>
            </ol>
          </div>
          <figcaption class="px-3 pb-1 pt-3 text-sm text-primary-foreground">Ejemplo de lo que ve un comprador</figcaption>
        </figure>
      </section>

      <section class="border-y border-border bg-card">
        <ol class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3">
          <li v-for="step in steps" :key="step.text" class="flex gap-4">
            <component :is="step.icon" class="h-6 w-6 shrink-0 text-primary" />
            <p class="text-lg">{{ step.text }}</p>
          </li>
        </ol>
      </section>

      <section class="mx-auto max-w-6xl px-4 py-16">
        <h2 class="mb-8 text-2xl font-bold">Y mientras tanto, te lleva el coche al día</h2>
        <dl class="grid gap-x-12 gap-y-8 sm:grid-cols-2">
          <div v-for="feature in features" :key="feature.title" class="flex gap-4">
            <component :is="feature.icon" class="mt-1 h-5 w-5 shrink-0 text-primary" />
            <div>
              <dt class="font-semibold">{{ feature.title }}</dt>
              <dd class="text-muted-foreground">{{ feature.text }}</dd>
            </div>
          </div>
        </dl>
      </section>
    </main>

    <footer class="border-t border-border">
      <div class="mx-auto flex max-w-6xl flex-wrap gap-x-6 gap-y-2 px-4 py-6 text-sm text-muted-foreground">
        <span>GarageOS</span>
        <Link :href="route('privacy')" class="underline">Privacidad</Link>
      </div>
    </footer>
  </div>
</template>
