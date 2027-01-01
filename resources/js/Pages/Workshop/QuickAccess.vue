<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { Wrench } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'

const props = defineProps<{
  workshop: { id: number; name: string }
  entries: {
    id: number
    title: string
    service_date: string
    km: number | null
    vehicle: string
    confirm_url: string
    reject_url: string
  }[]
}>()

const page = usePage()
const flash = computed(() => (page.props.flash as { success?: string | null } | undefined)?.success ?? null)

const answer = (url: string) => {
  router.post(url, {}, { preserveScroll: true })
}
</script>

<template>
  <Head :title="`Confirmar trabajos de ${props.workshop.name}`" />

  <WebLayout>
    <template #header>Taller</template>

    <div class="mx-auto max-w-2xl space-y-6">
      <div class="space-y-2">
        <h2 class="text-xl font-semibold text-foreground">Trabajos por confirmar en {{ props.workshop.name }}</h2>
        <p class="text-[15px] text-muted-foreground">
          Un cliente ha apuntado estos trabajos en tu taller. Confirma los que hiciste y rechaza los que no, sin crear cuenta.
          Este enlace es personal y caduca a los pocos días.
        </p>
      </div>

      <p v-if="flash" class="rounded-[10px] border border-border bg-card p-3 text-[15px]" role="status">{{ flash }}</p>

      <p v-if="!props.entries.length" class="text-[15px] text-muted-foreground">No hay trabajos pendientes de confirmar.</p>

      <ul v-else class="rounded-[10px] border border-border bg-card px-4">
        <li
          v-for="entry in props.entries"
          :key="entry.id"
          class="space-y-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-3"
        >
          <div class="flex items-start gap-3">
            <Wrench class="mt-0.5 h-5 w-5 shrink-0 text-muted-foreground" aria-hidden="true" />
            <div class="min-w-0 space-y-1">
              <p class="text-[17px] font-bold leading-snug">{{ entry.title }}</p>
              <p class="text-[15px] text-muted-foreground">
                {{ entry.vehicle }} · {{ formatDate(entry.service_date) }}<template v-if="entry.km"> · {{ entry.km.toLocaleString('es-ES') }} km</template>
              </p>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button type="button" size="sm" class="min-h-11" @click="answer(entry.confirm_url)">Sí, lo hicimos</Button>
            <Button type="button" size="sm" variant="outline" class="min-h-11" @click="answer(entry.reject_url)">No es nuestro</Button>
          </div>
        </li>
      </ul>

      <Button as-child variant="outline" size="sm" class="min-h-11">
        <Link :href="route('workshops.public.show', props.workshop.id)">Ver la ficha del taller</Link>
      </Button>
    </div>
  </WebLayout>
</template>
