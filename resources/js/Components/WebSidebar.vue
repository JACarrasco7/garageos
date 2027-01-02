<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    Car,
    CarFront,
    Settings,
    User,
    LogOut,
    HelpCircle,
    BookOpen,
    MessagesSquare,
    MessageSquare,
    Activity,
    Route,
    Store,
    Wrench,
    Building2,
    Bell,
    Receipt,
} from 'lucide-vue-next';

import { cn } from '@/lib/utils';
import { useLogout } from '@/Composables/useLogout';
import { filterNavItems, menuConfig, type MenuConfig } from '@/lib/menu';
import { isActivePath } from '@/lib/nav';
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
const { logout } = useLogout();

const emit = defineEmits<{
    navigate: [];
}>();

type NavItem = {
    title: string;
    route: string;
    icon: typeof Car;
};

const menuProps = computed<MenuConfig>(() => ({
    ...menuConfig,
    ...((page.props.menu as Partial<MenuConfig> | undefined) ?? {}),
}));

const navGroups = computed<{ label: string; items: NavItem[] }[]>(() =>
    [
        {
            label: 'Mi garaje',
            items: [
                { title: 'Inicio', route: 'dashboard', icon: LayoutDashboard },
                { title: 'Mis coches', route: 'vehicles.index', icon: Car },
                { title: 'Presupuestos', route: 'quotes.index', icon: Receipt },
                { title: 'Avisos', route: 'alerts.index', icon: Bell },
            ],
        },
        {
            label: 'Comunidad',
            items: [
                { title: 'Actividad', route: 'community.activity', icon: Activity },
                { title: 'Mensajes', route: 'messaging.index', icon: MessageSquare },
                { title: 'Club', route: 'club.index', icon: CarFront },
                { title: 'Foro', route: 'community.index', icon: MessagesSquare },
                { title: 'Rutas y quedadas', route: 'trips.meetups.index', icon: Route },
                { title: 'Talleres', route: 'workshops.public', icon: Wrench },
                { title: 'Guías', route: 'guides.index', icon: BookOpen },
            ],
        },
        {
            label: 'Comprar y vender',
            items: [
                { title: 'Mercado', route: 'marketplace.index', icon: Store },
                { title: 'Importar', route: 'imports.index', icon: CarFront },
                { title: 'Proveedores', route: 'providers.index', icon: Building2 },
            ],
        },
        {
            label: 'Cuenta',
            items: [
                { title: 'Ayuda', route: 'help.index', icon: HelpCircle },
                { title: 'Configuración', route: 'profile.edit', icon: Settings },
            ],
        },
    ]
        .map((group) => ({ ...group, items: filterNavItems(group.items, menuProps.value) }))
        .filter((group) => group.items.length > 0),
);

const isActive = (routeName: string) => {
    try {
        return isActivePath(page.url, new URL(route(routeName), window.location.origin).pathname);
    } catch {
        return false;
    }
};

