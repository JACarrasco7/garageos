import { router } from '@inertiajs/vue3';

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
 * de quien sale en este navegador.
 */
export function useLogout() {
    const logout = async () => {
        const endpoint = await endpointOfThisDevice();
        router.post(route('logout'), endpoint ? { endpoint } : {});
    };

    return { logout };
}
