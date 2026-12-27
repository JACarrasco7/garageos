<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'

const props = defineProps<{
  reply: { id: number; helpful_count: number; helpful: boolean; mine: boolean; hidden: boolean }
  loggedIn: boolean
  loginUrl: string
}>()

const keep = { preserveScroll: true, preserveState: true }

const toggle = () => {
  if (props.reply.helpful) {
    router.delete(route('community.replies.helpful.destroy', props.reply.id), keep)
  } else {
    router.post(route('community.replies.helpful.store', props.reply.id), {}, keep)
  }
}
</script>

<template>
  <span v-if="reply.hidden || reply.mine" class="text-muted-foreground">Me ha servido ({{ reply.helpful_count }})</span>
  <Link v-else-if="!loggedIn" :href="loginUrl" class="inline-flex min-h-10 items-center underline">Me ha servido ({{ reply.helpful_count }})</Link>
  <button
    v-else
    type="button"
    class="inline-flex min-h-10 items-center underline"
    :aria-pressed="reply.helpful"
    :title="reply.helpful ? 'Quitar tu voto' : undefined"
    @click="toggle"
  >
    {{ reply.helpful ? 'Me ha servido ✓' : 'Me ha servido' }} ({{ reply.helpful_count }})
  </button>
</template>
