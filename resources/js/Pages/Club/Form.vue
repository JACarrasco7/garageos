<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { Image as ImageIcon } from 'lucide-vue-next'
import BigButton from '@/Components/BigButton.vue'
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
const photosError = computed(() => (form.errors as Record<string, string>).photos)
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
      <p v-if="car?.hidden_at" class="rounded-lg border border-destructive bg-destructive/10 p-4 text-sm text-destructive">
        Un moderador lo ha ocultado. Si crees que es un error, escríbenos.
      </p>

      <PageCard title="Fotos">
        <div class="space-y-4">
          <ul v-if="photos.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <li v-for="(photo, index) in photos" :key="photo" class="overflow-hidden rounded-lg border border-border bg-muted">
              <img
                :src="photo"
                :alt="`Foto ${index + 1} de ${vehicle.brand} ${vehicle.model}`"
                loading="lazy"
                class="aspect-[4/3] w-full object-cover"
              />
            </li>
          </ul>
          <p v-else class="flex items-center gap-2 border-t border-rule-soft pt-3 text-[15px] text-muted-foreground">
            <ImageIcon class="h-5 w-5 shrink-0" aria-hidden="true" /> Hace falta al menos una foto del coche.
          </p>
          <p v-if="photosError" role="alert" class="text-sm text-destructive">{{ photosError }}</p>
          <p class="text-[15px] text-muted-foreground">Salen las que no son privadas. Si no quieres que se vea la matrícula, tápala antes de subirlas.</p>
          <Button as-child class="min-h-11" variant="outline">
            <Link :href="route('vehicles.photos.index', vehicle.id)">{{ photos.length ? 'Cambiar fotos' : 'Subir fotos' }}</Link>
          </Button>
        </div>
      </PageCard>

      <PageCard title="Qué lleva hecho">
        <div class="space-y-4">
          <ul v-if="mods.length">
            <li v-for="mod in mods" :key="mod.id" class="flex justify-between gap-4 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0">
              <span class="min-w-0 break-words text-[17px] font-bold">{{ mod.title }}</span>
              <span class="shrink-0 text-[15px] tabular-nums text-muted-foreground">{{ mod.year }}</span>
            </li>
          </ul>
          <p class="text-[15px] text-muted-foreground">Salen los trabajos que apuntes como «Modificación», con sus detalles y sin lo que costaron.</p>
          <Button as-child class="min-h-11" variant="outline">
            <Link :href="route('maintenance.create', { vehicle: vehicle.id, type: 'modificacion' })">Apuntar una modificación</Link>
          </Button>
        </div>
      </PageCard>

      <form v-if="!car?.hidden_at" class="space-y-6" @submit.prevent="save">
        <PageCard title="Su historia">
          <div class="space-y-2">
            <Label for="body">Su historia (opcional)</Label>
            <Textarea
              id="body"
              v-model="form.body"
              rows="6"
              maxlength="3000"
              placeholder="Cómo llegó a ti, qué le has hecho y qué le falta"
              :aria-invalid="form.errors.body ? true : undefined"
            />
            <p v-if="form.errors.body" class="text-sm text-destructive">{{ form.errors.body }}</p>
            <p class="text-sm text-muted-foreground">
              Lo ve quien tenga cuenta en GarageOS, con tu nombre, la marca, el modelo, el año y la potencia. Nunca la matrícula escrita, los km ni tus gastos.
            </p>
          </div>
        </PageCard>
        <div class="sticky bottom-[4.5rem] z-30 flex items-center gap-3 border-t border-border bg-card px-4 py-3 pr-20 shadow-lg md:static md:justify-end md:border-0 md:bg-transparent md:p-0 md:pr-0 md:shadow-none">
          <BigButton type="submit" :disabled="form.processing || !photos.length">{{ car ? 'Guardar' : 'Enseñarlo en el club' }}</BigButton>
        </div>
        <div v-if="car" class="text-center">
          <button type="button" class="inline-flex min-h-11 items-center text-[15px] text-destructive underline" @click="remove">Quitar del club</button>
        </div>
      </form>
    </div>
  </WebLayout>
</template>
