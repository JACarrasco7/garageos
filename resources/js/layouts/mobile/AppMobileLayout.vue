<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Home, Car, Bell, User } from 'lucide-vue-next';
import FlashMessages from '@/Components/FlashMessages.vue';
import { cn } from '@/lib/utils';

const page = usePage();

// Mantenimiento, documentos y gastos son de un coche concreto: se entra desde su ficha.
const navItems = [
  { title: 'Inicio', route: 'mobile.dashboard', icon: Home, path: '/m/dashboard' },
  { title: 'Mis coches', route: 'mobile.vehicles.index', icon: Car, path: '/m/vehicles' },
  { title: 'Avisos', route: 'mobile.alerts.index', icon: Bell, path: '/m/alerts' },
  { title: 'Perfil', route: 'mobile.profile', icon: User, path: '/m/profile' },
];

const activePath = computed(() => navItems.find((item) => page.url.startsWith(item.path))?.path);
</script>

<template>
  <div class="flex h-dvh w-full flex-col bg-background">
    <!-- Status bar (iOS) -->
    <div class="h-safe-area-inset-top bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60" />

    <!-- Main content -->
    <main class="flex-1 overflow-y-auto pb-24">
      <slot />
    </main>

    <!-- Tab bar (bottom) -->
    <nav class="fixed bottom-0 left-0 right-0 z-50 grid grid-cols-4 border-t bg-card/95 backdrop-blur supports-[backdrop-filter]:bg-card/60 safe-area-inset-bottom">
      <template v-for="item in navItems" :key="item.route">
        <Link
          :href="route(item.route)"
          :class="cn(
            'flex flex-col items-center justify-center gap-1 py-2 px-1 transition-colors',
            'text-xs font-medium',
            activePath === item.path
              ? 'text-primary'
              : 'text-muted-foreground hover:text-foreground'
          )"
        >
          <component
            :is="item.icon"
            :class="cn(
              'h-5 w-5',
              activePath === item.path ? 'text-primary' : 'text-muted-foreground'
            )"
          />
          <span class="truncate">{{ item.title }}</span>
        </Link>
      </template>
    </nav>
  </div>

  <FlashMessages />
</template>

<style scoped>
nav {
  height: calc(56px + env(safe-area-inset-bottom));
}
</style>
