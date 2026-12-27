<script setup lang="ts">
import { computed } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps<{ quoteId: number }>()

const form = useForm({ amount: '', response_note: '' })
const quoteError = computed(() => (usePage().props.errors as Record<string, string>).quote)

const send = () =>
  form.put(route('quotes.respond', props.quoteId), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
  })
</script>

<template>
  <form class="mt-3 grid gap-3 rounded-lg border border-border p-3 sm:grid-cols-[10rem_1fr_auto] sm:items-end" @submit.prevent="send">
    <div class="space-y-1">
      <Label :for="`quote-amount-${quoteId}`">Importe (€)</Label>
      <Input :id="`quote-amount-${quoteId}`" v-model="form.amount" type="number" inputmode="decimal" min="0.01" step="0.01" required />
      <p v-if="form.errors.amount" class="text-sm text-destructive">{{ form.errors.amount }}</p>
    </div>
    <div class="space-y-1">
      <Label :for="`quote-note-${quoteId}`">Nota (opcional)</Label>
      <Textarea :id="`quote-note-${quoteId}`" v-model="form.response_note" rows="2" maxlength="1000" />
      <p v-if="form.errors.response_note" class="text-sm text-destructive">{{ form.errors.response_note }}</p>
    </div>
    <Button type="submit" :disabled="form.processing">Enviar presupuesto</Button>
    <p v-if="quoteError" class="text-sm text-destructive sm:col-span-3">{{ quoteError }}</p>
  </form>
</template>
