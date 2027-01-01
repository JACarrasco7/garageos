<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { Bell, Camera, FileText, Gauge, Share2, Wallet } from 'lucide-vue-next'
import BigButton from '@/Components/BigButton.vue'
import HistoryRow from '@/Components/HistoryRow.vue'
import KmGauge from '@/Components/KmGauge.vue'
import NoticeBar from '@/Components/NoticeBar.vue'
import PageHeader from '@/Components/PageHeader.vue'
import PlateBadge from '@/Components/PlateBadge.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { formatDateWords } from '@/lib/format'

defineProps<{
  meta: { title: string; description: string }
  headline: string
  privacy: string
  exampleVehicle: { brand: string; model: string; plate: string; km: number; itv_date: string; itv_days: number }
  example: { date: string; km: number; title: string }[]
  steps: { key: string; title: string; text: string }[]
  features: { key: string; title: string; text: string }[]
  faqs: { question: string; answer: string }[]
}>()


const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const mainHref = computed(() => (loggedIn.value ? route('vehicles.create') : route('register')))

const stepIcons = { itv: Bell, invoice: Camera, share: Share2 }
const featureIcons = { alerts: Bell, documents: FileText, km: Gauge, cost: Wallet }
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <PublicLayout>
    <section class="page-wrap grid items-center gap-10 py-8 lg:grid-cols-2 lg:gap-14 lg:py-14">
      <div class="space-y-6">
        <h1 class="break-words text-[34px] font-extrabold leading-tight sm:text-5xl">{{ headline }}</h1>
        <p class="max-w-prose text-lg text-muted-foreground">
          Para quien quiere llevar al día su coche y demostrar lo que se le ha hecho al venderlo. Guarda cada revisión con su factura y
          comparte un enlace cuando haga falta.
        </p>
        <div class="max-w-sm space-y-3">
          <BigButton :href="mainHref">Añadir mi coche</BigButton>
          <p class="text-sm text-muted-foreground">
            {{ privacy }}
            <Link :href="route('privacy')" class="font-semibold text-link underline">Más información</Link>
          </p>
        </div>
      </div>

      <figure class="mx-auto w-full max-w-[390px]" aria-label="Ejemplo de ficha del coche">
        <div class="rounded-[30px] border-[6px] border-rule bg-card p-1.5 shadow-xl">
          <div class="overflow-hidden rounded-[22px] bg-background">
            <PageHeader level="h2" :title="`${exampleVehicle.brand} ${exampleVehicle.model}`">
              <template #subtitle>
                <span class="flex flex-wrap items-center gap-2">
                  <PlateBadge :plate="exampleVehicle.plate" />
                  <span class="rounded-full bg-secondary px-2 py-0.5 text-xs font-bold text-secondary-foreground">Ejemplo</span>
                </span>
              </template>
              <div class="mt-4">
                <KmGauge :km="exampleVehicle.km" />
              </div>
            </PageHeader>

            <div class="space-y-3 p-4">
              <NoticeBar title="ITV">
                Fecha límite: {{ formatDateWords(exampleVehicle.itv_date) }}
                <template #value>
                  {{ exampleVehicle.itv_days }}<span class="ml-1 text-sm font-bold">días</span>
                </template>
              </NoticeBar>

              <section class="rounded-[10px] border border-border bg-card p-4">
                <h3 class="text-[17px] font-bold">Últimos trabajos</h3>
                <ul>
                  <HistoryRow
                    v-for="item in example"
                    :key="item.title"
                    :title="item.title"
                    :date="item.date"
                    :km="item.km"
                    invoice
                  />
                </ul>
              </section>

              <p class="text-center text-sm font-medium text-muted-foreground">Ejemplo con datos inventados: matrícula 0000 XXX.</p>
            </div>
          </div>
        </div>
        <figcaption class="mt-3 text-center text-sm text-muted-foreground">Así ve el comprador el historial con el enlace.</figcaption>
      </figure>
    </section>

    <section class="border-y border-border bg-card">
      <ol class="page-wrap grid gap-6 py-10 md:grid-cols-3">
        <li v-for="(step, index) in steps" :key="step.key" class="flex gap-4">
          <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[10px] bg-accent text-primary">
            <component :is="stepIcons[step.key as keyof typeof stepIcons] ?? Bell" class="h-5 w-5" />
          </span>
          <div>
            <p class="text-[17px] font-bold">{{ index + 1 }}. {{ step.title }}</p>
            <p class="mt-1 text-[15px] text-muted-foreground">{{ step.text }}</p>
          </div>
        </li>
      </ol>
    </section>

    <section class="page-wrap py-12">
      <h2 class="mb-8 text-2xl font-bold">Y mientras tanto, te lleva el coche al día</h2>
      <dl class="grid gap-x-12 gap-y-8 sm:grid-cols-2">
        <div v-for="feature in features" :key="feature.key" class="flex gap-4">
          <component :is="featureIcons[feature.key as keyof typeof featureIcons] ?? Gauge" class="mt-1 h-5 w-5 shrink-0 text-primary" />
          <div>
            <dt class="text-[17px] font-bold">{{ feature.title }}</dt>
            <dd class="mt-1 text-[15px] text-muted-foreground">{{ feature.text }}</dd>
          </div>
        </div>
      </dl>
    </section>

    <section class="border-t border-border" aria-labelledby="faq">
      <div class="mx-auto max-w-3xl px-4 py-12">
        <h2 id="faq" class="mb-8 text-2xl font-bold">Preguntas frecuentes</h2>
        <div class="space-y-3">
          <details v-for="faq in faqs" :key="faq.question" class="rounded-[10px] border border-border bg-card p-4">
            <summary class="min-h-11 cursor-pointer content-center text-[17px] font-bold">{{ faq.question }}</summary>
            <p class="mt-2 text-[15px] text-muted-foreground">{{ faq.answer }}</p>
          </details>
        </div>
      </div>
    </section>
  </PublicLayout>
</template>
