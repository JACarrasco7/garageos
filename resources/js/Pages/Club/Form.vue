<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { useConfirm } from '@/Composables/useConfirm'
import WebLayout from '@/layouts/WebLayout.vue'

const props = defineProps<{
  vehicle: { id: number; brand: string; model: string }
  car: { id: number; body: string | null; hidden_at: string | null } | null
  photos: string[]
  mods: { id: number; title: string; year: number }[]
}>()

const form = useForm({ body: props.car?.body ?? '' })
const save = () => form.put(route('club.save', props.vehicle.id))
const { confirm } = useConfirm()

const remove = async () => {
  const confirmed = await confirm({
    title: 'Quitar del club',
    message: 'Dejará de verse en el club y se pierden sus «me gusta». El coche y su historial siguen igual.',
    confirmLabel: 'Quitar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('club.destroy', props.vehicle.id))
}
</script>

<template>
  <Head title="Enseñar mi coche" />

  <WebLayout>
    <template #header>{{ vehicle.brand }} {{ vehicle.model }} en el club</template>

    <div class="mx-auto max-w-2xl space-y-6">
      <p v-if="car?.hidden_at" class="rounded-lg border border-destructive p-4 text-sm text-destructive">
        Un moderador lo ha ocultado. Si crees que es un error, escríbenos.
      </p>

      <PageCard title="Fotos">
        <div class="space-y-3">
          <div v-if="photos.length" class="flex flex-wrap gap-2">
            <img v-for="photo in photos" :key="photo" :src="photo" alt="" class="h-20 w-20 rounded-lg object-cover" />
          </div>
          <p v-else class="text-sm">Hace falta al menos una foto del coche.</p>
          <p class="text-sm text-muted-foreground">Salen las que no son privadas. Si no quieres que se vea la matrícula, tápala antes de subirlas.</p>
          <Button as-child size="sm" variant="outline">
            <Link :href="route('vehicles.photos.index', vehicle.id)">{{ photos.length ? 'Cambiar fotos' : 'Subir fotos' }}</Link>
          </Button>
        </div>
      </PageCard>

      <PageCard title="Qué lleva hecho">
        <div class="space-y-3">
          <ul v-if="mods.length" class="divide-y divide-border">
            <li v-for="mod in mods" :key="mod.id" class="flex justify-between gap-4 py-2">
              <span>{{ mod.title }}</span><span class="tabular-nums text-muted-foreground">{{ mod.year }}</span>
            </li>
          </ul>
          <p class="text-sm text-muted-foreground">Salen los trabajos que apuntes como «Modificación», con sus detalles y sin lo que costaron.</p>
          <Button as-child size="sm" variant="outline">
            <Link :href="route('maintenance.create', { vehicle: vehicle.id, type: 'modificacion' })">Apuntar una modificación</Link>
          </Button>
        </div>
      </PageCard>

      <form v-if="!car?.hidden_at" class="space-y-4" @submit.prevent="save">
        <div class="space-y-2">
          <Label for="body">Su historia (opcional)</Label>
          <Textarea id="body" v-model="form.body" rows="6" maxlength="3000" placeholder="Cómo llegó a ti, qué le has hecho y qué le falta" />
          <p v-if="form.errors.body" class="text-sm text-destructive">{{ form.errors.body }}</p>
        </div>
        <p class="text-sm text-muted-foreground">
          Lo ve quien tenga cuenta en GarageOS, con tu nombre, la marca, el modelo, el año y la potencia. Nunca la matrícula escrita, los km ni tus gastos.
        </p>
        <p v-if="(form.errors as Record<string, string>).photos" role="alert" class="text-sm text-destructive">{{ (form.errors as Record<string, string>).photos }}</p>
        <div class="flex flex-wrap justify-end gap-3">
          <Button v-if="car" type="button" variant="ghost" @click="remove">Quitar del club</Button>
          <Button type="submit" :disabled="form.processing || !photos.length">{{ car ? 'Guardar' : 'Enseñarlo en el club' }}</Button>
        </div>
      </form>
    </div>
  </WebLayout>
</template>
