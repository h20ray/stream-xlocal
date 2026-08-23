import { createApp } from 'vue';
import { i18n, restoreSavedLocale } from '@/lib/i18n';
import Maintenance from '@/pages/maintenance/Maintenance.vue';

// The maintenance page is served as a standalone Blade view OUTSIDE the Inertia
// SPA (Laravel's maintenance middleware blocks all requests while the app is
// down). Resolve the user's saved locale from localStorage — there are no
// shared Inertia page props to read a site default from.
restoreSavedLocale();

createApp(Maintenance).use(i18n).mount('#maintenance');
