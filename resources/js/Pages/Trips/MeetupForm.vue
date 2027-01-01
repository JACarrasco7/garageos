<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps<{
  routes: { id: number; title: string; region: string }[]
  selectedRoute: number | null
  meetup?: { id: number; title: string; description: string; place: string; city: string; max_attendees: number | null; starts_at: string }
}>()

const form = useForm({
  title: props.meetup?.title ?? '',
  description: props.meetup?.description ?? '',
  place: props.meetup?.place ?? '',
  city: props.meetup?.city ?? '',
  starts_at: props.meetup?.starts_at ?? '',
  max_attendees: props.meetup?.max_attendees ?? ('' as number | string),
  trip_route_id: props.selectedRoute as number | null,
})
const save = () => (props.meetup ? form.put(route('trips.meetups.update', props.meetup.id)) : form.post(route('trips.meetups.store')))
</script>

<template>
  <Head :title="meetup ? 'Editar quedada' : 'Organizar una quedada'" />

  <WebLayout>
    <template #header>{{ meetup ? 'Editar quedada' : 'Organizar una quedada' }}</template>

    <div class="mx-auto max-w-2xl">
      <PageCard>
        <form class="space-y-5 pt-5" @submit.prevent="save">
          <div class="space-y-2">
            <Label for="title">Título</Label>
            <Input id="title" v-model="form.title" maxlength="150" required class="h-11" />
            <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="starts_at">Día y hora</Label>
              <Input id="starts_at" v-model="form.starts_at" type="datetime-local" required class="h-11" />
              <p v-if="form.errors.starts_at" class="text-sm text-destructive">{{ form.errors.starts_at }}</p>
            </div>
            <div class="space-y-2">
              <Label for="max_attendees">Máximo de personas (opcional)</Label>
              <Input id="max_attendees" v-model="form.max_attendees" type="number" inputmode="numeric" min="2" max="1000" class="h-11" />
              <p v-if="form.errors.max_attendees" class="text-sm text-destructive">{{ form.errors.max_attendees }}</p>
            </div>
            <div class="space-y-2">
              <Label for="place">Sitio</Label>
              <Input id="place" v-model="form.place" maxlength="200" placeholder="Aparcamiento del centro comercial" required class="h-11" />
              <p v-if="form.errors.place" class="text-sm text-destructive">{{ form.errors.place }}</p>
            </div>
            <div class="space-y-2">
              <Label for="city">Ciudad</Label>
              <Input id="city" v-model="form.city" maxlength="100" required class="h-11" />
              <p v-if="form.errors.city" class="text-sm text-destructive">{{ form.errors.city }}</p>
            </div>
          </div>
          <p class="text-xs text-muted-foreground">Mejor un sitio público que tu casa: lo ve cualquiera con cuenta.</p>
          <div class="space-y-2">
            <Label for="route">Ruta (opcional)</Label>
            <select id="route" v-model="form.trip_route_id" class="h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
              <option :value="null">Sin ruta</option>
              <option v-for="item in routes" :key="item.id" :value="item.id">{{ item.title }} · {{ item.region }}</option>
            </select>
          </div>
          <div class="space-y-2">
            <Label for="description">Plan</Label>
            <Textarea id="description" v-model="form.description" rows="6" maxlength="5000" required />
            <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
          </div>
          <div class="sticky bottom-[4.5rem] z-30 -mx-5 flex items-center gap-3 border-t border-border bg-card px-4 py-3 pr-20 shadow-lg md:static md:mx-0 md:justify-end md:border-0 md:bg-transparent md:p-0 md:pr-0 md:shadow-none">
            <BigButton type="submit" :disabled="form.processing">{{ meetup ? 'Guardar' : 'Publicar' }}</BigButton>
          </div>
          <p class="text-center">
            <Link :href="route('trips.meetups.index')" class="inline-flex min-h-11 items-center text-[15px] text-link underline">Cancelar</Link>
          </p>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
