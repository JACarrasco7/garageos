<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Car } from 'lucide-vue-next';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-background px-4 py-8">
        <div class="w-full max-w-md">
            <header class="rounded-b-[22px] bg-night px-4 pb-5 pt-4 text-night-fg">
                <Link href="/" class="flex min-h-11 items-center gap-2 text-xl font-extrabold text-night-fg">
                    <span class="flex h-10 w-10 items-center justify-center rounded-[10px] bg-night-track text-night-link">
                        <Car class="h-5 w-5" />
                    </span>
                    GarageOS
                </Link>
                <p class="mt-1 text-base font-medium text-night-muted">El historial de tu coche</p>
            </header>

            <div class="mt-4 rounded-[10px] border border-border bg-card p-5 shadow-sm sm:p-6">
                <slot />
            </div>

            <p class="mt-4 text-center">
                <Link :href="route('home')" class="inline-flex min-h-11 items-center text-sm font-bold text-link underline">Volver al inicio</Link>
            </p>
        </div>
    </div>
</template>
