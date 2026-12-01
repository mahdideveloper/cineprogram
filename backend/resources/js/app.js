import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { ZiggyVue } from 'ziggy-js';
import { fa, money, jdate, jdatetime, time } from './lib/fa';

createInertiaApp({
    title: (title) => (title ? `${title} · سینه‌پروگرام` : 'سینه‌پروگرام'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        return pages[`./Pages/${name}.vue`]();
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) }).use(plugin).use(ZiggyVue);
        Object.assign(app.config.globalProperties, { confirm: (m) => window.confirm(m), $fa: fa, $money: money, $jdate: jdate, $jdatetime: jdatetime, $time: time });
        app.mount(el);
    },
    progress: { color: '#ffb547', showSpinner: false },
});
