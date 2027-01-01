<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Car } from 'lucide-vue-next'
import FlashMessages from '@/Components/FlashMessages.vue'
import { menuConfig, type MenuConfig } from '@/lib/menu'

const page = usePage()
const loggedIn = computed(() => Boolean(page.props.auth.user))
const menu = computed<MenuConfig>(() => ({
  ...menuConfig,
  ...((page.props.menu as Partial<MenuConfig> | undefined) ?? {}),
}))

const linkClass =
  'inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] px-3 text-[15px] font-semibold text-night-link hover:bg-night-track hover:text-night-fg'
const strongClass =
  'inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] bg-night-fg px-4 text-[15px] font-bold text-night hover:bg-night-link'
</script>

<template>
  <div class="min-h-screen bg-background text-foreground">
    <header class="rounded-b-[22px] bg-night text-night-fg">
      <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 md:px-8">
        <Link href="/" class="flex min-h-11 shrink-0 items-center gap-2 whitespace-nowrap text-xl font-extrabold text-night-fg">
          <Car class="h-6 w-6 text-night-link" /> GarageOS
        </Link>
        <nav class="flex min-w-0 flex-wrap items-center gap-1" aria-label="Principal">
          <Link v-if="menu.marketEnabled" :href="route('marketplace.index')" :class="linkClass">Mercado</Link>
          <Link :href="route('workshops.public')" :class="linkClass">Talleres</Link>
          <Link :href="route('community.index')" :class="linkClass">Foro</Link>
          <Link :href="route('guides.index')" :class="linkClass">Guías</Link>
          <Link v-if="loggedIn" :href="route('dashboard')" :class="strongClass">Mi garaje</Link>
          <template v-else>
            <Link :href="route('login')" :class="linkClass">Entrar</Link>
            <Link :href="route('register')" :class="strongClass">Crear cuenta</Link>
          </template>
        </nav>
      </div>
      <div v-if="$slots.title || $slots.subtitle" class="mx-auto max-w-6xl px-4 pb-5 pt-2 md:px-8">
        <h1 v-if="$slots.title" class="min-w-0 break-words text-[30px] font-extrabold leading-tight text-night-fg">
          <slot name="title" />
        </h1>
        <p v-if="$slots.subtitle" class="mt-1 text-base font-medium text-night-muted">
          <slot name="subtitle" />
        </p>
      </div>
    </header>

    <main>
      <slot />
    </main>

    <footer class="mt-16 border-t border-border">
      <div class="mx-auto flex max-w-6xl flex-wrap gap-x-6 gap-y-2 px-4 py-6 text-sm text-muted-foreground md:px-8">
        <span>GarageOS</span>
        <Link :href="route('guides.index')" class="inline-flex min-h-11 items-center underline">Guías</Link>
        <Link :href="route('community.index')" class="inline-flex min-h-11 items-center underline">Foro</Link>
        <Link :href="route('workshops.public')" class="inline-flex min-h-11 items-center underline">Talleres</Link>
        <Link :href="route('privacy')" class="inline-flex min-h-11 items-center underline">Privacidad</Link>
        <Link :href="route('terms')" class="inline-flex min-h-11 items-center underline">Condiciones</Link>
      </div>
    </footer>
    <FlashMessages />
  </div>
</template>
