import '../css/app.css';

import { initTheme } from '@/utils/localSettings';
import { createInertiaApp, type ResolvedComponent } from '@inertiajs/svelte';
import { mount } from 'svelte';

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob<ResolvedComponent>('./pages/**/*.svelte', { eager: true });
        return pages[`./pages/${name}.svelte`];
    },
    setup({ el, App, props }) {
        mount(App, { target: el!, props });
    },
});

initTheme();

// Reload pages restored from browser bfcache so workspace switches cannot leave stale UI behind.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        window.location.reload();
    }
});
