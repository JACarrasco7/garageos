<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import WebLayout from "@/layouts/WebLayout.vue";
import { Head } from "@inertiajs/vue3";
import { Badge } from "@/Components/ui/badge";
import { Button } from "@/Components/ui/button";
import StatCard from "@/Components/StatCard.vue";
import EmptyState from "@/Components/EmptyState.vue";
import {
    Bell,
    Plus,
    Car,
    Wrench,
    Calendar,
    ArrowRight,
    Shield,
} from "lucide-vue-next";

interface Vehicle {
    id: number;
    plate: string;
    brand: string;
    model: string;
    year: number;
    current_km: number;
    is_active: boolean;
}

interface Alert {
    id: number;
    type: string;
    title: string;
    body: string;
    read_at: string | null;
}

defineProps<{
    vehicles?: Vehicle[];
    alerts?: Alert[];
    stats?: {
        total_vehicles: number;
        total_documents: number;
        pending_alerts: number;
    };
}>();
</script>

<template>
    <Head title="Dashboard - GarageOS" />

    <WebLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="h-8 w-1 rounded-full bg-[#22C55E] shadow-[0_0_8px_rgba(34,197,94,0.6)]"></div>
                <h1 class="text-xl font-bold text-[#0F172A] dark:text-white tracking-tight">Dashboard</h1>
            </div>
        </template>

        <!-- Liquid Glass Hero - Heritage Motorspace UI -->
        <div class="relative mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="relative bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] rounded-2xl p-8 overflow-hidden">
                <div class="absolute -right-10 -top-10 w-40 h-40 bg-[#0A3A2F]/20 dark:bg-[#22C55E]/10 rounded-full blur-3xl pointer-events-none"></div>

                <p class="text-[10px] font-bold uppercase tracking-widest text-[#FF9233]">
                    Panel Principal
                </p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#0F172A] dark:text-white">
                    Hola, conductor
                </h1>
                <p class="text-[#64748B] dark:text-muted-foreground text-sm mt-1">
                    {{ vehicles?.length ?? 0 }}
                    {{ (vehicles?.length ?? 0) === 1 ? "vehículo registrado" : "vehículos registrados" }}
                    · vista general de tu flota
                </p>
            </div>
            <Button as-child class="inline-flex items-center gap-2 rounded-2xl px-6 py-3 text-sm font-semibold bg-[#0A3A2F] text-white hover:bg-[#0A3A2F]/90 border border-[#0A3A2F]/20 backdrop-blur-md shadow-[0_8px_32px_0_rgba(10,58,47,0.15)] hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.2)] transition-all duration-300 dark:bg-[#0A3A2F] dark:text-white dark:hover:bg-[#0A3A2F]/90 dark:shadow-[0_8px_32px_0_rgba(10,58,47,0.3)] dark:hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.4)] dark:border dark:border-[#0A3A2F]/20 dark:backdrop-blur-md dark:transition-all dark:duration-300">
                <Link :href="route('vehicles.wizard')">
                    <Plus class="h-5 w-5" />
                    Añadir vehículo
                </Link>
            </Button>
        </div>

        <!-- KPI Glass Grid - Heritage Glass Cards -->
        <div class="mb-8 grid grid-cols-1 gap-6 md:grid-cols-3">
            <StatCard
                title="Vehículos"
                :value="stats?.total_vehicles ?? 0"
                :icon="Car"
                accent="primary"
                :description="(vehicles?.filter((v) => v.is_active).length ?? 0) + ' activos'"
                :href="route('vehicles.index')"
            />
            <StatCard
                title="Documentos"
                :value="stats?.total_documents ?? 0"
                :icon="Shield"
                accent="accent"
                description="ITV, seguro, permiso de circulación"
            />
            <StatCard
                title="Alertas pendientes"
                :value="stats?.pending_alerts ?? 0"
                :icon="Bell"
                accent="destructive"
                :pulse="(stats?.pending_alerts ?? 0) > 0"
                description="Mantenimiento y avisos"
                :href="route('alerts.index' as any)"
            />
        </div>

        <!-- Glass Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Vehículos - Heritage Glass Panel -->
            <div class="relative bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] rounded-2xl overflow-hidden">
                <div class="p-6 flex flex-col h-full">
                    <div class="flex flex-row items-center justify-between pb-4">
                        <h3 class="text-xl font-bold tracking-tight text-[#0F172A] dark:text-white">
                            Mis Vehículos
                        </h3>
                        <Button as-child variant="ghost" size="sm" class="rounded-xl hover:bg-slate-100 dark:hover:bg-white/5 text-slate-900 dark:text-foreground">
                            <Link :href="route('vehicles.index')" class="flex items-center gap-1.5">
                                Ver todos
                                <ArrowRight class="h-4 w-4" />
                            </Link>
                        </Button>
                    </div>
                    <div class="space-y-4 flex-1">
                        <EmptyState
                            v-if="!vehicles?.length"
                            :icon="Car"
                            title="Aún no tienes vehículos"
                            description="Registra tu primer vehículo para empezar a llevar el control de mantenimiento, alertas y documentos."
                            action-label="Añadir primer vehículo"
                            :action-href="route('vehicles.create')"
                            compact
                        />
                        <div v-else class="space-y-3">
                            <Link
                                v-for="vehicle in vehicles"
                                :key="vehicle.id"
                                :href="route('vehicles.show', vehicle.id)"
                                class="group flex items-center justify-between rounded-2xl p-4 bg-white/40 dark:bg-white/[0.03] border border-white/60 dark:border-white/[0.06] hover:bg-white/60 dark:hover:bg-white/[0.05] transition-all duration-200"
                            >
                                <div class="flex items-center gap-4">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#0A3A2F]/10 dark:bg-[#0A3A2F]/15 text-[#0A3A2F] dark:text-[#22C55E] border border-[#0A3A2F]/20 dark:border-[#0A3A2F]/20 backdrop-blur-md">
                                        <Car class="h-6 w-6" />
                                    </div>
                                    <div>
                                        <p class="font-bold text-lg text-[#0F172A] dark:text-white group-hover:text-[#0A3A2F] dark:group-hover:text-[#22C55E] transition-colors">
                                            {{ vehicle.brand }} {{ vehicle.model }}
                                        </p>
                                        <p class="text-sm text-[#64748B] dark:text-muted-foreground">
                                            {{ vehicle.year }} · {{ vehicle.plate }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4">
                                    <div class="text-right">
                                        <p class="text-lg font-bold tabular-nums text-[#0F172A] dark:text-white">
                                            {{ vehicle.current_km.toLocaleString() }}
                                        </p>
                                        <p class="text-xs uppercase tracking-wider text-[#64748B] dark:text-muted-foreground">km</p>
                                    </div>
                                    <Badge :variant="vehicle.is_active ? 'default' : 'secondary'" class="bg-[#22C55E]/10 text-[#0A3A2F] dark:text-[#22C55E] border-[#22C55E]/20">
                                        {{ vehicle.is_active ? 'Activo' : 'Inactivo' }}
                                    </Badge>
                                    <ArrowRight class="h-5 w-5 text-[#64748B]/50 dark:text-muted-foreground/50 group-hover:translate-x-1 transition-transform" />
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alertas - Heritage Glass Panel -->
            <div class="relative bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl border border-white/80 dark:border-white/[0.08] border-t border-l border-white/[0.12] border-b-transparent border-r-transparent shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] rounded-2xl overflow-hidden">
                <div class="p-6 flex flex-col h-full">
                    <div class="flex flex-row items-center justify-between pb-4">
                        <h3 class="text-xl font-bold tracking-tight text-[#0F172A] dark:text-white">
                            Alertas recientes
                        </h3>
                        <Button as-child variant="ghost" size="sm" class="rounded-xl hover:bg-slate-100 dark:hover:bg-white/5 text-slate-900 dark:text-foreground">
                            <Link :href="route('alerts.index' as any)" class="flex items-center gap-1.5">
                                Ver todas
                                <ArrowRight class="h-4 w-4" />
                            </Link>
                        </Button>
                    </div>
                    <div class="space-y-4 flex-1">
                        <EmptyState
                            v-if="!alerts?.length"
                            :icon="Calendar"
                            title="¡Todo al día!"
                            description="No tienes alertas pendientes. Tu flota está en perfecto estado."
                            compact
                        />
                        <div v-else class="space-y-3">
                            <div
                                v-for="alert in alerts"
                                :key="alert.id"
                                class="flex items-start gap-4 rounded-2xl p-4 bg-white/40 dark:bg-white/[0.03] border border-white/60 dark:border-white/[0.06]"
                            >
                                <div class="flex h-11 w-11 items-center justify-center rounded-2xl shrink-0 bg-[#0A3A2F]/10 dark:bg-[#0A3A2F]/15 text-[#0A3A2F] dark:text-[#22C55E] border border-[#0A3A2F]/20 dark:border-[#0A3A2F]/20 backdrop-blur-md">
                                    <Wrench class="h-5 w-5" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <h4 class="font-bold text-sm text-[#0F172A] dark:text-white">
                                            {{ alert.title }}
                                        </h4>
                                        <Badge variant="outline" class="text-[10px] uppercase tracking-wider shrink-0 border-[#0A3A2F]/30 text-[#0A3A2F] dark:text-[#22C55E] dark:border-[#22C55E]/30">
                                            {{ alert.type }}
                                        </Badge>
                                    </div>
                                    <p class="text-sm text-[#64748B] dark:text-muted-foreground">
                                        {{ alert.body }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </WebLayout>
</template>