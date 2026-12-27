<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import WorkshopMap from '@/Components/WorkshopMap.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { formatDate, formatKm } from '@/lib/format'

const props = defineProps<{
  workshop: {
    id: number
    name: string
    address: string | null
    city: string | null
    province: string | null
    phone: string | null
    email: string | null
    website: string | null
    opening_hours: string | null
    description: string | null
    services: string
    brands: string
    is_verified: boolean
    lat: number | null
    lng: number | null
  } | null
  jobs: { id: number; title: string; service_date: string; km_at_service: number; is_verified: boolean; vehicle: string; plate: string }[]
}>()

const fields = [
  { name: 'name', label: 'Nombre', required: true, max: 100 },
  { name: 'address', label: 'Dirección', required: true, max: 200 },
  { name: 'city', label: 'Ciudad', required: true, max: 100 },
  { name: 'province', label: 'Provincia', required: false, max: 100 },
  { name: 'phone', label: 'Teléfono', required: true, max: 20 },
  { name: 'email', label: 'Correo público', required: false, max: 150 },
  { name: 'website', label: 'Web', required: false, max: 255 },
] as const

const form = useForm({
  name: props.workshop?.name ?? '',
  address: props.workshop?.address ?? '',
  city: props.workshop?.city ?? '',
  province: props.workshop?.province ?? '',
  phone: props.workshop?.phone ?? '',
  email: props.workshop?.email ?? '',
  website: props.workshop?.website ?? '',
  opening_hours: props.workshop?.opening_hours ?? '',
  description: props.workshop?.description ?? '',
  services: props.workshop?.services ?? '',
  brands: props.workshop?.brands ?? '',
  lat: props.workshop?.lat ?? null,
  lng: props.workshop?.lng ?? null,
})
const places = computed(() =>
  form.lat === null || form.lng === null ? [] : [{ name: form.name || 'Mi taller', lat: form.lat, lng: form.lng }],
)
const pick = (lat: number | null, lng: number | null) => Object.assign(form, { lat, lng })
const save = () => form.post(route('workshops.save'), { preserveScroll: true })
const answer = (id: number, done: boolean) => router.put(route('workshops.confirm', id), { done }, { preserveScroll: true })
</script>

<template>
  <Head title="Mi taller" />

  <WebLayout>
    <template #header>Mi taller</template>

    <div class="mx-auto max-w-3xl space-y-6">
      <p v-if="workshop && !workshop.is_verified" class="rounded-lg bg-muted p-3 text-sm">
        Estamos comprobando los datos. Cuando estén, saldrás en el directorio y podrás confirmar trabajos.
      </p>

      <PageCard v-if="workshop?.is_verified" title="Trabajos que te atribuyen">
        <p v-if="!jobs.length" class="text-sm text-muted-foreground">
          Cuando un cliente apunte un trabajo tuyo, te pediremos que lo confirmes aquí.
        </p>
        <ul v-else class="divide-y divide-border">
          <li v-for="job in jobs" :key="job.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
            <div>
              <p class="font-medium text-foreground">{{ job.title }}</p>
              <p class="text-muted-foreground">
                {{ job.vehicle }} · {{ job.plate }} · {{ formatDate(job.service_date) }} · {{ formatKm(job.km_at_service) }}
              </p>
            </div>
            <p v-if="job.is_verified" class="font-medium text-primary">Confirmado</p>
            <div v-else class="flex gap-2">
              <Button size="sm" @click="answer(job.id, true)">Lo hicimos</Button>
              <Button size="sm" variant="outline" @click="answer(job.id, false)">No es nuestro</Button>
            </div>
          </li>
        </ul>
      </PageCard>

      <PageCard :title="workshop ? 'Datos del taller' : 'Da de alta tu taller'">
        <form class="space-y-5" @submit.prevent="save">
          <div class="grid gap-4 sm:grid-cols-2">
            <div v-for="field in fields" :key="field.name" class="space-y-2">
              <Label :for="field.name">{{ field.label }}</Label>
              <Input :id="field.name" v-model="form[field.name]" :maxlength="field.max" :required="field.required" />
              <p v-if="form.errors[field.name]" class="text-sm text-destructive">{{ form.errors[field.name] }}</p>
            </div>
          </div>
          <div class="space-y-2">
            <Label for="services">Servicios, separados por comas</Label>
            <Input id="services" v-model="form.services" maxlength="500" placeholder="Mecánica, neumáticos, aire acondicionado" />
          </div>
          <div class="space-y-2">
            <Label for="brands">Marcas, separadas por comas</Label>
            <Input id="brands" v-model="form.brands" maxlength="500" placeholder="Seat, Volkswagen, Ford" />
          </div>
          <div class="space-y-2">
            <Label for="opening_hours">Horario</Label>
            <Textarea id="opening_hours" v-model="form.opening_hours" rows="3" maxlength="500" placeholder="Lunes a viernes de 9:00 a 18:00" />
          </div>
          <div class="space-y-2">
            <Label for="description">Descripción</Label>
            <Textarea id="description" v-model="form.description" rows="4" maxlength="2000" />
          </div>
          <div class="space-y-2">
            <p class="text-sm font-medium">Dónde está (opcional)</p>
            <p class="text-sm text-muted-foreground">Acerca el mapa y toca encima de tu taller para que salga en el mapa del directorio.</p>
            <WorkshopMap :places="places" editable @pick="pick" />
            <Button v-if="places.length" type="button" variant="outline" size="sm" @click="pick(null, null)">Quitar el punto</Button>
          </div>
          <div class="flex flex-wrap gap-3">
            <Button type="submit" :disabled="form.processing">Guardar</Button>
            <Button v-if="workshop" as-child variant="outline"><Link :href="route('workshops.public.show', workshop.id)">Ver mi ficha</Link></Button>
          </div>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
