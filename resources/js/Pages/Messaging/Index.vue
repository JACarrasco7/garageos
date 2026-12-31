<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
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
      <PageCard>
        <EmptyState
          v-if="!conversations.length"
          compact
          title="Sin mensajes todavía"
          description="Aquí verás lo que hables con compradores y vendedores."
        />
        <ul v-else class="divide-y divide-border pt-2">
          <li v-for="conversation in conversations" :key="conversation.id">
            <Link :href="route('messaging.show', conversation.id)" class="flex items-start justify-between gap-4 py-4">
              <span class="min-w-0">
                <span class="block font-medium text-foreground">{{ conversation.with }}</span>
                <span class="block truncate text-sm text-muted-foreground">{{ conversation.title }}</span>
                <span class="block truncate text-sm" :class="conversation.unread ? 'font-medium text-foreground' : 'text-muted-foreground'">
                  {{ conversation.last }}
                </span>
              </span>
              <span class="shrink-0 text-right text-xs text-muted-foreground">
                <span v-if="conversation.last_at" class="block">{{ formatDate(conversation.last_at) }}</span>
                <span v-if="conversation.unread" class="mt-1 inline-block rounded-full bg-primary px-2 py-0.5 text-primary-foreground">
                  {{ conversation.unread }}
                </span>
              </span>
            </Link>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
