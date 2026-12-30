<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { Bell, Car, Check, FileText, Gauge, Link2, Wallet } from 'lucide-vue-next'
import PlateBadge from '@/Components/PlateBadge.vue'
import ServiceStamp from '@/Components/ServiceStamp.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { Button } from '@/Components/ui/button'

const props = defineProps<{
  meta: { title: string; description: string }
  headline: string
  privacy: string
  example: { date: string; km: number; title: string }[]
  steps: { key: string; title: string; text: string }[]
  features: { key: string; title: string; text: string }[]
  faqs: { question: string; answer: string }[]
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const mainHref = computed(() => (loggedIn.value ? route('vehicles.create') : route('register')))

const stepIcons = { vehicle: Car, maintenance: FileText, share: Link2 }
const featureIcons = { alerts: Bell, documents: FileText, km: Gauge, cost: Wallet }
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <PublicLayout>
      <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-12 lg:grid-cols-2 lg:py-20">
        <div class="space-y-6">
          <h1 class="text-4xl font-bold leading-tight sm:text-5xl">{{ headline }}</h1>
          <p class="max-w-prose text-lg text-muted-foreground">
            Para quien quiere llevar al día su coche y demostrar lo que se le ha hecho al venderlo. Guarda cada revisión con su factura y
            comparte un enlace cuando haga falta.
          </p>
          <div class="flex flex-wrap items-center gap-4">
            <Button as-child size="lg">
              <Link :href="mainHref">Añadir mi coche</Link>
            </Button>
            <p class="max-w-md text-sm text-muted-foreground">
              {{ privacy }}
              <Link :href="route('privacy')" class="underline">Más información</Link>
            </p>
          </div>
        </div>

        <figure class="rounded-2xl bg-primary p-3 shadow-xl" aria-label="Ejemplo de historial">
          <div class="space-y-5 rounded-xl bg-card p-6">
            <div>
              <p class="text-xl font-semibold">Seat León 1.4 TSI</p>
              <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                <span class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">Ejemplo</span>
                <PlateBadge plate="1234BCD" /> Del 2016, con ITV hasta mayo de 2028
              </p>
            </div>
            <ol class="space-y-4">
              <li v-for="item in example" :key="item.title" class="flex items-center gap-4">
                <ServiceStamp :date="item.date" :km="item.km" />
                <div>
                  <p class="font-medium">{{ item.title }}</p>
                  <p class="flex items-center gap-1 text-sm text-primary"><Check class="h-4 w-4" /> Con factura</p>
                </div>
              </li>
            </ol>
          </div>
          <figcaption class="px-3 pb-1 pt-3 text-sm text-primary-foreground">Ejemplo: así ve el comprador el historial</figcaption>
        </figure>
      </section>

      <section class="border-y border-border bg-card">
        <ol class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3">
          <li v-for="(step, index) in steps" :key="step.key" class="flex gap-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
              <component :is="stepIcons[step.key as keyof typeof stepIcons] ?? Car" class="h-5 w-5" />
            </span>
            <div>
              <p class="text-lg font-semibold">{{ index + 1 }}. {{ step.title }}</p>
              <p class="text-muted-foreground">{{ step.text }}</p>
            </div>
          </li>
        </ol>
      </section>

      <section class="mx-auto max-w-6xl px-4 py-16">
        <h2 class="mb-8 text-2xl font-bold">Y mientras tanto, te lleva el coche al día</h2>
        <dl class="grid gap-x-12 gap-y-8 sm:grid-cols-2">
          <div v-for="feature in features" :key="feature.key" class="flex gap-4">
            <component :is="featureIcons[feature.key as keyof typeof featureIcons] ?? Gauge" class="mt-1 h-5 w-5 shrink-0 text-primary" />
            <div>
              <dt class="font-semibold">{{ feature.title }}</dt>
              <dd class="text-muted-foreground">{{ feature.text }}</dd>
            </div>
          </div>
        </dl>
      </section>

      <section class="border-t border-border" aria-labelledby="faq">
        <div class="mx-auto max-w-3xl px-4 py-16">
          <h2 id="faq" class="mb-8 text-2xl font-bold">Preguntas frecuentes</h2>
          <div class="space-y-3">
            <details v-for="faq in faqs" :key="faq.question" class="rounded-xl border border-border bg-card p-4">
              <summary class="cursor-pointer font-medium">{{ faq.question }}</summary>
              <p class="mt-3 text-muted-foreground">{{ faq.answer }}</p>
            </details>
          </div>
        </div>
      </section>
  </PublicLayout>
</template>
