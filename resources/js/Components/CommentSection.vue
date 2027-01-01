<script setup lang="ts">
import { computed } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import BigButton from '@/Components/BigButton.vue'
import PageCard from '@/Components/PageCard.vue'
import ReportButton from '@/Components/ReportButton.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

interface CommentItem {
  id: number
  body: string
  author: string
  author_url: string | null
  created_at: string
  mine: boolean
  hidden: boolean
}

const props = defineProps<{
  commentable: { type: 'route' | 'meetup' | 'car'; id: number }
  comments: { data: CommentItem[]; total: number; prev_page_url: string | null; next_page_url: string | null }
  canModerate: boolean
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const form = useForm({ body: '' })
const keep = { preserveScroll: true, preserveState: true }

const send = () =>
  form.post(route('community.comments.store', { type: props.commentable.type, id: props.commentable.id }), {
    ...keep,
    onSuccess: () => form.reset(),
  })

const { confirm } = useConfirm()

const remove = async (id: number) => {
  const confirmed = await confirm({
    title: 'Borrar comentario',
    message: '¿Borrar tu comentario?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('community.comments.destroy', id), keep)
}

const setHidden = (id: number, hidden: boolean) =>
  router.put(route('community.visibility', { type: 'comment', id }), { hidden }, keep)

const title = computed(() => (props.comments.total > 0 ? `Comentarios (${props.comments.total})` : 'Comentarios'))
</script>

<template>
  <PageCard :title="title">
    <div class="space-y-4 pt-2">
      <p v-if="!comments.data.length" class="text-sm text-muted-foreground">Todavía no hay comentarios.</p>

      <ol v-else>
        <li
          v-for="comment in comments.data"
          :key="comment.id"
          class="space-y-2 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
          :class="{ '[&_p]:text-muted-foreground': comment.hidden }"
        >
          <p class="text-[15px] text-muted-foreground">
            <strong class="text-foreground">
              <Link v-if="comment.author_url" :href="comment.author_url" class="underline">{{ comment.author }}</Link>
              <template v-else>{{ comment.author }}</template>
            </strong>
            · {{ formatDate(comment.created_at) }}
            <template v-if="comment.hidden"> · oculto</template>
          </p>
          <p class="whitespace-pre-line break-words leading-relaxed">{{ comment.body }}</p>
          <div class="flex flex-wrap gap-4 text-sm text-muted-foreground [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-11 [&_button]:items-center">
            <template v-if="comment.mine">
              <button type="button" class="underline" @click="remove(comment.id)">Borrar</button>
            </template>
            <ReportButton v-else-if="loggedIn" type="comment" :id="comment.id" />
            <button v-if="canModerate" type="button" class="underline" @click="setHidden(comment.id, !comment.hidden)">
              {{ comment.hidden ? 'Volver a mostrar' : 'Ocultar' }}
            </button>
          </div>
        </li>
      </ol>

      <div v-if="comments.prev_page_url || comments.next_page_url" class="flex justify-between gap-2 pt-2">
        <Button v-if="comments.prev_page_url" as-child variant="outline" class="min-h-11"><Link :href="comments.prev_page_url">Anteriores</Link></Button>
        <Button v-if="comments.next_page_url" as-child variant="outline" class="ml-auto min-h-11"><Link :href="comments.next_page_url">Siguientes</Link></Button>
      </div>

      <form v-if="loggedIn" class="space-y-3 border-t border-border pt-4" @submit.prevent="send">
        <Label for="comment-body" class="sr-only">Tu comentario</Label>
        <Textarea id="comment-body" v-model="form.body" rows="3" maxlength="2000" placeholder="Deja tu comentario" required />
        <p v-if="form.errors.body" class="text-sm text-destructive">{{ form.errors.body }}</p>
        <BigButton type="submit" :disabled="form.processing">Publicar comentario</BigButton>
      </form>
      <div v-else class="space-y-3 border-t border-border pt-4">
        <p class="text-sm text-muted-foreground">Entra con tu cuenta para comentar.</p>
        <BigButton :href="route('login')">Entrar para comentar</BigButton>
      </div>
    </div>
  </PageCard>
</template>
