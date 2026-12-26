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
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#0A3A2F] text-white border border-[#0A3A2F]/20 backdrop-blur-md shadow-[0_8px_32px_0_rgba(10,58,47,0.15)]">
                        <Car class="h-7 w-7" />
                    </div>
                    <div class="text-left">
                        <span class="text-2xl font-bold tracking-tight text-foreground">GarageOS</span>
                        <p class="text-xs text-muted-foreground">El historial de tu coche</p>
                    </div>
                </Link>
            </div>

            <!-- Card -->
            <div class="bg-card/80 rounded-2xl shadow-xl border border-border/50 p-8 backdrop-blur-md">
                <slot />
            </div>
        </div>
    </div>
</template>
