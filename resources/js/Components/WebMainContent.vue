<script setup lang="ts">
defineSlots<{
    default: [];
}>();
</script>

<template>
    <main class="relative flex-1 overflow-y-auto p-4 pb-24 md:p-8 md:pb-24">

        <slot />
    </main>
</template>
