<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import PublicLayout from '@/layouts/PublicLayout.vue'
import ReportButton from '@/Components/ReportButton.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select'
import { Textarea } from '@/Components/ui/textarea'
import WorkshopMap, { type Place } from '@/Components/WorkshopMap.vue'
import { euros, formatDate } from '@/lib/format'
import { maintenanceTypes } from '@/lib/maintenance'

const props = defineProps<{
  workshop: {
    id: number
    name: string
    city: string | null
    province: string | null
    address: string | null
    phone: string | null
    email: string | null
    website: string | null
    opening_hours: string | null
    description: string | null
    services: string[]
    brands: string[]
    rating: number | null
    reviews_count: number
    is_verified: boolean
    is_unowned: boolean
    attribution: string | null
    place: Place | null
  }
  reviews: {
    id: number
    rating: number
    comment: string | null
    work_type: string | null
    vehicle: { brand: string; model: string } | null
    cost: number | null
    reply: string | null
    author: string
    date: string
    is_client: boolean
    is_mine: boolean
  }[]
  typeCounts: { work_type: string; count: number }[]
  filter: string | null
  myReview: { rating: number; comment: string | null; work_type: string | null; vehicle_id: number | null; cost: number | null } | null
  myVehicles: { id: number; brand: string; model: string }[]
  canReview: boolean
  isOwner: boolean
  canClaim: boolean
  myClaim: { status: 'pending' | 'approved' | 'rejected'; date: string } | null
}>()

const place = [props.workshop.address, props.workshop.city, props.workshop.province].filter(Boolean).join(', ')
// Con el punto marcado se va exacto; sin él, se busca por nombre y dirección.
const mapQuery = props.workshop.place ? `${props.workshop.place.lat},${props.workshop.place.lng}` : `${props.workshop.name}, ${place}`
const form = useForm({
  rating: props.myReview?.rating ?? 0,
  comment: props.myReview?.comment ?? '',
  work_type: props.myReview?.work_type ?? 'none',
  vehicle_id: props.myReview?.vehicle_id === null || props.myReview?.vehicle_id === undefined ? 'none' : String(props.myReview.vehicle_id),
  cost: props.myReview?.cost ?? '',
})
const save = () =>
  form
    .transform(({ work_type, vehicle_id, ...data }) => ({
      ...data,
      work_type: work_type === 'none' ? null : work_type,
      vehicle_id: vehicle_id === 'none' ? null : Number(vehicle_id),
    }))
    .post(route('workshops.review', props.workshop.id), { preserveScroll: true })

const replyForm = useForm({ reply: '' })
const replyingTo = ref<number | null>(null)
const editReply = (review: { id: number; reply: string | null }) => {
  replyingTo.value = review.id
  replyForm.reply = review.reply ?? ''
  replyForm.clearErrors()
}
const cancelReply = () => {
  replyingTo.value = null
  replyForm.reset()
}
const saveReply = (reviewId: number) =>
  replyForm.put(route('workshops.reviews.reply', [props.workshop.id, reviewId]), {
    preserveScroll: true,
    onSuccess: () => {
      replyingTo.value = null
      replyForm.reset()
    },
  })
const deleteReply = (reviewId: number) =>
  router.delete(route('workshops.reviews.reply.destroy', [props.workshop.id, reviewId]), { preserveScroll: true })

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const loginUrl = route('login')

const profileForm = useForm({
  website: props.workshop.website ?? '',
  opening_hours: props.workshop.opening_hours ?? '',
  brands: props.workshop.brands.join(', '),
  services: props.workshop.services.join(', '),
})
const saveProfile = () => profileForm.put(route('workshops.profile', props.workshop.id), { preserveScroll: true })

const pageErrors = computed(() => usePage().props.errors as Record<string, string>)
const claimForm = useForm({ message: '', phone: '', email: '' })
const sendClaim = () =>
  claimForm.post(route('workshops.claim', props.workshop.id), {
    preserveScroll: true,
    onSuccess: () => claimForm.reset(),
  })
</script>

