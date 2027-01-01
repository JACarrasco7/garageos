<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps<{ quoteId: number }>()

const form = useForm({ amount: '', response_note: '', valid_until: '' })
const decline = useForm({ decline_reason: '' })
const showingDecline = ref(false)
const quoteError = computed(() => (usePage().props.errors as Record<string, string>).quote)

const send = () =>
  form.put(route('quotes.respond', props.quoteId), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
  })

const sendDecline = () =>
  decline.put(route('quotes.decline', props.quoteId), {
    preserveScroll: true,
    onSuccess: () => {
      decline.reset()
      showingDecline.value = false
    },
  })
</script>

<template>
  <div class="mt-3 space-y-2">
    <form class="grid gap-3 rounded-lg border border-border p-3 sm:grid-cols-2" @submit.prevent="send">
      <div class="space-y-1">
        <Label :for="`quote-amount-${quoteId}`">Importe (€)</Label>
        <Input
          :id="`quote-amount-${quoteId}`"
          v-model="form.amount"
          type="number"
          inputmode="decimal"
          min="0.01"
          step="0.01"
          required
          class="h-11"
        />
        <p v-if="form.errors.amount" class="text-sm text-destructive">{{ form.errors.amount }}</p>
      </div>
      <div class="space-y-1">
        <Label :for="`quote-valid-${quoteId}`">Válido hasta (opcional)</Label>
        <Input :id="`quote-valid-${quoteId}`" v-model="form.valid_until" type="date" class="h-11" />
        <p class="text-xs text-muted-foreground">Si lo dejas vacío, no caduca.</p>
        <p v-if="form.errors.valid_until" class="text-sm text-destructive">{{ form.errors.valid_until }}</p>
      </div>
      <div class="space-y-1 sm:col-span-2">
        <Label :for="`quote-note-${quoteId}`">Nota (opcional)</Label>
        <Textarea :id="`quote-note-${quoteId}`" v-model="form.response_note" rows="2" maxlength="1000" />
        <p v-if="form.errors.response_note" class="text-sm text-destructive">{{ form.errors.response_note }}</p>
      </div>
      <div class="flex flex-wrap gap-2 sm:col-span-2">
        <Button type="submit" class="min-h-11" :disabled="form.processing">Enviar presupuesto</Button>
        <Button
          type="button"
          variant="outline"
          class="min-h-11"
          :aria-expanded="showingDecline"
          @click="showingDecline = !showingDecline"
        >{{ showingDecline ? 'Cerrar' : 'No puedo hacerlo' }}</Button>
      </div>
    </form>

    <form
      v-if="showingDecline"
      class="grid gap-3 rounded-lg border border-border p-3"
      @submit.prevent="sendDecline"
    >
      <div class="space-y-1">
        <Label :for="`quote-decline-${quoteId}`">Motivo (opcional)</Label>
        <Textarea
          :id="`quote-decline-${quoteId}`"
          v-model="decline.decline_reason"
          rows="2"
          maxlength="1000"
          placeholder="Por ejemplo: no trabajamos ese modelo"
        />
        <p v-if="decline.errors.decline_reason" class="text-sm text-destructive">{{ decline.errors.decline_reason }}</p>
      </div>
      <div>
        <Button type="submit" variant="outline" class="min-h-11" :disabled="decline.processing">
          Decir que no puedo hacerlo
        </Button>
      </div>
    </form>

    <p v-if="quoteError" class="text-sm text-destructive" role="alert">{{ quoteError }}</p>
  </div>
</template>
