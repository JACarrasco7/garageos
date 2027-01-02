import { router } from '@inertiajs/vue3';
import { useConfirm } from '@/Composables/useConfirm';
import { useOfflineQueue } from '@/Composables/useOfflineQueue';

/** Dirección con la que este navegador recibe los avisos, si los tiene activados. */
const endpointOfThisDevice = async (): Promise<string | null> => {
    if (typeof window === 'undefined' || !('serviceWorker' in navigator)) {
        return null;
    }

    try {
        const registration = await navigator.serviceWorker.getRegistration();
        const subscription = await registration?.pushManager.getSubscription();

        return subscription?.endpoint ?? null;
    } catch {
        return null;
    }
};

/**
 * Cierra la sesión avisando de qué dispositivo se va, para que deje de recibir avisos
 * de quien sale en este navegador. Si quedan apuntes sin enviar, pregunta antes de borrarlos.
 */
export function useLogout() {
    const { confirm } = useConfirm();
    const { pendingCount, clearAll } = useOfflineQueue();

    const logout = async () => {
        const pending = pendingCount();

        if (pending > 0) {
            const confirmed = await confirm({
                title: 'Tienes apuntes sin enviar',
                message:
                    pending === 1
                        ? 'Hay 1 apunte guardado en este móvil que aún no se ha enviado. Si cierras sesión, se borrará.'
                        : `Hay ${pending} apuntes guardados en este móvil que aún no se han enviado. Si cierras sesión, se borrarán.`,
                confirmLabel: pending === 1 ? 'Cerrar sesión y borrarlo' : 'Cerrar sesión y borrarlos',
                destructive: true,
            });

            if (!confirmed) return;
        }

        clearAll();
        const endpoint = await endpointOfThisDevice();
        router.post(route('logout'), endpoint ? { endpoint } : {});
    };

    return { logout };
}
