<script setup lang="ts">
import { watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import 'vue-sonner/style.css'
import { Toaster } from '@/Components/ui/sonner'

const page = usePage<{ flash?: { success: string | null; error: string | null } }>()

// El objeto flash es nuevo en cada visita, así que dos avisos iguales seguidos también se ven.
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success)
    if (flash?.error) toast.error(flash.error)
  },
  { immediate: true },
)
</script>

<template>
  <Toaster position="top-center" close-button />
</template>
