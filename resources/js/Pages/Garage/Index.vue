<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import EmptyState from '@/Components/EmptyState.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

defineProps<{ garages: { id: number; name: string; vehicles_count: number }[] }>()

const form = useForm({ name: '' })
const create = () => form.post(route('garages.store'), { preserveScroll: true, onSuccess: () => form.reset() })
</script>

<template>
  <Head title="Garajes" />

  <WebLayout>
    <template #header>Garajes</template>

    <div class="mx-auto max-w-2xl space-y-6">
      <PageCard title="Tus garajes">
        <EmptyState
          v-if="!garages.length"
          compact
          title="Todavía no tienes garajes"
          description="Se crea uno solo al dar de alta tu primer coche. Te sirven para separar, por ejemplo, los de casa y los del trabajo."
        />
        <ul v-else class="divide-y divide-border">
          <li v-for="garage in garages" :key="garage.id">
            <Link :href="route('garages.show', garage.id)" class="flex items-center justify-between py-3">
              <span class="font-medium text-foreground">{{ garage.name }}</span>
              <span class="text-sm text-muted-foreground">
                {{ garage.vehicles_count }} {{ garage.vehicles_count === 1 ? 'coche' : 'coches' }}
              </span>
            </Link>
          </li>
        </ul>
      </PageCard>

      <PageCard title="Nuevo garaje">
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="create">
          <div class="min-w-48 flex-1 space-y-1">
            <Label for="name">Nombre</Label>
            <Input id="name" v-model="form.name" maxlength="80" required />
          </div>
          <Button type="submit" :disabled="form.processing">Crear</Button>
        </form>
        <p v-if="form.errors.name" class="mt-2 text-sm text-destructive">{{ form.errors.name }}</p>
      </PageCard>
    </div>
  </WebLayout>
</template>
