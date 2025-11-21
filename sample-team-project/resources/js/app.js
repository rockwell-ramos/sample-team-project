import '../css/app.css';
import 'primevue/resources/themes/saga-blue/theme.css';
import 'primevue/resources/primevue.min.css';
import 'primeicons/primeicons.css';
import './bootstrap';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import PrimeVue from 'primevue/config';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputNumber from 'primevue/inputnumber';
import Button from 'primevue/button';
import Toast from 'primevue/toast';
import ToastService from 'primevue/toastservice';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Sample Team Project';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const vueApp = createApp({ render: () => h(App, props) });

        vueApp.use(plugin).use(ZiggyVue);
        vueApp.use(PrimeVue, { ripple: true });
        vueApp.use(ToastService);

        vueApp.component('Link', Link);
        vueApp.component('DataTable', DataTable);
        vueApp.component('Column', Column);
        vueApp.component('InputNumber', InputNumber);
        vueApp.component('Button', Button);
        vueApp.component('Toast', Toast);

        // Set default layout for all pages
        App.layout = App.layout || AppLayout;

        vueApp.mount(el);
    },
    progress: { color: '#4B5563' },
});
