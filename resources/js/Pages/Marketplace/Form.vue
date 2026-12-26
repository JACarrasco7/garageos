<script setup lang="ts">
import { computed, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps<{
  vehicles: { id: number; brand: string; model: string; year: number; plate: string; share_history: boolean; photos_count: number }[]
  selected: number | null
  listing?: {
    id: number
    title: string
    description: string
    price: string
    is_negotiable: boolean
    location_city: string
    location_region: string
    status: string
  }
}>()

const statuses: Record<string, string> = { active: 'Publicado', reserved: 'Reservado', sold: 'Vendido', draft: 'Borrador' }

const form = useForm({
  vehicle_id: props.vehicles.some((vehicle) => vehicle.id === props.selected) ? props.selected : (props.vehicles[0]?.id ?? null),
  title: props.listing?.title ?? '',
  description: props.listing?.description ?? '',
  price: props.listing?.price ?? '',
  is_negotiable: props.listing?.is_negotiable ?? false,
  location_city: props.listing?.location_city ?? '',
  location_region: props.listing?.location_region ?? '',
  status: props.listing && props.listing.status in statuses ? props.listing.status : 'active',
})

const vehicle = computed(() => props.vehicles.find((item) => item.id === form.vehicle_id))

watch(
  vehicle,
  (current, previous) => {
    const suggested = previous ? `${previous.brand} ${previous.model} ${previous.year}` : ''
    if (current && form.title === suggested) form.title = `${current.brand} ${current.model} ${current.year}`
  },
  { immediate: true },
)

const save = () => {
  if (props.listing) form.patch(route('marketplace.update', props.listing.id))
  else form.post(route('marketplace.store-listing'))
}
</script>

<template>
  <Head :title="listing ? 'Editar anuncio' : 'Vender un coche'" />

  <WebLayout>
    <template #header>{{ listing ? 'Editar anuncio' : 'Vender un coche' }}</template>

    <div class="mx-auto max-w-2xl">
      <PageCard>
        <div v-if="!listing && !vehicles.length" class="space-y-4 pt-5">
          <p>Primero da de alta el coche que quieres vender.</p>
          <Button as-child><Link :href="route('vehicles.wizard')">Añadir un coche</Link></Button>
        </div>

        <form v-else class="space-y-5 pt-5" @submit.prevent="save">
          <div v-if="!listing" class="space-y-2">
            <Label for="vehicle">Coche</Label>
            <select id="vehicle" v-model="form.vehicle_id" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
              <option v-for="item in vehicles" :key="item.id" :value="item.id">
                {{ item.brand }} {{ item.model }} · {{ item.plate }}
              </option>
            </select>
            <p v-if="form.errors.vehicle_id" class="text-sm text-destructive">{{ form.errors.vehicle_id }}</p>
            <p v-if="vehicle" class="text-sm text-muted-foreground">
              Se usarán sus {{ vehicle.photos_count }} fotos. La matrícula no se enseña en el anuncio{{
                vehicle.share_history ? ', pero sí en el historial que compartes.' : '.'
              }}
              <Link v-if="!vehicle.share_history" :href="`${route('vehicles.show', vehicle.id)}#share`" class="text-primary underline">
                Comparte su historial para dar más confianza
              </Link>
            </p>
          </div>

          <div class="space-y-2">
            <Label for="title">Título</Label>
            <Input id="title" v-model="form.title" maxlength="150" required />
            <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
          </div>

          <div class="space-y-2">
            <Label for="price">Precio (€)</Label>
            <Input id="price" v-model="form.price" type="number" inputmode="decimal" min="1" step="0.01" required />
            <p v-if="form.errors.price" class="text-sm text-destructive">{{ form.errors.price }}</p>
            <label class="flex items-center gap-2 text-sm"><input v-model="form.is_negotiable" type="checkbox" /> Negociable</label>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="city">Ciudad</Label>
              <Input id="city" v-model="form.location_city" maxlength="100" required />
              <p v-if="form.errors.location_city" class="text-sm text-destructive">{{ form.errors.location_city }}</p>
            </div>
            <div class="space-y-2">
              <Label for="region">Provincia</Label>
              <Input id="region" v-model="form.location_region" maxlength="100" required />
              <p v-if="form.errors.location_region" class="text-sm text-destructive">{{ form.errors.location_region }}</p>
            </div>
          </div>

          <div class="space-y-2">
            <Label for="description">Descripción</Label>
            <Textarea id="description" v-model="form.description" rows="7" maxlength="5000" required />
            <p class="text-xs text-muted-foreground">Cuenta también los fallos: ahorra visitas en balde.</p>
            <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
          </div>

          <div v-if="listing" class="space-y-2">
            <Label for="status">Estado</Label>
            <select id="status" v-model="form.status" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
              <option v-for="(label, value) in statuses" :key="value" :value="value">{{ label }}</option>
            </select>
          </div>

          <Button type="submit" :disabled="form.processing">{{ listing ? 'Guardar' : 'Publicar' }}</Button>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
