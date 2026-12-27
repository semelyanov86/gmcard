import '../css/app.css';

import '@splidejs/splide/dist/css/splide.min.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { ModalRoot } from '@inertiaui/modal-vue';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import PageHead from './components/system/PageHead.vue';
import { initializeTheme } from './composables/useAppearance';

import { toastOptions } from '@/plugins/toastOptions';
import Toast from 'vue-toastification';

import 'vue-toastification/dist/index.css';

import { createHead } from '@unhead/vue/client';

createInertiaApp({
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const head = createHead();
        const app = createApp({ render: () => h(ModalRoot, () => [h(App, props), h(PageHead)]) })
            .use(plugin)
            .use(head)
            .use(ZiggyVue)
            .use(Toast, toastOptions);
        app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

initializeTheme();
