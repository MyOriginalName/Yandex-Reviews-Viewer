// Vue Router: настройка маршрутов SPA.
// Проверяет аутентификацию через localStorage (навигационный гард).

import { createRouter, createWebHistory } from 'vue-router';
import LoginPage from './components/LoginPage.vue';
import SettingsPage from './components/SettingsPage.vue';
import OrganizationPage from './components/OrganizationPage.vue';

const routes = [
    {
        path: '/',
        redirect: { name: 'Organizations' }, // Перенаправление на список организаций
    },
    {
        path: '/login',
        name: 'Login',
        component: LoginPage,
        meta: { guest: true }, // Только для неавторизованных
    },
    {
        path: '/organizations',
        name: 'Organizations',
        component: SettingsPage,
        meta: { requiresAuth: true }, // Требуется авторизация
    },
    {
        path: '/organization/:id?',
        name: 'Organization',
        component: OrganizationPage,
        meta: { requiresAuth: true },
    },
];

const router = createRouter({
    history: createWebHistory(), // Режим History API (без #)
    routes,
});

// Проверка: есть ли токен в localStorage?
function isAuthenticated() {
    return !!localStorage.getItem('token');
}

// Навигационный гард: перенаправляет на /login если не авторизован
router.beforeEach((to, from, next) => {
    const auth = isAuthenticated();

    if (to.meta.requiresAuth && !auth) {
        next({ name: 'Login' });
    } else if (to.meta.guest && auth) {
        next({ name: 'Organizations' });
    } else {
        next();
    }
});

export default router;
