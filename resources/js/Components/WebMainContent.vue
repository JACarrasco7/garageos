<script setup lang="ts">
defineSlots<{
    default: [];
}>();
</script>

<template>
    <main
        class="flex-1 overflow-y-auto p-6 md:p-8 transition-all duration-500",
        'dark:bg-[#0f172a]/40 backdrop-blur-xl',
        'dark:border dark:border-white/[0.08]',
        'dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]',
        'bg-white/65 backdrop-blur-xl',
        'border border-white/80',
        'shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]',
    ]"
    >
        <slot />
    </main>
</template>
