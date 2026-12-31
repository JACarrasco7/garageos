<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Car } from 'lucide-vue-next'
import FlashMessages from '@/Components/FlashMessages.vue'
import { Button } from '@/Components/ui/button'
import { menuConfig, type MenuConfig } from '@/lib/menu'

const page = usePage()
const loggedIn = computed(() => Boolean(page.props.auth.user))
const menu = computed<MenuConfig>(() => ({
  ...menuConfig,
  ...((page.props.menu as Partial<MenuConfig> | undefined) ?? {}),
}))
</script>

<template>
  <div class="min-h-screen bg-background text-foreground">
    <header class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-5">
      <Link href="/" class="flex shrink-0 items-center gap-2 text-lg font-bold whitespace-nowrap"><Car class="h-6 w-6 text-primary" /> GarageOS</Link>
      <nav class="flex min-w-0 flex-wrap items-center gap-2">
        <Button v-if="menu.marketEnabled" as-child variant="ghost" class="min-h-11 whitespace-nowrap"><Link :href="route('marketplace.index')">Mercado</Link></Button>
        <Button as-child variant="ghost" class="min-h-11 whitespace-nowrap"><Link :href="route('workshops.public')">Talleres</Link></Button>
        <Button as-child variant="ghost" class="min-h-11 whitespace-nowrap"><Link :href="route('community.index')">Foro</Link></Button>
        <Button as-child variant="ghost" class="min-h-11 whitespace-nowrap"><Link :href="route('guides.index')">Guías</Link></Button>
        <Button v-if="loggedIn" as-child class="min-h-11 whitespace-nowrap"><Link :href="route('dashboard')">Mi garaje</Link></Button>
        <template v-else>
          <Button as-child variant="ghost" class="min-h-11 whitespace-nowrap"><Link :href="route('login')">Entrar</Link></Button>
          <Button as-child class="min-h-11 whitespace-nowrap"><Link :href="route('register')">Crear cuenta</Link></Button>
        </template>
      </nav>
    </header>

    <main>
      <div v-if="$slots.title" class="mx-auto max-w-6xl px-4 pt-6">
        <h1 class="text-2xl font-semibold text-foreground"><slot name="title" /></h1>
      </div>
      <slot />
    </main>

    <footer class="mt-16 border-t border-border">
      <div class="mx-auto flex max-w-6xl flex-wrap gap-x-6 gap-y-2 px-4 py-6 text-sm text-muted-foreground">
        <span>GarageOS</span>
        <Link :href="route('guides.index')" class="underline">Guías</Link>
        <Link :href="route('community.index')" class="underline">Foro</Link>
        <Link :href="route('workshops.public')" class="underline">Talleres</Link>
        <Link :href="route('privacy')" class="underline">Privacidad</Link>
        <Link :href="route('terms')" class="underline">Condiciones</Link>
      </div>
    </footer>
    <FlashMessages />
  </div>
</template>
