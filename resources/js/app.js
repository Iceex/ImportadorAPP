import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

import { createApp } from 'vue';
import ImportClientes from './components/ImportClientes.vue';

createApp(ImportClientes).mount('#app');