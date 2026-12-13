
import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

createInertiaApp({
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        ),

    setup({ el, App, props, plugin }) {
        createApp({
            render: () => h(App, props)
        })
            .use(plugin)
            .mount(el);
    },
});


// FC-PROTECCION-CAMPOS-NUMERICOS
// Evitar modificaciones accidentales con la rueda del mouse.

document.addEventListener('wheel', (event) => {
    const campo = document.activeElement

    if (
        campo instanceof HTMLInputElement &&
        campo.type === 'number'
    ) {
        campo.blur()
    }
}, { passive: true, capture: true })
