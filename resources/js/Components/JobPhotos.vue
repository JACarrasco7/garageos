<script setup lang="ts">
defineProps<{ urls: string[]; title: string }>()
</script>

<template>
  <div v-if="urls.length" class="mt-2 flex flex-wrap gap-2">
    <a v-for="(url, index) in urls" :key="url" :href="url" target="_blank" rel="noopener">
      <img :src="url" :alt="`${title}, foto ${index + 1}`" loading="lazy" class="h-20 w-20 rounded-md object-cover" />
    </a>
  </div>
</template>
