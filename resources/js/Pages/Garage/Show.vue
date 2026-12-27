<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatKm } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

const props = defineProps<{
  garage: { id: number; name: string }
  vehicles: { id: number; plate: string; brand: string; model: string; year: number; current_km: number; is_active: boolean }[]
}>()

const form = useForm({ name: props.garage.name })
const save = () => form.put(route('garages.update', props.garage.id), { preserveScroll: true })

const { confirm } = useConfirm()

const remove = async () => {
  const confirmed = await confirm({
    title: 'Borrar garaje',
    message: `¿Borrar «${props.garage.name}»?`,
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('garages.destroy', props.garage.id))
}
</script>

<template>
  <Head :title="garage.name" />

  <WebLayout>
    <template #header>{{ garage.name }}</template>

    <div class="mx-auto max-w-2xl space-y-6">
      <Link :href="route('garages.index')" class="block w-fit text-sm text-primary underline">Todos los garajes</Link>

      <PageCard title="Coches">
        <template v-if="!vehicles.length">
          <p class="mb-4 text-sm text-muted-foreground">Este garaje está vacío.</p>
          <Button as-child size="sm"><Link :href="route('vehicles.create')">Añadir un coche</Link></Button>
        </template>
        <ul v-else class="divide-y divide-border">
          <li v-for="vehicle in vehicles" :key="vehicle.id">
            <Link :href="route('vehicles.show', vehicle.id)" class="flex items-center justify-between gap-3 py-3 text-sm">
              <span>
                <span class="block font-medium text-foreground">{{ vehicle.brand }} {{ vehicle.model }}</span>
                <span class="text-muted-foreground">{{ vehicle.plate }} · {{ vehicle.year }}{{ vehicle.is_active ? '' : ' · inactivo' }}</span>
              </span>
              <span class="text-muted-foreground">{{ formatKm(vehicle.current_km) }}</span>
            </Link>
          </li>
        </ul>
      </PageCard>

      <PageCard title="Nombre">
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="save">
          <div class="min-w-48 flex-1 space-y-1">
            <Label for="name" class="sr-only">Nombre</Label>
            <Input id="name" v-model="form.name" maxlength="80" required />
          </div>
          <Button type="submit" :disabled="form.processing">Guardar</Button>
          <Button v-if="!vehicles.length" type="button" variant="ghost" @click="remove">Borrar garaje</Button>
        </form>
        <p v-if="form.errors.name" class="mt-2 text-sm text-destructive">{{ form.errors.name }}</p>
      </PageCard>
    </div>
  </WebLayout>
</template>
