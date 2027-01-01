<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'

defineProps<{
  meta: { title: string; description: string }
  guides: { id: number; title: string; slug: string; summary: string; published_at: string | null }[]
  canManage: boolean
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <component :is="layout">
    <template v-if="loggedIn" #header>Guías</template>
    <template v-else #title>Guías</template>

    <div class="mx-auto max-w-3xl space-y-6" :class="loggedIn ? '' : 'px-4 py-8'">
      <div v-if="canManage" class="flex flex-wrap items-center justify-between gap-3">
        <Button as-child size="sm" class="ml-auto min-h-11"><Link :href="route('guides.create')">Escribir una guía</Link></Button>
      </div>
      <div v-if="!guides.length" class="space-y-4">
        <p class="text-[15px] text-muted-foreground">Estamos preparando las primeras. Mientras tanto, puedes preguntar en el foro.</p>
        <div class="max-w-xs">
          <BigButton :href="route('community.index')">Ir al foro</BigButton>
        </div>
      </div>
      <ul class="divide-y divide-border">
        <li v-for="guide in guides" :key="guide.id">
          <Link :href="route('guides.show', guide.slug)" class="block py-6">
            <h2 class="text-xl font-semibold">{{ guide.title }}</h2>
            <p class="mt-1 text-muted-foreground">{{ guide.summary }}</p>
            <p class="mt-2 text-sm text-muted-foreground">
              {{ guide.published_at ? formatDate(guide.published_at) : 'Borrador: solo lo ves tú' }}
            </p>
          </Link>
        </li>
      </ul>
    </div>
  </component>
</template>
