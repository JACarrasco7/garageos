<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import PageCard from '@/Components/PageCard.vue'
import ForumPhotos from '@/Components/ForumPhotos.vue'
import PhotoPicker from '@/Components/PhotoPicker.vue'
import ReportButton from '@/Components/ReportButton.vue'
import ReplyHelpful from '@/Components/ReplyHelpful.vue'
import ShareButtons from '@/Components/ShareButtons.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { formatDate, formatKm } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

interface Post {
  photos: { id: number; url: string }[]
  car: { id?: number; name: string } | null
}

interface Reply extends Post {
  id: number
  body: string
  author: string
  author_url: string | null
  created_at: string
  mine: boolean
  hidden: boolean
  solution: boolean
  helpful_count: number
  helpful: boolean
}

const props = defineProps<{
  meta: { title: string; description: string }
  topic: Post & {
    id: number
    slug: string
    title: string
    body: string
    brand: string | null
    model: string | null
    engine: string | null
    km: number | null
    model_url: string | null
    author: string
    author_url: string | null
    created_at: string
    locked: boolean
    hidden: boolean
    mine: boolean
    solved: boolean
    following: boolean
    can_mark_solution: boolean
    replies_count: number
  }
  solution: Reply | null
  replies: { data: Reply[]; prev_page_url: string | null; next_page_url: string | null }
  canModerate: boolean
  issue: { id: number; vehicle_id: number; title: string; km: number; url: string } | null
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))
const loginUrl = computed(() => route('community.enter', props.topic.slug))

const form = useForm({ body: '', photos: [] as File[] })
const photoError = computed(() => Object.entries(form.errors).find(([field]) => field.startsWith('photos'))?.[1])
const editForm = useForm({ body: '' })
const editing = ref<number | null>(null)
const keep = { preserveScroll: true, preserveState: true }

const send = () => form.post(route('community.replies.store', props.topic.id), { ...keep, onSuccess: () => form.reset() })
const startEdit = (reply: Reply) => {
  editing.value = reply.id
  editForm.clearErrors()
  editForm.body = reply.body
}
const saveEdit = () =>
  editForm.put(route('community.replies.update', editing.value!), { ...keep, onSuccess: () => (editing.value = null) })
const { confirm } = useConfirm()

