<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { ShieldCheck } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import EmptyState from '@/Components/EmptyState.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'

defineProps<{
  reports: {
    id: number
    reason: string
    reporter: string
    type: string
    content_id: number
    url: string
    title: string | null
    body: string | null
    author: string
  }[]
}>()

const resolve = (type: string, id: number, hidden: boolean) =>
  router.put(route('community.visibility', { type, id }), { hidden }, { preserveScroll: true })
</script>

<template>
  <Head title="Denuncias" />

  <WebLayout>
    <template #header>Denuncias</template>

    <div class="mx-auto max-w-3xl space-y-4">
      <PageCard v-if="!reports.length">
        <EmptyState
          compact
          :icon="ShieldCheck"
          title="No hay nada pendiente de revisar"
          description="Cuando alguien denuncie un tema, una respuesta o un coche del club, aparecerá aquí."
        />
      </PageCard>
      <div v-else class="rounded-[10px] border border-border bg-card px-4">
        <ol>
          <li
            v-for="report in reports"
            :key="report.id"
            class="space-y-3 border-t border-rule-soft py-4 first:border-t-2 first:border-rule first:pt-3"
          >
            <p class="text-[17px] font-bold text-foreground">{{ report.author }}</p>
            <p class="text-[15px] text-muted-foreground"><strong class="text-foreground">{{ report.reporter }}</strong> dice: {{ report.reason }}</p>
            <blockquote class="border-l-2 border-rule-soft pl-3">
              <p v-if="report.title" class="font-bold text-foreground">{{ report.title }}</p>
              <p class="line-clamp-6 whitespace-pre-line break-words text-[15px] text-muted-foreground">{{ report.body }}</p>
            </blockquote>
            <div class="flex flex-wrap gap-2">
              <Button size="sm" variant="destructive" class="min-h-11" @click="resolve(report.type, report.content_id, true)">Ocultar</Button>
              <Button size="sm" variant="outline" class="min-h-11" @click="resolve(report.type, report.content_id, false)">Está bien, dejarlo</Button>
              <Button as-child size="sm" variant="ghost" class="min-h-11"><a :href="report.url" target="_blank" rel="noopener">Ver</a></Button>
            </div>
          </li>
        </ol>
      </div>
    </div>
  </WebLayout>
</template>
