<script setup lang="ts">
defineSlots<{
    default: [];
}>();
</script>

<template>
    <main class="flex-1 overflow-y-auto p-6 md:p-8 transition-all duration-500 glass-panel-base">
        <slot />
    </main>
</template>