const removeReply = async (id: number) => {
  const confirmed = await confirm({
    title: 'Borrar respuesta',
    message: '¿Borrar tu respuesta?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('community.replies.destroy', id), keep)
}
const removeTopic = async () => {
  const confirmed = await confirm({
    title: 'Borrar tema',
    message: '¿Borrar este tema?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('community.destroy', props.topic.id))
}
const setHidden = (type: string, id: number, hidden: boolean) => router.put(route('community.visibility', { type, id }), { hidden }, keep)
const setLocked = (locked: boolean) => router.put(route('community.lock', props.topic.id), { locked }, keep)
const toggleFollow = () =>
  props.topic.following
    ? router.delete(route('community.unfollow', props.topic.id), keep)
    : router.post(route('community.follow', props.topic.id), {}, keep)
const markSolution = (reply: Reply) =>
  router.put(route('community.solution.update', props.topic.id), { reply_id: reply.id }, keep)
const clearSolution = () => router.delete(route('community.solution.destroy', props.topic.id), keep)
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <component :is="layout">
    <template v-if="loggedIn" #header>Foro</template>
    <template v-else #title>Foro</template>

    <div class="mx-auto max-w-3xl space-y-6" :class="loggedIn ? '' : 'px-4 py-8'">
      <Link :href="route('community.index')" class="inline-flex min-h-11 w-fit items-center text-sm text-link underline">Todos los temas</Link>

      <PageCard>
        <article class="space-y-4 pt-5">
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="break-words text-[26px] font-bold leading-tight text-foreground">{{ topic.title }}</h2>
              <Badge v-if="topic.solved" variant="secondary">Resuelto</Badge>
            </div>
            <p class="text-sm text-muted-foreground">
              <Link v-if="topic.author_url" :href="topic.author_url" class="underline">{{ topic.author }}</Link>
              <template v-else>{{ topic.author }}</template>
              · {{ formatDate(topic.created_at) }}
              <template v-if="topic.brand">
                · <Link v-if="topic.model_url" :href="topic.model_url" class="underline">{{ topic.brand }} {{ topic.model }}</Link>
                <template v-else>{{ topic.brand }} {{ topic.model }}</template>
              </template>
              <template v-if="topic.engine"> · {{ topic.engine }}</template>
              <template v-if="topic.km != null"> · {{ formatKm(topic.km) }}</template>
              <template v-if="topic.car">
                · <Link v-if="topic.car.id" :href="route('club.show', topic.car.id)" class="underline">su {{ topic.car.name }}</Link>
                <span v-else>su {{ topic.car.name }}</span>
              </template>
            </p>
          </div>
          <p class="whitespace-pre-line break-words leading-relaxed">{{ topic.body }}</p>
          <ForumPhotos :photos="topic.photos" :editable="topic.mine" />
          <ShareButtons v-if="!topic.hidden" :url="route('community.show', topic.slug)" :title="topic.title" />
          <div class="flex flex-wrap gap-4 text-sm text-muted-foreground [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-11 [&_button]:items-center">
            <template v-if="loggedIn">
              <button type="button" class="underline" @click="toggleFollow">
                {{ topic.following ? 'Dejar de seguir' : 'Seguir' }}
              </button>
              <template v-if="topic.mine">
                <Link :href="route('community.edit', topic.id)" class="underline">Editar</Link>
                <button v-if="!topic.replies_count" type="button" class="underline" @click="removeTopic">Borrar</button>
              </template>
              <ReportButton v-else type="topic" :id="topic.id" />
              <template v-if="canModerate">
                <button type="button" class="underline" @click="setLocked(!topic.locked)">{{ topic.locked ? 'Abrir' : 'Cerrar' }}</button>
                <button type="button" class="underline" @click="setHidden('topic', topic.id, !topic.hidden)">
                  {{ topic.hidden ? 'Volver a mostrar' : 'Ocultar' }}
                </button>
              </template>
            </template>
            <template v-else>
              <Link :href="loginUrl" class="underline">Entrar para seguir</Link>
              <Link :href="loginUrl" class="underline">Entrar para denunciar</Link>
            </template>
          </div>
        </article>
      </PageCard>

      <PageCard v-if="solution" title="Esto lo solucionó" class-name="border-2 border-primary">
        <article class="space-y-2 pt-2">
          <p class="text-sm text-muted-foreground">
            <strong class="text-foreground">
              <Link v-if="solution.author_url" :href="solution.author_url" class="underline">{{ solution.author }}</Link>
              <template v-else>{{ solution.author }}</template>
            </strong> · {{ formatDate(solution.created_at) }}
          </p>
          <p class="whitespace-pre-line break-words leading-relaxed">{{ solution.body }}</p>
          <ForumPhotos :photos="solution.photos" :editable="false" />
          <div class="flex flex-wrap gap-4 text-sm text-muted-foreground [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-11 [&_button]:items-center">
            <ReplyHelpful :reply="solution" :logged-in="loggedIn" :login-url="loginUrl" />
            <button v-if="topic.can_mark_solution" type="button" class="underline" @click="clearSolution">Quitar solución</button>
          </div>
        </article>
      </PageCard>

      <PageCard v-if="issue && topic.solved" title="¿Lo guardamos en el historial del coche?" class-name="border-2 border-primary">
        <div class="space-y-3 pt-2">
          <p class="text-[15px] text-muted-foreground">
            Guarda esta solución como trabajo de tu coche y la avería «{{ issue.title }}» quedará cerrada.
          </p>
          <BigButton :href="issue.url">Guardar como trabajo y cerrar la avería</BigButton>
        </div>
      </PageCard>

      <PageCard v-if="replies.data.length" :title="`${topic.replies_count} ${topic.replies_count === 1 ? 'respuesta' : 'respuestas'}`">
        <ol>
          <li
            v-for="reply in replies.data"
            :key="reply.id"
            class="space-y-2 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
            :class="{ '[&_p]:text-muted-foreground': reply.hidden, 'border-l-2 border-l-primary pl-3': reply.solution }"
          >
            <p class="text-[15px] text-muted-foreground">
              <strong class="text-foreground">
                <Link v-if="reply.author_url" :href="reply.author_url" class="underline">{{ reply.author }}</Link>
                <template v-else>{{ reply.author }}</template>
              </strong> · {{ formatDate(reply.created_at) }}
              <template v-if="reply.car">
                · <Link v-if="reply.car.id" :href="route('club.show', reply.car.id)" class="underline">su {{ reply.car.name }}</Link>
                <span v-else>su {{ reply.car.name }}</span>
              </template>
              <template v-if="reply.hidden"> · oculta</template>
              <Badge v-if="reply.solution" variant="secondary" class="ml-1">Esto lo solucionó</Badge>
            </p>
            <form v-if="editing === reply.id" class="space-y-2" @submit.prevent="saveEdit">
              <Label :for="`edit-${reply.id}`" class="sr-only">Editar respuesta</Label>
              <Textarea :id="`edit-${reply.id}`" v-model="editForm.body" rows="4" maxlength="10000" required />
              <p v-if="editForm.errors.body" class="text-sm text-destructive">{{ editForm.errors.body }}</p>
              <div class="flex gap-2">
                <Button type="submit" size="sm" class="min-h-11" :disabled="editForm.processing">Guardar</Button>
                <Button type="button" size="sm" variant="ghost" class="min-h-11" @click="editing = null">Cancelar</Button>
              </div>
            </form>
            <template v-else>
              <p class="whitespace-pre-line break-words leading-relaxed">{{ reply.body }}</p>
              <ForumPhotos :photos="reply.photos" :editable="reply.mine" />
              <div class="flex flex-wrap gap-4 text-sm text-muted-foreground [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-11 [&_button]:items-center">
                <ReplyHelpful :reply="reply" :logged-in="loggedIn" :login-url="loginUrl" />
                <template v-if="reply.mine">
                  <button type="button" class="underline" @click="startEdit(reply)">Editar</button>
                  <button type="button" class="underline" @click="removeReply(reply.id)">Borrar</button>
                </template>
                <ReportButton v-else-if="loggedIn" type="reply" :id="reply.id" />
                <Link v-else :href="loginUrl" class="underline">Entrar para denunciar</Link>
                <template v-if="topic.can_mark_solution && !reply.hidden">
                  <button v-if="reply.solution" type="button" class="underline" @click="clearSolution">Quitar solución</button>
                  <button v-else type="button" class="underline" @click="markSolution(reply)">Esto lo solucionó</button>
                </template>
                <button v-if="canModerate" type="button" class="underline" @click="setHidden('reply', reply.id, !reply.hidden)">
                  {{ reply.hidden ? 'Volver a mostrar' : 'Ocultar' }}
                </button>
              </div>
            </template>
          </li>
        </ol>
        <div v-if="replies.prev_page_url || replies.next_page_url" class="flex justify-between gap-2 pt-4">
          <Button v-if="replies.prev_page_url" as-child variant="outline" class="min-h-11"><Link :href="replies.prev_page_url">Anteriores</Link></Button>
          <Button v-if="replies.next_page_url" as-child variant="outline" class="ml-auto min-h-11"><Link :href="replies.next_page_url">Siguientes</Link></Button>
        </div>
      </PageCard>

      <PageCard v-if="!topic.locked" title="Responder">
        <form v-if="loggedIn" class="space-y-3 pt-2" @submit.prevent="send">
          <Label for="body" class="sr-only">Tu respuesta</Label>
          <Textarea id="body" v-model="form.body" rows="4" maxlength="10000" required />
          <p v-if="form.errors.body" class="text-sm text-destructive">{{ form.errors.body }}</p>
          <PhotoPicker v-model="form.photos" :error="photoError" />
          <BigButton type="submit" :disabled="form.processing">Publicar</BigButton>
        </form>
        <div v-else class="space-y-3 pt-2">
          <p class="text-sm text-muted-foreground">Entra con tu cuenta para responder a este tema.</p>
          <BigButton :href="loginUrl">Entrar para responder</BigButton>
        </div>
      </PageCard>
      <p v-else class="text-center text-sm text-muted-foreground">Este tema está cerrado.</p>
    </div>
  </component>
</template>
