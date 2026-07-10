<script setup lang="ts">
defineProps<{ className?: string }>()
</script>

<template>
    <div :class="className" class="flex items-center gap-2">
        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0A3A2F] text-white border border-[#0A3A2F]/20 backdrop-blur-md shadow-[0_8px_32px_0_rgba(10,58,47,0.15)]">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
        </div>
        <span class="text-xl font-bold text-foreground">GarageOS</span>
    </div>
</template>
