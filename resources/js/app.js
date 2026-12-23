import { createInertiaApp, router } from '@inertiajs/vue3';
import { createApp, h } from 'vue';
import AppLayout from './Components/AppLayout.vue';
import Toaster from './Components/Toaster.vue';
import { tr } from './i18n';

const bare = ['Auth', 'Password', 'Invite', 'Error', 'WorkspaceCreate'];

// Back/Forward khôi phục dữ liệu cũ từ lịch sử, nên tải lại bản mới từ server.
let popped = false;
window.addEventListener('popstate', () => (popped = true));
router.on('navigate', () => {
    if (!popped) return;
    popped = false;
    router.reload();
});

// Lăn chuột trên nền tối của hộp thoại không cuộn trang phía sau.
document.addEventListener('wheel', (e) => e.target.closest?.('.overlay') && e.preventDefault(), { passive: false });

createInertiaApp({
    title: (title) => (title ? `${title} – FoUp` : 'FoUp'),
    resolve: async (name) => {
        const page = (await import.meta.glob('./Pages/*.vue')[`./Pages/${name}.vue`]()).default;
        if (!bare.includes(name)) page.layout ??= AppLayout;
        return page;
    },
    setup: ({ el, App, props, plugin }) => {
        const app = createApp({ render: () => [h(App, props), h(Toaster)] }).use(plugin);
        app.config.globalProperties.$t = tr;
        app.mount(el);
    },
    progress: { color: '#1a5ce0' },
});
