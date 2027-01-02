<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { ShieldCheck } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import EmptyState from '@/Components/EmptyState.vue'
import PageCard from '@/Components/PageCard.vue'
import SuspendUserPanel from '@/Components/SuspendUserPanel.vue'
import { Button } from '@/Components/ui/button'

defineProps<{
  reports: {
    id: number
    reason: string
    reporter: string
    type: string
    content_id: number
    url: string | null
    title: string | null
    body: string | null
    author: string
    messages: { author: string; content: string; sent_at: string }[] | null
  }[]
}>()

const resolve = (type: string, id: number, hidden: boolean) =>
  router.put(route('community.visibility', { type, id }), { hidden }, { preserveScroll: true })

const messageTime = (iso: string) =>
  new Date(iso).toLocaleString('es-ES', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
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
          description="Cuando alguien denuncie un tema, una respuesta, un coche del club o una conversación, aparecerá aquí."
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
            <blockquote v-if="report.messages" class="border-l-2 border-rule-soft pl-3">
              <p class="font-bold text-foreground">Conversación denunciada</p>
              <p class="text-[15px] text-muted-foreground">Se muestran solo los últimos 20 mensajes.</p>
              <ol class="mt-2 space-y-2">
                <li v-for="(message, index) in report.messages" :key="index">
                  <p class="text-sm text-muted-foreground">
                    <strong class="text-foreground">{{ message.author }}</strong> · {{ messageTime(message.sent_at) }}
                  </p>
                  <p class="whitespace-pre-line break-words text-[15px] text-foreground">{{ message.content }}</p>
                </li>
              </ol>
            </blockquote>
            <blockquote v-else class="border-l-2 border-rule-soft pl-3">
              <p v-if="report.title" class="font-bold text-foreground">{{ report.title }}</p>
              <p class="line-clamp-6 whitespace-pre-line break-words text-[15px] text-muted-foreground">{{ report.body }}</p>
            </blockquote>
            <div class="flex flex-wrap gap-2">
              <template v-if="report.type === 'conversation'">
                <Button size="sm" variant="outline" class="min-h-11" @click="resolve(report.type, report.content_id, false)">Marcar como revisada</Button>
              </template>
              <template v-else>
                <Button size="sm" variant="destructive" class="min-h-11" @click="resolve(report.type, report.content_id, true)">Ocultar</Button>
                <Button size="sm" variant="outline" class="min-h-11" @click="resolve(report.type, report.content_id, false)">Está bien, dejarlo</Button>
                <Button v-if="report.url" as-child size="sm" variant="ghost" class="min-h-11"><a :href="report.url" target="_blank" rel="noopener">Ver</a></Button>
              </template>
            </div>
          </li>
        </ol>
      </div>

      <SuspendUserPanel />
    </div>
  </WebLayout>
</template>
