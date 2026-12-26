<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatDate } from '@/lib/format'

defineProps<{
  imports: {
    id: number
    brand: string
    model: string
    year: number | null
    step: string
    done: number
    finished: boolean
    deadline: string | null
  }[]
  stepCount: number
}>()

const form = useForm({ brand: '', model: '', link: '' })
const create = () => form.post(route('imports.store'))
</script>

<template>
  <Head title="Importar un coche" />

  <WebLayout>
    <template #header>Importar un coche</template>

    <div class="mx-auto max-w-3xl space-y-6">
      <PageCard v-if="imports.length" title="Tus importaciones">
        <ul class="divide-y divide-border">
          <li v-for="item in imports" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-4">
            <div>
              <Link :href="route('imports.show', item.id)" class="font-medium underline">
                {{ item.brand }} {{ item.model }}<template v-if="item.year"> · {{ item.year }}</template>
              </Link>
              <p class="text-sm text-muted-foreground">
                <template v-if="item.finished">Terminada, el coche está en tu garaje</template>
                <template v-else>Vas por: {{ item.step }}</template>
                <template v-if="item.deadline"> · Matricúlalo antes del {{ formatDate(item.deadline) }}</template>
              </p>
            </div>
            <span v-if="!item.finished" class="text-sm tabular-nums text-muted-foreground">{{ item.done }} de {{ stepCount }} pasos</span>
          </li>
        </ul>
      </PageCard>

      <PageCard title="Empezar una importación">
        <form class="space-y-4" @submit.prevent="create">
          <p class="text-sm text-muted-foreground">
            Lleva la lista de pasos, los papeles y las fechas. Al terminar, el coche pasa a tu garaje con todo guardado.
          </p>
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1">
              <Label for="brand">Marca</Label>
              <Input id="brand" v-model="form.brand" required maxlength="50" />
              <p v-if="form.errors.brand" class="text-sm text-destructive">{{ form.errors.brand }}</p>
            </div>
            <div class="space-y-1">
              <Label for="model">Modelo</Label>
              <Input id="model" v-model="form.model" required maxlength="80" />
              <p v-if="form.errors.model" class="text-sm text-destructive">{{ form.errors.model }}</p>
            </div>
          </div>
          <div class="space-y-1">
            <Label for="link">Enlace del anuncio (opcional)</Label>
            <Input id="link" v-model="form.link" type="url" maxlength="255" placeholder="https://" />
            <p v-if="form.errors.link" class="text-sm text-destructive">{{ form.errors.link }}</p>
          </div>
          <Button type="submit" :disabled="form.processing">Empezar</Button>
        </form>
      </PageCard>

      <PageCard title="¿Cuánto te va a costar?">
        <p class="text-sm">
          Calcula el impuesto de matriculación y suma los gastos antes de comprar.
          <Link :href="route('imports.calculator.index')" class="text-primary underline">Abrir la calculadora</Link>
        </p>
      </PageCard>
    </div>
  </WebLayout>
</template>
