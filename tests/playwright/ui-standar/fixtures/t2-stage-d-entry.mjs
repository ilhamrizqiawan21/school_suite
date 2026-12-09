import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import Fixture from './t2-stage-d.vue';
import '/resources/css/fonts.css';
import '/resources/css/shell.css';
import '/resources/css/typography.css';
import '/resources/css/buttons.css';

window.__t2Document = crypto.randomUUID();
createInertiaApp({
    page: JSON.parse(document.querySelector('#fixture-page').textContent),
    resolve: () => Fixture,
    setup({ el, App, props, plugin }) { createApp({ render: () => h(App, props) }).use(plugin).mount(el); },
});
