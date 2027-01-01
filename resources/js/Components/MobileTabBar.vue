<script setup lang="ts">
import { computed, inject, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Car, Home, Menu, Plus, Users } from 'lucide-vue-next'
import { isActivePath } from '@/lib/nav'

const page = usePage()
const mobileOpen = inject('mobileSidebarOpen', ref(false))
const primaryVehicleId = computed(() => (page.props.primaryVehicleId as number | null | undefined) ?? null)

const items = computed(() => [
  { key: 'home', label: 'Inicio', icon: Home, href: route('dashboard'), active: isActivePath(page.url, '/dashboard') },
  { key: 'vehicles', label: 'Coches', icon: Car, href: route('vehicles.index'), active: isActivePath(page.url, '/vehicles') },
  {
    key: 'add',
    label: 'Apuntar',
    icon: Plus,
    href: primaryVehicleId.value ? route('maintenance.create', primaryVehicleId.value) : route('vehicles.create'),
    active: isActivePath(page.url, '/maintenance/create'),
  },
  {
    key: 'community',
    label: 'Comunidad',
    icon: Users,
    href: route('community.index'),
    active: ['/community', '/club', '/guides', '/trips'].some((path) => isActivePath(page.url, path)),
  },
])
</script>

<template>
  <nav
    class="fixed inset-x-0 bottom-0 z-40 flex border-t border-border bg-card pb-[env(safe-area-inset-bottom)] md:hidden"
    aria-label="Navegación principal"
  >
    <Link
      v-for="item in items"
      :key="item.key"
      :href="item.href"
      :aria-current="item.active ? 'page' : undefined"
      class="flex min-h-16 flex-1 flex-col items-center justify-center gap-0.5 text-xs font-semibold"
      :class="item.active ? 'text-primary' : 'text-muted-foreground'"
    >
      <component :is="item.icon" class="h-5 w-5" />
      {{ item.label }}
    </Link>
    <button
      type="button"
      class="flex min-h-16 flex-1 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted-foreground"
      :aria-expanded="mobileOpen"
      @click="mobileOpen = true"
    >
      <Menu class="h-5 w-5" />
      Más
    </button>
  </nav>
</template>
