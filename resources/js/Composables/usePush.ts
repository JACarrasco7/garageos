import { ref } from 'vue';

import axios from 'axios';

type Permission = 'default' | 'granted' | 'denied' | 'unsupported';

const supported = () =>
    typeof window !== 'undefined' &&
    'serviceWorker' in navigator &&
    'PushManager' in window &&
    'Notification' in window;

const urlBase64ToUint8Array = (base64: string) => {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));

    return Uint8Array.from([...raw].map((char) => char.charCodeAt(0)));
};

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const registration = async () => {
    const existing = await navigator.serviceWorker.getRegistration();

    return existing ?? (await navigator.serviceWorker.register('/sw.js'));
};

// El service worker necesita el token para renovar la suscripción aunque no haya página abierta.
const rememberConfig = async (publicKey: string) => {
    try {
        const cache = await caches.open('garageos-v3');
        await cache.put(
            '/__push/config',
            new Response(JSON.stringify({ publicKey, csrfToken: csrfToken() }), {
                headers: { 'Content-Type': 'application/json' },
            }),
        );
    } catch {
        // Sin CacheStorage el aviso funciona igual; solo no se renueva solo.
    }
};

export function usePush() {
    const isSupported = ref(supported());
    const permission = ref<Permission>(
        isSupported.value ? (Notification.permission as Permission) : 'unsupported',
    );
    const subscribed = ref(false);
    const busy = ref(false);
    const error = ref<string | null>(null);

    const refresh = async () => {
        if (!isSupported.value) return;

        permission.value = Notification.permission as Permission;

        try {
            const reg = await navigator.serviceWorker.getRegistration();
            subscribed.value = Boolean(await reg?.pushManager.getSubscription());
        } catch {
            subscribed.value = false;
        }
    };

    /** Pide permiso solo cuando se pulsa el interruptor y apunta el dispositivo en el servidor. */
    const enable = async (publicKey: string): Promise<boolean> => {
        error.value = null;
        busy.value = true;

        try {
            const granted = await Notification.requestPermission();
            permission.value = granted as Permission;

            if (granted !== 'granted') {
                error.value =
                    granted === 'denied'
                        ? 'Has bloqueado los avisos en este navegador. Puedes permitirlos en los ajustes del sitio.'
                        : 'No has dado permiso para avisos.';
                return false;
            }

            const reg = await registration();
            await rememberConfig(publicKey);

            const subscription =
                (await reg.pushManager.getSubscription()) ??
                (await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(publicKey),
                }));

            await axios.post(
                route('push.subscribe'),
                subscription.toJSON ? subscription.toJSON() : subscription,
                { headers: { Accept: 'application/json' } },
            );

            subscribed.value = true;

            return true;
        } catch (e) {
            error.value = 'No se ha podido activar los avisos en este dispositivo.';
            return false;
        } finally {
            busy.value = false;
        }
    };

    const disable = async (): Promise<boolean> => {
        error.value = null;
        busy.value = true;

        try {
            const reg = await navigator.serviceWorker.getRegistration();
            const subscription = await reg?.pushManager.getSubscription();

            if (subscription) {
                await axios.delete(route('push.unsubscribe'), {
                    data: { endpoint: subscription.endpoint },
                    headers: { Accept: 'application/json' },
                });
                await subscription.unsubscribe();
            }

            subscribed.value = false;

            return true;
        } catch {
            error.value = 'No se ha podido quitar los avisos de este dispositivo.';
            return false;
        } finally {
            busy.value = false;
        }
    };

    return { isSupported, permission, subscribed, busy, error, refresh, enable, disable };
}
