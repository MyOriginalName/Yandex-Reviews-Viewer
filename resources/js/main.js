// Точка входа Vue-приложения.
// Создаёт экземпляр Vue, подключает роутер и монтируется в #app.

import { createApp } from 'vue';
import App from './App.vue';
import router from './router';

const app = createApp(App);
app.use(router);
app.mount('#app');
