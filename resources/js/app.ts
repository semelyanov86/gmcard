import '../css/app.css';

import '@fancyapps/ui/dist/fancybox/fancybox.css';
import '@splidejs/splide/dist/css/splide.min.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { ModalRoot } from '@inertiaui/modal-vue';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import { initializeTheme } from './composables/useAppearance';

import { toastOptions } from '@/plugins/toastOptions';
import Toast from 'vue-toastification';

import 'vue-toastification/dist/index.css';

import { createHead } from '@unhead/vue/client';
import { initFlowbite } from 'flowbite';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

function formatTitle(title: string): string {
    if (!title) {
        return appName;
    }

    // SEO titles already contain the brand name.
    return title.includes('GM CARD') ? title : `${title} - ${appName}`;
}

createInertiaApp({
    title: formatTitle,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const head = createHead();
        const app = createApp({ render: () => h(ModalRoot, () => h(App, props)) })
            .use(plugin)
            .use(head)
            .use(ZiggyVue)
            .use(Toast, toastOptions);
        app.mount(el);
        setTimeout(() => {
            initFlowbite();
        }, 100);
    },
    progress: {
        color: '#4B5563',
    },
});

initializeTheme();
