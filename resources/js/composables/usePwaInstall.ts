import { ref } from 'vue';

const installPromptEvent = ref<any>(null);
const isInstallable = ref(false);

if (typeof window !== 'undefined') {
    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent Chrome 67 and earlier from automatically showing the prompt
        e.preventDefault();
        // Stash the event so it can be triggered later.
        installPromptEvent.value = e;
        // Update UI to notify the user they can install the PWA
        isInstallable.value = true;
    });

    window.addEventListener('appinstalled', () => {
        // Clear the install prompt
        installPromptEvent.value = null;
        isInstallable.value = false;
        console.log('PWA was installed');
    });
}

export function usePwaInstall() {
    const install = async () => {
        if (!installPromptEvent.value) {
            return false;
        }

        try {
            // Show the prompt
            installPromptEvent.value.prompt();
            // Wait for the user to respond to the prompt
            const { outcome } = await installPromptEvent.value.userChoice;
            console.log(`User response to the install prompt: ${outcome}`);
            // Clear prompt since it can only be used once
            installPromptEvent.value = null;
            isInstallable.value = false;

            return outcome === 'accepted';
        } catch (err) {
            console.error('PWA installation prompt failed:', err);

            return false;
        }
    };

    return {
        isInstallable,
        install,
    };
}
