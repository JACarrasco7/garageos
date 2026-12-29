<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'

defineProps<{
  guides: { id: number; title: string; slug: string; summary: string; published_at: string | null }[]
  canManage: boolean
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))
</script>

<template>
  <Head title="Guías para cuidar y vender tu coche">
    <meta name="description" content="Mantenimiento, ITV, papeles y venta entre particulares, explicado claro." />
  </Head>

  <component :is="layout">
    <template v-if="loggedIn" #header>Guías</template>

    <div class="mx-auto max-w-3xl space-y-6" :class="loggedIn ? '' : 'px-4 py-8'">
      <div v-if="!loggedIn || canManage" class="flex flex-wrap items-center justify-between gap-3" :class="loggedIn ? '' : 'mb-8'">
        <h1 v-if="!loggedIn" class="text-4xl font-bold">Guías</h1>
        <Button v-if="canManage" as-child size="sm" class="ml-auto"><Link :href="route('guides.create')">Escribir una guía</Link></Button>
      </div>
      <p v-if="!guides.length" class="text-muted-foreground">Estamos preparando las primeras.</p>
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
