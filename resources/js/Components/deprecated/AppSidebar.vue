<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    Car,
    Wrench,
    Upload,
    Shield,
    Settings,
    User,
    LogOut,
    Truck,
    ShoppingBag,
    HelpCircle,
    Calculator,
    ChevronDown,
    ListChecks,
} from 'lucide-vue-next';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/Components/ui/collapsible';

import { cn } from '@/lib/utils';
import { Avatar, AvatarFallback } from '@/Components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';

defineProps<{
    collapsed?: boolean;
}>();

const page = usePage();

const emit = defineEmits<{
    navigate: [];
    logout: [];
}>();

type NavItem = {
    title: string;
    route: string;
    icon: typeof Car;
    badge?: string | null;
    tour?: string;
};

const navGroups = computed<{ label: string; items: NavItem[] }[]>(() => [
    {
        label: 'Principal',
        items: [
            { title: 'Dashboard', route: 'dashboard', icon: LayoutDashboard },
            { title: 'Vehículos', route: 'vehicles.index', icon: Car, tour: 'vehicles' },
            { title: 'Documentos', route: 'documents.index', icon: Upload, tour: 'documents' },
            { title: 'Mantenimiento', route: 'maintenance.index', icon: Wrench, tour: 'maintenance' },
            { title: 'Alertas', route: 'alerts.index', icon: Shield, tour: 'alerts' },
            { title: 'Importar Vehículos', route: 'imports.index', icon: Truck, tour: 'import' },
            { title: 'Calculadora IEDMT', route: 'imports.calculator.index', icon: Calculator },
            { title: 'Mercado', route: 'listings.index', icon: ShoppingBag, tour: 'marketplace' },
        ],
    },
    {
        label: 'Ayuda',
        items: [
            { title: 'Preguntas Frecuentes', route: 'help.index', icon: HelpCircle, tour: 'help' },
        ],
    },
    {
        label: 'Operación',
        items: [
            { title: 'Configuración', route: 'profile.edit', icon: Settings },
        ],
    },
]);

const isActive = (routeName: string) => {
    try {
        const path = page.url;
        const section = routeName.split('.')[0];
        return path === '/' + section || path.startsWith('/' + section + '/');
    } catch {
        return false;
    }
};

const user = computed(() => (page.props.auth as { user?: { name?: string; email?: string } } | undefined)?.user);
</script>