const user = computed(() => (page.props.auth as { user?: { name?: string; email?: string } } | undefined)?.user);
const unreadMessages = computed(() => Number((page.props as { unreadMessages?: number }).unreadMessages ?? 0));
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
                    'flex items-center gap-3 rounded-lg',
                    collapsed ? 'h-11 w-11 justify-center' : 'min-h-11 flex-1 px-2',
                    'hover:bg-sidebar-accent',
                )"
            >
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                    <Car class="h-4 w-4" />
                </div>
                <div v-if="!collapsed" class="grid min-w-0 flex-1 text-left text-sm leading-tight">
                    <span class="truncate font-display text-base font-bold text-sidebar-foreground">GarageOS</span>
                    <span class="truncate text-xs text-night-muted">El historial de tu coche</span>
                </div>
            </Link>
        </div>

        <!-- Nav -->
        <nav class="flex-1 overflow-y-auto px-2 py-4">
            <div
                v-for="(group, gi) in navGroups"
                :key="group.label"
                :class="gi > 0 ? 'mt-6' : ''"
            >
                <div
                    v-if="!collapsed"
                    class="px-3 pb-2 text-xs font-medium text-night-muted"
                >
                    {{ group.label }}
                </div>
                <ul class="flex flex-col gap-1">
                    <li v-for="item in group.items" :key="item.route">
                        <Link
                            :href="route(item.route)"
                            @click="emit('navigate')"
                            :class="cn(
                                'group relative flex items-center rounded-lg text-sm font-medium transition-all duration-200',
                                collapsed ? 'h-11 w-11 justify-center mx-auto' : 'min-h-11 gap-3 px-3',
                                isActive(item.route)
                                    ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                    : 'text-sidebar-foreground/85 hover:bg-sidebar-accent hover:text-sidebar-foreground',
                            )"
                            :title="collapsed ? item.title : undefined"
                        >
                            <component
                                :is="item.icon"
                                :class="cn('h-4 w-4 shrink-0 transition-transform duration-200', isActive(item.route) ? 'text-sidebar-accent-foreground' : 'text-night-muted group-hover:text-sidebar-foreground')"
                            />
                            <span v-if="!collapsed" class="truncate flex-1">
                                {{ item.title }}
                            </span>
                            <span
                                v-if="item.route === 'messaging.index' && unreadMessages > 0"
                                :class="cn(
                                    'flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1.5 text-xs font-bold text-primary-foreground',
                                    collapsed ? 'absolute right-0.5 top-0.5 h-4 min-w-4 px-1 text-[10px]' : '',
                                )"
                                :aria-label="`${unreadMessages} mensajes sin leer`"
                            >
                                {{ unreadMessages > 99 ? '99+' : unreadMessages }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Footer / User -->
        <div :class="cn(
            'shrink-0 border-t p-2 transition-all duration-300',
            'border-sidebar-border',
        )">
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <button
                        :class="cn(
                            'flex w-full items-center rounded-lg text-left transition-all duration-200',
                            collapsed ? 'min-h-11 w-11 justify-center mx-auto' : 'min-h-11 gap-3 px-2 py-1.5',
                            'hover:bg-sidebar-accent'
                        )">
                        <div class="relative">
                            <Avatar :class="cn('shrink-0', collapsed ? 'h-8 w-8' : 'h-9 w-9')">
                                <AvatarFallback
                                    :class="cn(
                                        'rounded-lg font-semibold',
                                        collapsed ? 'text-xs' : 'text-sm',
                                        'bg-sidebar-accent text-sidebar-accent-foreground',
                                    )"
                                >
                                    {{ (user?.name || 'U').charAt(0).toUpperCase() }}
                                </AvatarFallback>
                            </Avatar>
                        </div>
                        <div v-if="!collapsed" class="grid min-w-0 flex-1 text-left text-sm leading-tight">
                            <span class="truncate font-semibold text-sidebar-foreground">
                                {{ user?.name || 'Usuario' }}
                            </span>
                            <span class="truncate text-xs text-night-muted">
                                {{ user?.email || '' }}
                            </span>
                        </div>
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="min-w-56 rounded-xl"
                    side="top"
                    align="end"
                    :side-offset="6"
                >
                    <DropdownMenuLabel class="p-0 font-normal">
                        <div :class="cn(
                            'flex items-center gap-3 px-2 py-2.5 text-left text-sm',
                            'hover:bg-muted',
                        )">
                            <Avatar class="h-10 w-10 rounded-lg">
                                <AvatarFallback
                                    :class="cn(
                                        'rounded-lg font-semibold',
                                        'bg-accent text-primary',
                                    )"
                                >
                                    {{ (user?.name || 'U').charAt(0).toUpperCase() }}
                                </AvatarFallback>
                            </Avatar>
                            <div class="grid min-w-0 flex-1 text-left text-sm leading-tight">
                                <span class="truncate font-semibold">
                                    {{ user?.name || 'Usuario' }}
                                </span>
                                <span class="truncate text-xs text-muted-foreground">
                                    {{ user?.email || '' }}
                                </span>
                            </div>
                        </div>
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem as-child>
                        <Link
                            :href="route('profile.edit')"
                            :class="cn(
                                'flex cursor-pointer items-center gap-2 transition-colors',
                                'hover:bg-muted',
                            )"
                        >
                            <User class="h-4 w-4" />
                            <span>Perfil</span>
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem as-child>
                        <button
                            type="button"
                            :class="cn(
                                'flex w-full cursor-pointer items-center gap-2 transition-colors',
                                'text-destructive hover:bg-destructive/10 focus:text-destructive',
                            )"
                            @click="logout"
                        >
                            <LogOut class="h-4 w-4" />
                            <span>Cerrar sesión</span>
                        </button>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </div>
</template>
