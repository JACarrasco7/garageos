<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Car } from 'lucide-vue-next';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-background px-4">
        <div class="w-full max-w-md">
            <!-- Logo & Branding -->
            <div class="text-center mb-8">
                <Link href="/" class="inline-flex items-center gap-3 mb-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary text-primary-foreground">
                        <Car class="h-7 w-7" />
                    </div>
                    <div class="text-left">
                        <span class="font-display text-2xl font-bold text-foreground">GarageOS</span>
                        <p class="text-xs text-muted-foreground">El historial de tu coche</p>
                    </div>
                </Link>
            </div>

            <!-- Card -->
            <div class="rounded-2xl border border-border bg-card p-6 shadow-sm sm:p-8">
                <slot />
            </div>
        </div>
    </div>
</template>
