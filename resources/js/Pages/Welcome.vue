<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Car, Shield, Wrench, FileText, Users, BarChart3 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();
</script>

<template>
    <Head title="GarageOS - Gestión inteligente de tu vehículo" />
    <div class="min-h-screen bg-gradient-to-b from-white to-slate-50 dark:from-slate-950 dark:to-slate-950/95">
        <div class="container mx-auto px-4 py-12 max-w-7xl">
            <!-- Header -->
            <header class="flex items-center justify-between mb-16">
                <Link :href="route('dashboard')" class="flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 transition-all duration-300 backdrop-blur-md dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20">
                        <Car class="h-7 w-7" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-[#0F172A] dark:text-white">GarageOS</h1>
                        <p class="text-sm text-[#64748B] dark:text-muted-foreground">Gestión inteligente</p>
                    </div>
                </Link>
                <nav v-if="canLogin" class="flex items-center gap-2">
                    <template v-if="$page.props.auth.user">
                        <Button as-child variant="ghost" class="hover:bg-muted text-foreground dark:hover:bg-white/5 dark:text-foreground">
                            <Link :href="route('dashboard')">Dashboard</Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button as-child variant="ghost" class="hover:bg-muted text-foreground dark:hover:bg-white/5 dark:text-foreground">
                            <Link :href="route('login')">Iniciar sesión</Link>
                        </Button>
                        <Button as-child v-if="canRegister" class="bg-[#0A3A2F] text-white hover:bg-[#0A3A2F]/90 shadow-[0_8px_32px_0_rgba(10,58,47,0.15)] hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.2)] border border-[#0A3A2F]/20 backdrop-blur-md transition-all duration-300 dark:bg-[#0A3A2F] dark:text-white dark:hover:bg-[#0A3A2F]/90 dark:shadow-[0_8px_32px_0_rgba(10,58,47,0.3)] dark:hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.4)] dark:border dark:border-[#0A3A2F]/20 dark:backdrop-blur-md dark:transition-all dark:duration-300">
                            <Link :href="route('register')">Registrarse</Link>
                        </Button>
                    </template>
                </nav>
            </header>

            <!-- Hero -->
            <div class="text-center mb-20 relative">
                <h2 class="text-5xl md:text-7xl font-bold text-[#0F172A] dark:text-white mb-6 tracking-tight">
                    Gestión inteligente de tu
                    <span class="block text-[#0A3A2F] dark:text-[#22C55E]">vehículo</span>
                </h2>
                <p class="text-lg max-w-2xl mx-auto mb-10 text-[#64748B] dark:text-muted-foreground">
                    Controla mantenimientos, documentos, y todo lo relacionado con tu coche desde un solo lugar.
                </p>
                <div class="flex items-center justify-center gap-4">
                    <Button as-child size="lg" class="bg-[#0A3A2F] text-white hover:bg-[#0A3A2F]/90 shadow-[0_8px_32px_0_rgba(10,58,47,0.15)] hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.2)] border border-[#0A3A2F]/20 backdrop-blur-md transition-all duration-300 dark:bg-[#0A3A2F] dark:text-white dark:hover:bg-[#0A3A2F]/90 dark:shadow-[0_8px_32px_0_rgba(10,58,47,0.3)] dark:hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.4)] dark:border dark:border-[#0A3A2F]/20 dark:backdrop-blur-md dark:transition-all dark:duration-300">
                        <Link v-if="canRegister" :href="route('register')">Comenzar gratis</Link>
                    </Button>
                        <Button as-child variant="outline" size="lg" class="border-white/40 bg-white/60 hover:bg-white/70 text-foreground dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10 dark:text-foreground">
                        <Link v-if="$page.props.auth.user" :href="route('vehicles.index')">Ver mis vehículos</Link>
                    </Button>
                </div>
            </div>

            <!-- Features - Heritage Glass Cards -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="rounded-2xl p-6 bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] transition-all duration-300 hover:bg-white/70 dark:hover:bg-[#0f172a]/50">
                    <div class="h-12 w-12 rounded-xl flex items-center justify-center mb-4 bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 backdrop-blur-md dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border-[#22C55E]/20">
                        <Car class="h-6 w-6" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0F172A] dark:text-white mb-2">Gestión de vehículos</h3>
                    <p class="text-sm text-[#64748B] dark:text-muted-foreground leading-relaxed">Registra y gestiona todos tus vehículos con información detallada.</p>
                </div>

                <div class="rounded-2xl p-6 bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] transition-all duration-300 hover:bg-white/70 dark:hover:bg-[#0f172a]/50">
                    <div class="h-12 w-12 rounded-xl flex items-center justify-center mb-4 bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 backdrop-blur-md dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border-[#22C55E]/20">
                        <Wrench class="h-6 w-6" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0F172A] dark:text-white mb-2">Mantenimiento</h3>
                    <p class="text-sm text-[#64748B] dark:text-muted-foreground leading-relaxed">Programa y registra todos los mantenimientos de tu vehículo.</p>
                </div>

                <div class="rounded-2xl p-6 bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] transition-all duration-300 hover:bg-white/70 dark:hover:bg-[#0f172a]/50">
                    <div class="h-12 w-12 rounded-xl flex items-center justify-center mb-4 bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 backdrop-blur-md dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border-[#22C55E]/20">
                        <FileText class="h-6 w-6" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0F172A] dark:text-white mb-2">Documentos</h3>
                    <p class="text-sm text-[#64748B] dark:text-muted-foreground leading-relaxed">Almacena y organiza todos los documentos de tu vehículo.</p>
                </div>

                <div class="rounded-2xl p-6 bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] transition-all duration-300 hover:bg-white/70 dark:hover:bg-[#0f172a]/50">
                    <div class="h-12 w-12 rounded-xl flex items-center justify-center mb-4 bg-[#FF8000]/10 text-[#FF8000] border border-[#FF8000]/20 backdrop-blur-md dark:bg-[#FF8000]/15 dark:text-[#FF9233] dark:border-[#FF9233]/20">
                        <Shield class="h-6 w-6" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0F172A] dark:text-white mb-2">Suscripciones</h3>
                    <p class="text-sm text-[#64748B] dark:text-muted-foreground leading-relaxed">Planes adaptados a las necesidades de tu taller.</p>
                </div>

                <div class="rounded-2xl p-6 bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] transition-all duration-300 hover:bg-white/70 dark:hover:bg-[#0f172a]/50">
                    <div class="h-12 w-12 rounded-xl flex items-center justify-center mb-4 bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 backdrop-blur-md dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border-[#22C55E]/20">
                        <Users class="h-6 w-6" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0F172A] dark:text-white mb-2">Clientes</h3>
                    <p class="text-sm text-[#64748B] dark:text-muted-foreground leading-relaxed">Gestiona clientes y sus vehículos desde el panel de taller.</p>
                </div>

                <div class="rounded-2xl p-6 bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] transition-all duration-300 hover:bg-white/70 dark:hover:bg-[#0f172a]/50">
                    <div class="h-12 w-12 rounded-xl flex items-center justify-center mb-4 bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 backdrop-blur-md dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border-[#22C55E]/20">
                        <BarChart3 class="h-6 w-6" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0F172A] dark:text-white mb-2">Reportes</h3>
                    <p class="text-sm text-[#64748B] dark:text-muted-foreground leading-relaxed">Genera informes detallados de mantenimiento e ingresos.</p>
                </div>
            </div>
        </div>
    </div>
</template>
