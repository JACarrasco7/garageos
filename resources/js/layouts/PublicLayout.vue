<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Car } from 'lucide-vue-next'
import FlashMessages from '@/Components/FlashMessages.vue'
import InstallAppPrompt from '@/Components/InstallAppPrompt.vue'
import { Button } from '@/Components/ui/button'

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
</script>

<template>
  <div class="min-h-screen bg-background text-foreground">
    <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5">
      <Link href="/" class="flex items-center gap-2 text-lg font-bold"><Car class="h-6 w-6 text-primary" /> GarageOS</Link>
      <nav class="flex items-center gap-2">
        <Button as-child variant="ghost" class="hidden sm:inline-flex"><Link :href="route('workshops.public')">Talleres</Link></Button>
        <Button as-child variant="ghost"><Link :href="route('community.index')">Foro</Link></Button>
        <Button as-child variant="ghost"><Link :href="route('guides.index')">Guías</Link></Button>
        <Button v-if="loggedIn" as-child><Link :href="route('dashboard')">Mi garaje</Link></Button>
        <template v-else>
          <Button as-child variant="ghost"><Link :href="route('login')">Entrar</Link></Button>
          <Button as-child class="hidden sm:inline-flex"><Link :href="route('register')">Crear cuenta</Link></Button>
        </template>
      </nav>
    </header>

    <main><slot /></main>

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
    <InstallAppPrompt />
    <FlashMessages />
  </div>
</template>