<template>
  <Head :title="workshop.name" />

  <PublicLayout>
    <div class="mx-auto max-w-3xl space-y-8 px-4 py-8">
      <Link :href="route('workshops.public')" class="block w-fit text-sm text-primary underline">Todos los talleres</Link>
      <p v-if="!workshop.is_verified" class="rounded-lg bg-muted p-3 text-sm">Pendiente de comprobar: aún no sale en el directorio.</p>

      <header class="space-y-2">
        <h1 class="text-4xl font-bold">{{ workshop.name }}</h1>
        <p>
          <a
            :href="`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(mapQuery)}`"
            target="_blank"
            rel="noopener"
            class="underline"
          >{{ place }}</a>
        </p>
        <p v-if="workshop.attribution" class="text-sm text-muted-foreground">Datos de {{ workshop.attribution }}</p>
        <p class="flex flex-wrap gap-4">
          <a v-if="workshop.phone" :href="`tel:${workshop.phone.replace(/\s/g, '')}`" class="text-primary underline">{{ workshop.phone }}</a>
          <a v-if="workshop.email" :href="`mailto:${workshop.email}`" class="text-primary underline">{{ workshop.email }}</a>
          <a v-if="workshop.website" :href="workshop.website" target="_blank" rel="noopener" class="text-primary underline">{{ workshop.website }}</a>
        </p>
      </header>

      <WorkshopMap v-if="workshop.place" :places="[workshop.place]" />

      <section
        v-if="!workshop.is_unowned && !isOwner"
        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card p-4"
      >
        <p class="text-sm text-muted-foreground">¿Quieres que te digan cuánto costaría un arreglo? Pídeles un presupuesto.</p>
        <Button v-if="loggedIn" as-child><Link :href="route('quotes.create', { workshop: workshop.id })">Pedir presupuesto</Link></Button>
        <Button v-else as-child variant="outline"><Link :href="loginUrl">Entrar para pedir presupuesto</Link></Button>
      </section>

      <p v-if="workshop.description" class="whitespace-pre-line leading-relaxed">{{ workshop.description }}</p>
      <div v-if="workshop.opening_hours" class="whitespace-pre-line"><strong>Horario:</strong> {{ workshop.opening_hours }}</div>
      <p v-if="workshop.brands.length"><strong>Marcas:</strong> {{ workshop.brands.join(', ') }}</p>
      <p v-if="workshop.services.length"><strong>Servicios:</strong> {{ workshop.services.join(', ') }}</p>

      <section
        v-if="workshop.is_unowned && (!loggedIn || myClaim?.status === 'pending' || canClaim)"
        class="space-y-4 rounded-xl border border-border bg-card p-6"
      >
        <h2 class="text-lg font-semibold">¿Es tuyo este taller?</h2>
        <template v-if="!loggedIn">
          <p class="text-sm text-muted-foreground">Entra con tu cuenta para reclamar la ficha y poder gestionarla.</p>
          <Button as-child><Link :href="loginUrl">Entrar</Link></Button>
        </template>
        <template v-else-if="myClaim?.status === 'pending'">
          <p class="text-sm text-muted-foreground">
            Hemos recibido tu reclamación del {{ formatDate(myClaim.date) }}. Lo revisamos antes de darte la ficha; te
            avisaremos.
          </p>
        </template>
        <form v-else-if="canClaim" class="space-y-4" @submit.prevent="sendClaim">
          <p class="text-sm text-muted-foreground">
            Reclama esta ficha para gestionarla: responder las opiniones y confirmar trabajos. Lo revisamos antes de
            dártela.
          </p>
          <p v-if="myClaim?.status === 'rejected'" class="rounded-lg bg-muted p-3 text-sm">
            Tu reclamación anterior no se aprobó. Puedes intentarlo otra vez con más datos.
          </p>
          <div class="space-y-1">
            <Label for="claim-message">Cuéntanos por qué es tuyo</Label>
            <Textarea id="claim-message" v-model="claimForm.message" rows="3" maxlength="2000" required />
            <p v-if="claimForm.errors.message" class="text-sm text-destructive">{{ claimForm.errors.message }}</p>
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1">
              <Label for="claim-phone">Teléfono del negocio</Label>
              <Input id="claim-phone" v-model="claimForm.phone" maxlength="30" required />
              <p v-if="claimForm.errors.phone" class="text-sm text-destructive">{{ claimForm.errors.phone }}</p>
            </div>
            <div class="space-y-1">
              <Label for="claim-email">Correo del negocio (opcional)</Label>
              <Input id="claim-email" v-model="claimForm.email" type="email" maxlength="150" />
              <p v-if="claimForm.errors.email" class="text-sm text-destructive">{{ claimForm.errors.email }}</p>
            </div>
          </div>
          <p v-if="pageErrors.claim" class="text-sm text-destructive">{{ pageErrors.claim }}</p>
          <Button type="submit" :disabled="claimForm.processing">Enviar reclamación</Button>
        </form>
      </section>

      <form v-if="isOwner" class="space-y-4 rounded-xl border border-border bg-card p-6" @submit.prevent="saveProfile">
        <h2 class="text-lg font-semibold">Editar mi ficha</h2>
        <div class="space-y-1">
          <Label for="website">Web</Label>
          <Input id="website" v-model="profileForm.website" type="url" maxlength="255" placeholder="https://..." />
          <p v-if="profileForm.errors.website" class="text-sm text-destructive">{{ profileForm.errors.website }}</p>
        </div>
        <div class="space-y-1">
          <Label for="opening_hours">Horario</Label>
          <Textarea id="opening_hours" v-model="profileForm.opening_hours" rows="3" maxlength="500" placeholder="Lunes a viernes de 9:00 a 18:00" />
          <p v-if="profileForm.errors.opening_hours" class="text-sm text-destructive">{{ profileForm.errors.opening_hours }}</p>
        </div>
        <div class="space-y-1">
          <Label for="brands">Marcas, separadas por comas</Label>
          <Input id="brands" v-model="profileForm.brands" maxlength="500" placeholder="Seat, Volkswagen, Ford" />
          <p v-if="profileForm.errors.brands" class="text-sm text-destructive">{{ profileForm.errors.brands }}</p>
        </div>
        <div class="space-y-1">
          <Label for="profile_services">Servicios, separados por comas</Label>
          <Input id="profile_services" v-model="profileForm.services" maxlength="500" placeholder="Mecánica, neumáticos, aire acondicionado" />
          <p v-if="profileForm.errors.services" class="text-sm text-destructive">{{ profileForm.errors.services }}</p>
        </div>
        <Button type="submit" :disabled="profileForm.processing">Guardar ficha</Button>
      </form>

      <section class="space-y-4">
        <h2 class="text-2xl font-semibold">
          Opiniones
          <span v-if="workshop.rating !== null" class="text-lg font-normal text-muted-foreground">
            {{ workshop.rating.toLocaleString('es-ES') }} de 5
          </span>
        </h2>
        <div v-if="typeCounts.length" class="flex flex-wrap gap-2">
          <Button as-child size="sm" :variant="filter === null ? 'default' : 'outline'">
            <Link :href="route('workshops.public.show', workshop.id)">Todas ({{ workshop.reviews_count }})</Link>
          </Button>
          <Button
            v-for="item in typeCounts"
            :key="item.work_type"
            as-child
            size="sm"
            :variant="filter === item.work_type ? 'default' : 'outline'"
          >
            <Link :href="route('workshops.public.show', { workshop: workshop.id, type: item.work_type })">
              {{ maintenanceTypes[item.work_type] ?? item.work_type }} ({{ item.count }})
            </Link>
          </Button>
        </div>
        <p v-if="!reviews.length" class="text-muted-foreground">
          {{ filter ? 'No hay opiniones de ese trabajo.' : 'Todavía no hay ninguna.' }}
        </p>
        <ul class="divide-y divide-border">
          <li v-for="review in reviews" :key="review.id" class="space-y-1 py-4">
            <p class="flex flex-wrap items-center gap-x-2">
              <span>
                <strong>{{ review.rating }} de 5</strong> · {{ review.author }} · {{ formatDate(review.date) }}
                <span v-if="review.is_client" class="text-sm font-medium text-primary">· Cliente confirmado</span>
              </span>
              <span v-if="!review.is_mine" class="text-sm">
                <ReportButton v-if="loggedIn" type="review" :id="review.id" />
                <Link v-else :href="loginUrl" class="underline">Entrar para denunciar</Link>
              </span>
            </p>
            <p v-if="review.work_type || review.vehicle || review.cost !== null" class="flex flex-wrap gap-x-2 text-sm text-muted-foreground">
              <span v-if="review.work_type">{{ maintenanceTypes[review.work_type] ?? review.work_type }}</span>
              <span v-if="review.vehicle">{{ review.vehicle.brand }} {{ review.vehicle.model }}</span>
              <span v-if="review.cost !== null">{{ euros(review.cost) }}</span>
            </p>
            <p v-if="review.comment" class="whitespace-pre-line break-words">{{ review.comment }}</p>

            <div v-if="review.reply && replyingTo !== review.id" class="mt-2 space-y-1 rounded-lg bg-muted p-3 text-sm">
              <p class="font-medium">Respuesta del taller</p>
              <p class="whitespace-pre-line break-words">{{ review.reply }}</p>
              <div v-if="isOwner" class="flex flex-wrap gap-2 pt-1">
                <Button type="button" size="sm" variant="outline" @click="editReply(review)">Editar respuesta</Button>
                <Button type="button" size="sm" variant="outline" @click="deleteReply(review.id)">Borrar respuesta</Button>
              </div>
            </div>
            <form v-else-if="isOwner && replyingTo === review.id" class="mt-2 space-y-2" @submit.prevent="saveReply(review.id)">
              <Label :for="`reply-${review.id}`">Tu respuesta</Label>
              <Textarea :id="`reply-${review.id}`" v-model="replyForm.reply" rows="2" maxlength="500" />
              <p v-if="replyForm.errors.reply" class="text-sm text-destructive">{{ replyForm.errors.reply }}</p>
              <div class="flex flex-wrap gap-2">
                <Button type="submit" size="sm" :disabled="replyForm.processing">Guardar respuesta</Button>
                <Button type="button" size="sm" variant="outline" @click="cancelReply">Cancelar</Button>
              </div>
            </form>
            <Button v-else-if="isOwner" type="button" size="sm" variant="outline" @click="editReply(review)">Responder</Button>
          </li>
        </ul>
      </section>

      <form v-if="canReview" class="space-y-4 rounded-xl border border-border bg-card p-6" @submit.prevent="save">
        <fieldset>
          <legend class="mb-2 text-lg font-semibold">{{ myReview ? 'Tu opinión' : '¿Has ido a este taller?' }}</legend>
          <div class="flex gap-2">
            <label
              v-for="value in 5"
              :key="value"
              class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg border border-border has-[:checked]:bg-primary has-[:checked]:text-primary-foreground has-[:focus-visible]:ring-2"
            >
              <input v-model="form.rating" type="radio" name="rating" :value="value" class="sr-only" :aria-label="`${value} de 5`" />
              {{ value }}
            </label>
          </div>
          <p v-if="form.errors.rating" class="mt-2 text-sm text-destructive">Elige una nota del 1 al 5.</p>
        </fieldset>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-1">
            <Label for="work_type">Tipo de trabajo (opcional)</Label>
            <Select v-model="form.work_type">
              <SelectTrigger id="work_type" class="w-full"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="none">Sin especificar</SelectItem>
                <SelectItem v-for="(label, value) in maintenanceTypes" :key="value" :value="value">{{ label }}</SelectItem>
              </SelectContent>
            </Select>
            <p v-if="form.errors.work_type" class="text-sm text-destructive">{{ form.errors.work_type }}</p>
          </div>
          <div class="space-y-1">
            <Label for="cost">Lo que te costó (€, opcional)</Label>
            <Input id="cost" v-model="form.cost" type="number" inputmode="decimal" min="0.01" step="0.01" />
            <p v-if="form.errors.cost" class="text-sm text-destructive">{{ form.errors.cost }}</p>
          </div>
        </div>
        <div v-if="myVehicles.length" class="space-y-1">
          <Label for="vehicle_id">Tu coche (opcional)</Label>
          <Select v-model="form.vehicle_id">
            <SelectTrigger id="vehicle_id" class="w-full"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="none">Sin especificar</SelectItem>
              <SelectItem v-for="vehicle in myVehicles" :key="vehicle.id" :value="String(vehicle.id)">
                {{ vehicle.brand }} {{ vehicle.model }}
              </SelectItem>
            </SelectContent>
          </Select>
          <p v-if="form.errors.vehicle_id" class="text-sm text-destructive">{{ form.errors.vehicle_id }}</p>
        </div>
        <div class="space-y-1">
          <Label for="comment">Cuéntalo (opcional)</Label>
          <Textarea id="comment" v-model="form.comment" rows="3" maxlength="500" />
        </div>
        <Button type="submit" :disabled="form.processing || !form.rating">Guardar opinión</Button>
      </form>
    </div>
  </PublicLayout>
</template>
