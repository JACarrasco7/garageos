<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps<{ guide?: { id: number; title: string; summary: string; body: string; published: boolean } }>()

const form = useForm({
  title: props.guide?.title ?? '',
  summary: props.guide?.summary ?? '',
  body: props.guide?.body ?? '',
  published: props.guide?.published ?? false,
})
const save = () => (props.guide ? form.put(route('guides.update', props.guide.id)) : form.post(route('guides.store')))
</script>

<template>
  <Head :title="guide ? 'Editar guía' : 'Nueva guía'" />

  <WebLayout>
    <template #header>{{ guide ? 'Editar guía' : 'Nueva guía' }}</template>

    <div class="mx-auto max-w-3xl">
      <PageCard>
        <form class="space-y-5 pt-5" @submit.prevent="save">
          <div class="space-y-2">
            <Label for="title">Título</Label>
            <Input id="title" v-model="form.title" maxlength="150" required />
            <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
          </div>
          <div class="space-y-2">
            <Label for="summary">Resumen</Label>
            <Textarea id="summary" v-model="form.summary" rows="2" maxlength="300" required />
            <p class="text-xs text-muted-foreground">Es lo que enseña Google debajo del título.</p>
            <p v-if="form.errors.summary" class="text-sm text-destructive">{{ form.errors.summary }}</p>
          </div>
          <div class="space-y-2">
            <Label for="body">Texto (Markdown)</Label>
            <Textarea id="body" v-model="form.body" rows="22" class="font-mono" required />
            <p class="text-xs text-muted-foreground">## Apartado, **negrita**, - lista, [texto](https://enlace)</p>
            <p v-if="form.errors.body" class="text-sm text-destructive">{{ form.errors.body }}</p>
          </div>
          <label class="flex items-center gap-2 text-sm"><input v-model="form.published" type="checkbox" /> Publicada para todo el mundo</label>
          <div class="flex justify-end gap-3">
            <Button as-child variant="ghost"><Link :href="route('guides.index')">Cancelar</Link></Button>
            <Button type="submit" :disabled="form.processing">Guardar</Button>
          </div>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
