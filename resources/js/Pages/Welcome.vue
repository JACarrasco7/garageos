<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Car, Shield, Calendar, Wrench, FileText, Users, BarChart3 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import PageCard from '@/Components/PageCard.vue';
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card';

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();
</script>

<template>
    <Head title="GarageOS - Gestión inteligente de tu vehículo" />
    <div class="min-h-screen,
        dark:bg-gradient-to-b dark:from-slate-950 dark:to-slate-950/95",
        bg-gradient-to-b from-white to-slate-50,
    ]">
        <div class="container mx-auto px-4 py-12 max-w-7xl">
            <!-- Header -->
            <header class="flex items-center justify-between mb-12">
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center transition-all duration-300",
                        dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20,
                        bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20,
                        'rounded-xl backdrop-blur-md',
                    ]">
                        <Car class="h-7 w-7" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold",
                            dark:text-white,
                            text-[#0F172A],
                        >GarageOS</h1>
                        <p class="text-sm",
                            dark:text-muted-foreground,
                            text-[#64748B],
                        >Gestión inteligente</p>
                    </div>
                </div>
                <nav v-if="canLogin" class="flex items-center gap-2">
                    <template v-if="$page.props.auth.user">
                        <Button as-child variant="ghost",
                            dark:hover:bg-white/5 dark:text-foreground,
                            hover:bg-slate-100 text-slate-900,
                        >
                            <Link :href="route('dashboard')">Dashboard</Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button as-child variant="ghost",
                            dark:hover:bg-white/5 dark:text-foreground,
                            hover:bg-slate-100 text-slate-900,
                        >
                            <Link :href="route('login')">Iniciar sesión</Link>
                        </Button>
                        <Button as-child v-if="canRegister",
                            dark:bg-[#0A3A2F] dark:text-white dark:hover:bg-[#0A3A2F]/90 dark:shadow-[0_8px_32px_0_rgba(10,58,47,0.3)] dark:hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.4)] dark:border dark:border-[#0A3A2F]/20 dark:backdrop-blur-md dark:transition-all dark:duration-300,
                            bg-[#0A3A2F] text-white hover:bg-[#0A3A2F]/90 shadow-[0_8px_32px_0_rgba(10,58,47,0.15)] hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.2)] border border-[#0A3A2F]/20 backdrop-blur-md transition-all duration-300,
                        >
                            <Link :href="route('register')">Registrarse</Link>
                        </Button>
                    </template>
                </nav>
            </header>

            <!-- Hero -->
            <div class="text-center mb-16 relative">
                <div class="absolute inset-0 -z-10 opacity-20">
                    <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-96 h-96 rounded-full,
                        dark:bg-[#22C55E] dark:blur-3xl,
                        bg-[#0A3A2F] blur-3xl,
                    ]"></div>
                </div>
                <h2 class="text-4xl md:text-6xl font-bold mb-6",
                    dark:text-white,
                    text-[#0F172A],
                >
                    Gestión inteligente de tu
                    <span class="block,
                        dark:text-[#22C55E] dark:shadow-[0_0_40px_rgba(34,197,94,0.3)]",
                        text-[#0A3A2F] shadow-[0_0_40px_rgba(10,58,47,0.2)],
                    ">vehículo</span>
                </h2>
                <p class="text-lg max-w-2xl mx-auto mb-8",
                    dark:text-muted-foreground,
                    text-[#64748B],
                >
                    Controla mantenimientos, documentos, y todo lo relacionado con tu coche desde un solo lugar.
                </p>
                <div class="flex items-center justify-center gap-4">
                    <Button as-child size="lg",
                        dark:bg-[#0A3A2F] dark:text-white dark:hover:bg-[#0A3A2F]/90 dark:shadow-[0_8px_32px_0_rgba(10,58,47,0.3)] dark:hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.4)] dark:border dark:border-[#0A3A2F]/20 dark:backdrop-blur-md dark:transition-all dark:duration-300,
                        bg-[#0A3A2F] text-white hover:bg-[#0A3A2F]/90 shadow-[0_8px_32px_0_rgba(10,58,47,0.15)] hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.2)] border border-[#0A3A2F]/20 backdrop-blur-md transition-all duration-300,
                    >
                        <Link v-if="canRegister" :href="route('register')">Comenzar gratis</Link>
                    </Button>
                    <Button as-child variant="outline" size="lg",
                        dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10 dark:text-foreground,
                        border-white/40 bg-white/60 hover:bg-white/70 text-slate-900,
                    >
                        <Link v-if="$page.props.auth.user" :href="route('vehicles.index')">Ver mis vehículos</Link>
                    </Button>
                </div>
            </div>

            <!-- Features -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <PageCard,
                    dark:bg-[#0f172a]/40 dark:border-white/[0.08] dark:backdrop-blur-xl dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)],
                    bg-white/65 border-white/80 backdrop-blur-xl shadow-[0_8px_32px_0_rgba(15,23,42,0.03)],
                >
                    <template #title>
                      <CardHeader class="pb-2">
                        <div class="h-12 w-12 rounded-lg transition-all duration-300,
                            dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20 dark:flex dark:items-center dark:justify-center dark:mb-2 dark:backdrop-blur-md,
                            bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 flex items-center justify-center mb-2 backdrop-blur-md,
                        ]">
                            <Car class="h-6 w-6" />
                        </div>
                        <CardTitle class="text-base",
                            dark:text-white,
                            text-[#0F172A],
                        >Gestión de vehículos</CardTitle>
                      </CardHeader>
                    </template>

                    <CardContent>
                      <p class="text-sm",
                          dark:text-muted-foreground,
                          text-[#64748B],
                      >
                        Registra y gestiona todos tus vehículos con información detallada.
                      </p>
                    </CardContent>
                </PageCard>

                <PageCard,
                    dark:bg-[#0f172a]/40 dark:border-white/[0.08] dark:backdrop-blur-xl dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)],
                    bg-white/65 border-white/80 backdrop-blur-xl shadow-[0_8px_32px_0_rgba(15,23,42,0.03)],
                >
                    <template #title>
                      <CardHeader class="pb-2">
                        <div class="h-12 w-12 rounded-lg transition-all duration-300,
                            dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20 dark:flex dark:items-center dark:justify-center dark:mb-2 dark:backdrop-blur-md,
                            bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 flex items-center justify-center mb-2 backdrop-blur-md,
                        ]">
                            <Wrench class="h-6 w-6" />
                        </div>
                        <CardTitle class="text-base",
                            dark:text-white,
                            text-[#0F172A],
                        >Mantenimiento</CardTitle>
                      </CardHeader>
                    </template>

                    <CardContent>
                      <p class="text-sm",
                          dark:text-muted-foreground,
                          text-[#64748B],
                      >
                        Programa y registra todos los mantenimientos de tu vehículo.
                      </p>
                    </CardContent>
                </PageCard>
                    </CardContent>
                </PageCard>

                <PageCard,
                    dark:bg-[#0f172a]/40 dark:border-white/[0.08] dark:backdrop-blur-xl dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)],
                    bg-white/65 border-white/80 backdrop-blur-xl shadow-[0_8px_32px_0_rgba(15,23,42,0.03)],
                >
                    <template #title>
                      <CardHeader class="pb-2">
                        <div class="h-12 w-12 rounded-lg transition-all duration-300,
                            dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20 dark:flex dark:items-center dark:justify-center dark:mb-2 dark:backdrop-blur-md,
                            bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 flex items-center justify-center mb-2 backdrop-blur-md,
                        ]">
                            <FileText class="h-6 w-6" />
                        </div>
                        <CardTitle class="text-base",
                            dark:text-white,
                            text-[#0F172A],
                        >Documentos</CardTitle>
                      </CardHeader>
                    </template>

                    <CardContent>
                      <p class="text-sm",
                          dark:text-muted-foreground,
                          text-[#64748B],
                      >
                        Almacena y organiza todos los documentos de tu vehículo.
                      </p>
                    </CardContent>
                </PageCard>

                <PageCard,
                    dark:bg-[#0f172a]/40 dark:border-white/[0.08] dark:backdrop-blur-xl dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)],
                    bg-white/65 border-white/80 backdrop-blur-xl shadow-[0_8px_32px_0_rgba(15,23,42,0.03)],
                >
                    <template #title>
                      <CardHeader class="pb-2">
                        <div class="h-12 w-12 rounded-lg transition-all duration-300,
                            dark:bg-[#FF8000]/10 dark:text-[#FF8000] dark:border dark:border-[#FF8000]/20 dark:flex dark:items-center dark:justify-center dark:mb-2 dark:backdrop-blur-md,
                            bg-[#FF8000]/10 text-[#FF8000] border border-[#FF8000]/20 flex items-center justify-center mb-2 backdrop-blur-md,
                        ]">
                            <Shield class="h-6 w-6" />
                        </div>
                        <CardTitle class="text-base",
                            dark:text-white,
                            text-[#0F172A],
                        >Suscripciones</CardTitle>
                      </CardHeader>
                    </template>

                    <CardContent>
                      <p class="text-sm",
                          dark:text-muted-foreground,
                          text-[#64748B],
                      >
                        Planes adaptados a las necesidades de tu taller.
                      </p>
                    </CardContent>
                </PageCard>

                <PageCard,
                    dark:bg-[#0f172a]/40 dark:border-white/[0.08] dark:backdrop-blur-xl dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)],
                    bg-white/65 border-white/80 backdrop-blur-xl shadow-[0_8px_32px_0_rgba(15,23,42,0.03)],
                >
                    <template #title>
                      <CardHeader class="pb-2">
                        <div class="h-12 w-12 rounded-lg transition-all duration-300,
                            dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20 dark:flex dark:items-center dark:justify-center dark:mb-2 dark:backdrop-blur-md,
                            bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 flex items-center justify-center mb-2 backdrop-blur-md,
                        ]">
                            <Users class="h-6 w-6" />
                        </div>
                        <CardTitle class="text-base",
                            dark:text-white,
                            text-[#0F172A],
                        >Clientes</CardTitle>
                      </CardHeader>
                    </template>

                    <CardContent>
                      <p class="text-sm",
                          dark:text-muted-foreground,
                          text-[#64748B],
                      >
                        Gestiona clientes y sus vehículos desde el panel de taller.
                      </p>
                    </CardContent>
                </PageCard>

                <PageCard,
                    dark:bg-[#0f172a]/40 dark:border-white/[0.08] dark:backdrop-blur-xl dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)],
                    bg-white/65 border-white/80 backdrop-blur-xl shadow-[0_8px_32px_0_rgba(15,23,42,0.03)],
                >
                    <template #title>
                      <CardHeader class="pb-2">
                        <div class="h-12 w-12 rounded-lg transition-all duration-300,
                            dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20 dark:flex dark:items-center dark:justify-center dark:mb-2 dark:backdrop-blur-md,
                            bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 flex items-center justify-center mb-2 backdrop-blur-md,
                        ]">
                            <BarChart3 class="h-6 w-6" />
                        </div>
                        <CardTitle class="text-base",
                            dark:text-white,
                            text-[#0F172A],
                        >Reportes</CardTitle>
                      </CardHeader>
                    </template>

                    <CardContent>
                      <p class="text-sm",
                          dark:text-muted-foreground,
                          text-[#64748B],
                      >
                        Genera informes detallados de mantenimiento e ingresos.
                      </p>
                    </CardContent>
                </PageCard>
            </div>
        </div>
    </div>
</template>
