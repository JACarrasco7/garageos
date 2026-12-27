import { computed, ref } from 'vue';

interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

const STORAGE_KEY = 'garageos-install-dismissed';

const deferredPrompt = ref<BeforeInstallPromptEvent | null>(null);
const installed = ref(false);
const dismissed = ref(false);
const isIos = ref(false);
let initialized = false;

const detectStandalone = () => {
    if (typeof window === 'undefined') return false;

    try {
        const standalone = window.matchMedia('(display-mode: standalone)').matches;
        const iosStandalone = (window.navigator as Navigator & { standalone?: boolean }).standalone === true;

        return standalone || iosStandalone;
    } catch {
        return false;
    }
};

const detectIos = () => {
    if (typeof window === 'undefined') return false;

    const { navigator } = window;

    return (
        /iphone|ipad|ipod/i.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
    );
};

const readDismissed = () => {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
};

export const initPwaInstall = () => {
    if (initialized || typeof window === 'undefined') return;
    initialized = true;

    installed.value = detectStandalone();
    dismissed.value = readDismissed();
    isIos.value = detectIos();

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt.value = event as BeforeInstallPromptEvent;
    });

    window.addEventListener('appinstalled', () => {
        installed.value = true;
        deferredPrompt.value = null;
    });

    try {
        window.matchMedia('(display-mode: standalone)').addEventListener('change', (event) => {
            if (event.matches) installed.value = true;
        });
    } catch {
        // Navegadores antiguos sin listener en MediaQueryList.
    }
};

const canInstall = computed(() => !installed.value && deferredPrompt.value !== null);
const showInstallPrompt = computed(
    () => !installed.value && !dismissed.value && (canInstall.value || isIos.value),
);

const install = async () => {
    const prompt = deferredPrompt.value;
    if (!prompt) return false;

    deferredPrompt.value = null;

    try {
        await prompt.prompt();
        const { outcome } = await prompt.userChoice;
        if (outcome === 'accepted') {
            installed.value = true;
            return true;
        }
    } catch {
        // El navegador ya no permite mostrar el aviso.
    }

    return false;
};

const dismiss = () => {
    dismissed.value = true;

    try {
        window.localStorage.setItem(STORAGE_KEY, '1');
    } catch {
        // Sin localStorage el aviso se oculta igualmente en esta visita.
    }
};

export const usePwaInstall = () => {
    initPwaInstall();

    return { installed, canInstall, isIos, showInstallPrompt, install, dismiss };
};
