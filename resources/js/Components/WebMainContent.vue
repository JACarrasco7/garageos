<script setup lang="ts">
defineSlots<{
    default: [];
}>();
</script>

<template>
    <main class="glass-content rounded-2xl p-6 md:p-8 flex-1 overflow-y-auto">
        <slot />
    </main>
</template>