<template>
    <div class="flex h-full w-full flex-col">
        <!-- Header / Logo -->
        <div :class="[
            'flex shrink-0 items-center h-16 transition-all duration-300',
            collapsed ? 'justify-center px-2' : 'gap-3 px-4',
        ]">
            <Link
                :href="route('dashboard')"
                :class="cn(
                    'flex items-center gap-3 transition-all duration-200 hover:scale-105',
                    collapsed ? 'h-10 w-10 justify-center' : 'h-10 flex-1 px-2',
                    'dark:hover:bg-white/5 hover:bg-muted',
                )">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl transition-all duration-300 bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20 backdrop-blur-md dark:bg-[#0A3A2F]/10 dark:text-[#22C55E] dark:border-[#0A3A2F]/20">
                    <Car class="h-4 w-4" />
                </div>
                <div v-if="!collapsed" class="grid min-w-0 flex-1 text-left text-sm leading-tight">
                    <span class="truncate font-bold text-[#0F172A] dark:text-white">GarageOS</span>
                    <span class="truncate text-xs text-[#64748B] dark:text-muted-foreground">Gestión inteligente</span>
                </div>
            </Link>
        </div>

        <!-- Nav -->
        <nav class="flex-1 overflow-y-auto px-2 py-4">
            <div
                v-for="(group, gi) in navGroups"
                :key="group.label"
                :class="gi > 0 ? 'mt-6' : ''">
                <div
                    v-if="!collapsed"
                    class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider transition-colors text-[#64748B] dark:text-muted-foreground/70">
                    {{ group.label }}
                </div>
                <ul class="flex flex-col gap-1">
                    <li v-for="item in group.items" :key="item.route">
                        <Link
                            :href="route(item.route)"
                            :data-tour="item.tour"
                            @click="emit('navigate')"
                            :class="cn(
                                'group relative flex items-center rounded-lg text-sm font-medium transition-all duration-200',
                                collapsed ? 'h-10 w-10 justify-center mx-auto' : 'h-10 gap-3 px-3',
                                isActive(item.route)
                                    ? 'bg-[#0A3A2F]/10 text-[#0A3A2F] dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] border-l-2 border-[#0A3A2F] dark:border-[#22C55E] rounded-l-lg backdrop-blur-md'
                                    : 'text-muted-foreground hover:bg-white/5 dark:hover:bg-white/5 hover:text-foreground',
                            )"
                            :title="collapsed ? item.title : undefined">
                            <component
                                :is="item.icon"
                                :class="cn('h-4 w-4 shrink-0 transition-transform duration-200', isActive(item.route) ? 'text-[#0A3A2F] dark:text-[#22C55E]' : 'text-muted-foreground group-hover:text-foreground')"
                            />
                            <span v-if="!collapsed" class="truncate flex-1">
                                {{ item.title }}
                            </span>
                            <span
                                v-if="item.badge && !collapsed"
                                class="flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[10px] font-semibold bg-[#FF8000]/10 text-[#FF8000] border border-[#FF8000]/20 dark:bg-[#FF8000]/15 dark:text-[#FF9233] dark:border-[#FF9233]/20">
                                {{ item.badge }}
                            </span>
                            <span
                                v-if="item.badge && collapsed"
                                class="absolute top-1 right-1 h-2 w-2 rounded-full badge-pulse bg-[#FF8000]/10 text-[#FF8000] border border-[#FF8000]/20 dark:bg-[#FF8000]/15 dark:text-[#FF9233] dark:border-[#FF9233]/20">
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Footer / User -->
        <div :class="cn(
            'shrink-0 border-t p-2 transition-all duration-300',
            'dark:border-white/5',
            'border-white/80',
        )">
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <button
                        :class="cn(
                            'flex w-full items-center rounded-lg text-left transition-all duration-200',
                            collapsed ? 'h-10 w-10 justify-center mx-auto' : 'gap-3 px-2 py-1.5',
                            'dark:hover:bg-white/10 hover:bg-slate-100'
                        )">
                        <div class="relative">
                            <Avatar :class="cn('shrink-0', collapsed ? 'h-8 w-8' : 'h-9 w-9')">
                                <AvatarFallback
                                    :class="cn(
                                        'rounded-lg font-semibold',
                                        collapsed ? 'text-xs' : 'text-sm',
                                        'dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20',
                                        'bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20',
                                    )"
                                >
                                    {{ (user?.name || 'U').charAt(0).toUpperCase() }}
                                </AvatarFallback>
                            </Avatar>
                            <span :class="cn('absolute bottom-0 right-0 h-3 w-3 rounded-full border-2 badge-pulse',
                                'border-white/80 bg-[#22C55E] shadow-[0_0_8px_rgba(34,197,94,0.6)]',
                                'dark:border-slate-950/60 dark:bg-[#22C55E] dark:shadow-[0_0_8px_rgba(34,197,94,0.6)]',
                            )"></span>
                        </div>
                        <div v-if="!collapsed" class="grid min-w-0 flex-1 text-left text-sm leading-tight">
                            <span class="truncate font-semibold text-[#0F172A] dark:text-white">
                                {{ user?.name || 'Usuario' }}
                            </span>
                            <span class="truncate text-xs text-[#64748B] dark:text-muted-foreground">
                                {{ user?.email || '' }}
                            </span>
                        </div>
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56">
                    <DropdownMenuLabel class="text-xs font-semibold text-muted-foreground">
                        Menú
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem @click="emit('navigate')">
                        <Link :href="route('profile.edit')" class="flex items-center gap-2">
                            <Settings class="h-4 w-4" />
                            <span>Perfil</span>
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem @click="$emit('logout')">
                        <LogOut class="h-4 w-4" />
                        <span>Cerrar sesión</span>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </div>
</template>
