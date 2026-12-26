<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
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
      <p v-if="!reports.length" class="py-10 text-center text-muted-foreground">No hay nada pendiente de revisar.</p>
      <PageCard v-for="report in reports" :key="report.id">
        <div class="space-y-3 pt-5 text-sm">
          <p><strong>{{ report.reporter }}</strong> dice: {{ report.reason }}</p>
          <blockquote class="border-l-2 border-border pl-4">
            <p class="text-muted-foreground">{{ report.author }}</p>
            <p v-if="report.title" class="font-medium">{{ report.title }}</p>
            <p class="line-clamp-6 whitespace-pre-line break-words">{{ report.body }}</p>
          </blockquote>
          <div class="flex flex-wrap gap-2">
            <Button size="sm" variant="destructive" @click="resolve(report.type, report.content_id, true)">Ocultar</Button>
            <Button size="sm" variant="outline" @click="resolve(report.type, report.content_id, false)">Está bien, dejarlo</Button>
            <Button as-child size="sm" variant="ghost"><a :href="report.url" target="_blank" rel="noopener">Ver</a></Button>
          </div>
        </div>
      </PageCard>
    </div>
  </WebLayout>
</template>
