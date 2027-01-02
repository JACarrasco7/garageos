<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import EmptyState from '@/Components/EmptyState.vue'
import { formatDate } from '@/lib/format'

defineProps<{
  conversations: { id: number; title: string | null; with: string; last: string | null; last_at: string | null; unread: number }[]
}>()
</script>

<template>
  <Head title="Mensajes" />

  <WebLayout>
    <template #header>Mensajes</template>

    <div class="mx-auto max-w-2xl">
      <div class="rounded-[10px] border border-border bg-card px-4">
        <EmptyState
          v-if="!conversations.length"
          title="Sin mensajes todavía"
          description="Aquí verás lo que hables con otros aficionados, compradores y vendedores."
        />
        <ul v-else>
          <li v-for="conversation in conversations" :key="conversation.id">
            <Link
              :href="route('messaging.show', conversation.id)"
              class="flex min-h-11 items-start justify-between gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-3"
            >
              <span class="min-w-0">
                <span class="block break-words text-[17px] font-bold leading-snug text-foreground">{{ conversation.with }}</span>
                <span class="block truncate text-[15px] text-muted-foreground">{{ conversation.title ?? 'Mensaje directo' }}</span>
                <span class="block truncate text-[15px]" :class="conversation.unread ? 'font-bold text-foreground' : 'text-muted-foreground'">
                  {{ conversation.last }}
                </span>
              </span>
              <span class="shrink-0 text-right text-[15px] text-muted-foreground">
                <span v-if="conversation.last_at" class="block">{{ formatDate(conversation.last_at) }}</span>
                <span v-if="conversation.unread" class="mt-1 inline-block rounded-full bg-primary px-2 py-0.5 font-bold text-primary-foreground">
                  {{ conversation.unread }}
                </span>
              </span>
            </Link>
          </li>
        </ul>
      </div>
    </div>
  </WebLayout>
</template>
