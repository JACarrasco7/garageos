<script setup lang="ts">
import { nextTick, ref, watch, type ComponentPublicInstance } from 'vue'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { Input } from '@/Components/ui/input'
import { acceptConfirm, cancelConfirm, confirmState, onConfirmOpenChange } from '@/Composables/useConfirm'

const input = ref<ComponentPublicInstance | null>(null)

watch(
  () => confirmState.open,
  async (isOpen) => {
    if (!isOpen || confirmState.mode !== 'prompt') return
    await nextTick()
    const field = input.value?.$el as HTMLInputElement | undefined
    field?.focus()
    field?.select()
  },
)
</script>

<template>
  <Dialog :open="confirmState.open" @update:open="onConfirmOpenChange">
    <DialogContent>
      <DialogHeader>
        <DialogTitle>{{ confirmState.title }}</DialogTitle>
        <DialogDescription>{{ confirmState.message }}</DialogDescription>
      </DialogHeader>

      <a
        v-if="confirmState.linkHref"
        :href="confirmState.linkHref"
        target="_blank"
        rel="noopener noreferrer"
        class="text-sm font-medium text-primary underline underline-offset-2"
      >
        {{ confirmState.linkLabel }}
      </a>

      <Input
        v-if="confirmState.mode === 'prompt'"
        ref="input"
        :model-value="confirmState.promptText"
        readonly
        class="font-mono text-xs"
      />

      <DialogFooter>
        <template v-if="confirmState.mode === 'confirm'">
          <Button type="button" variant="outline" @click="cancelConfirm">Volver</Button>
          <Button
            type="button"
            :variant="confirmState.destructive ? 'destructive' : 'default'"
            @click="acceptConfirm"
          >
            {{ confirmState.confirmLabel }}
          </Button>
        </template>
        <Button v-else type="button" variant="outline" @click="cancelConfirm">Volver</Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
