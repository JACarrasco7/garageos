<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

const props = defineProps<{
  meta: { title: string; description: string }
  guide: { id: number; title: string; summary: string; published_at: string | null; updated_at: string; html: string }
  canManage: boolean
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))

const { confirm } = useConfirm()

const remove = async () => {
  const confirmed = await confirm({
    title: 'Borrar guía',
    message: '¿Borrar esta guía?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('guides.destroy', props.guide.id))
}
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <component :is="layout">
    <template v-if="loggedIn" #header>Guías</template>
    <template v-else #title>Guías</template>

    <article class="mx-auto max-w-2xl" :class="loggedIn ? '' : 'px-4 py-8'">
      <Link :href="route('guides.index')" class="text-sm text-primary underline">Todas las guías</Link>
      <h2 class="mt-4 text-4xl font-bold leading-tight">{{ guide.title }}</h2>
      <p class="mt-3 text-lg text-muted-foreground">{{ guide.summary }}</p>
      <p class="mt-2 text-sm text-muted-foreground">
        {{ guide.published_at ? `Revisada el ${formatDate(guide.updated_at)}` : 'Borrador: solo lo ves tú' }}
        <template v-if="canManage">
          · <Link :href="route('guides.edit', guide.id)" class="underline">Editar</Link> ·
          <button type="button" class="underline" @click="remove">Borrar</button>
        </template>
      </p>
      <!-- El servidor convierte el Markdown y elimina cualquier HTML escrito a mano. -->
      <div class="guide-body mt-8" v-html="guide.html" />
    </article>
  </component>
</template>

<style scoped>
.guide-body {
  line-height: 1.75;
}
.guide-body :deep(h2) {
  margin: 2rem 0 0.75rem;
  font-size: 1.5rem;
  font-weight: 600;
  line-height: 1.3;
}
.guide-body :deep(h3) {
  margin: 1.5rem 0 0.5rem;
  font-size: 1.2rem;
  font-weight: 600;
}
.guide-body :deep(p),
.guide-body :deep(ul),
.guide-body :deep(ol),
.guide-body :deep(table) {
  margin-bottom: 1rem;
}
.guide-body :deep(ul) {
  list-style: disc;
  padding-left: 1.5rem;
}
.guide-body :deep(ol) {
  list-style: decimal;
  padding-left: 1.5rem;
}
.guide-body :deep(a) {
  color: var(--primary);
  text-decoration: underline;
}
.guide-body :deep(table) {
  width: 100%;
  border-collapse: collapse;
}
.guide-body :deep(th),
.guide-body :deep(td) {
  border-bottom: 1px solid var(--border);
  padding: 0.5rem 1rem 0.5rem 0;
  text-align: left;
  vertical-align: top;
}
</style>
