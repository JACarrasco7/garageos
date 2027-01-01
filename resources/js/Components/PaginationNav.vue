<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

interface PageLink {
  url: string | null
  label: string
  active: boolean
}

defineProps<{
  links: PageLink[]
}>()
</script>

<template>
  <nav v-if="links.length > 3" class="mt-4 flex flex-wrap gap-2" aria-label="Páginas">
    <template v-for="(link, index) in links" :key="index">
      <Link
        v-if="link.url"
        :href="link.url"
        preserve-scroll
        :aria-current="link.active ? 'page' : undefined"
        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[10px] border px-3 text-sm font-medium"
        :class="link.active ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-card text-foreground hover:bg-accent'"
        v-html="link.label"
      />
      <span
        v-else
        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[10px] border border-border px-3 text-sm text-muted-foreground"
        v-html="link.label"
      />
    </template>
  </nav>
</template>
