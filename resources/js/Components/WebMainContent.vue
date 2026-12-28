<script setup lang="ts">
defineSlots<{
    default: [];
}>();
</script>

<template>
    <main class="relative flex-1 overflow-y-auto p-4 md:p-8">
        <slot />
    </main>
</template>
