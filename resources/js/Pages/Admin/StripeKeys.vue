<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

defineProps<{ configured: { key: boolean; secret: boolean; webhook_secret: boolean } }>()

const fields = [
  { name: 'stripe_key', state: 'key', label: 'Clave publicable' },
  { name: 'stripe_secret', state: 'secret', label: 'Clave secreta' },
  { name: 'stripe_webhook_secret', state: 'webhook_secret', label: 'Secreto del webhook' },
] as const

const form = useForm({ stripe_key: '', stripe_secret: '', stripe_webhook_secret: '' })
const save = () => form.put(route('admin.stripe-keys.update'), { onSuccess: () => form.reset() })
</script>

<template>
  <Head title="Claves de Stripe" />

  <WebLayout>
    <template #header>Claves de Stripe</template>

    <div class="mx-auto max-w-xl">
      <PageCard>
        <form class="space-y-5 pt-5" @submit.prevent="save">
          <p class="text-sm text-muted-foreground">Por seguridad no se muestran. Deja en blanco las que no quieras cambiar.</p>
          <div v-for="field in fields" :key="field.name" class="space-y-2">
            <Label :for="field.name">{{ field.label }} ({{ configured[field.state] ? 'puesta' : 'sin poner' }})</Label>
            <Input :id="field.name" v-model="form[field.name]" type="password" autocomplete="off" />
            <p v-if="form.errors[field.name]" class="text-sm text-destructive">{{ form.errors[field.name] }}</p>
          </div>
          <Button type="submit" :disabled="form.processing">Guardar</Button>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
