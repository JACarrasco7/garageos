<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import { Head } from '@inertiajs/vue3'
import PageCard from '@/Components/PageCard.vue'
import { CardContent, CardHeader, CardTitle, CardDescription } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { ArrowLeft, Upload } from 'lucide-vue-next'

const form = useForm({
  file: null as File | null,
})

const submit = () => {
  form.post(route('vehicles.import.store'))
}

const handleFile = (event: Event) => {
  const target = event.target as HTMLInputElement
  form.file = target.files?.[0] ?? null
}
</script>

<template>
  <Head title="Importar coches" />

  <WebLayout>
    <template #header>
      Importar coches
    </template>

    <div class="max-w-2xl mx-auto space-y-6">
      <PageCard>
        <template #title>
          <CardHeader>
            <CardTitle>Importar desde CSV</CardTitle>
            <CardDescription>Sube un archivo CSV con los datos de tus coches</CardDescription>
          </CardHeader>
        </template>
        <CardContent>
          <form @submit.prevent="submit" class="space-y-6">
            <div>
              <Label for="csv_file">Archivo CSV</Label>
              <Input
                id="csv_file"
                type="file"
                accept=".csv,.txt"
                @change="handleFile"
                class="mt-1"
                required
              />
              <p class="text-xs text-muted-foreground mt-1">
                Columnas: matrícula, marca, modelo, año, combustible y kilómetros. Las filas repetidas o incompletas se saltan.
              </p>
            </div>

            <div class="flex justify-end space-x-3 pt-4">
              <Button as-child variant="ghost">
                <Link :href="route('vehicles.index')">
                  <ArrowLeft class="w-4 h-4 mr-1" />
                  Cancelar
                </Link>
              </Button>
              <Button type="submit" :disabled="form.processing">
                <Upload class="w-4 h-4 mr-1" />
                {{ form.processing ? 'Importando...' : 'Importar' }}
              </Button>
            </div>
          </form>
        </CardContent>
      </PageCard>
    </div>
  </WebLayout>
</template>
