import { createRouter, createWebHistory } from 'vue-router';
import LoginPage from './components/LoginPage.vue';
import SettingsPage from './components/SettingsPage.vue';
import OrganizationPage from './components/OrganizationPage.vue';

const routes = [
    {
        path: '/',
        redirect: { name: 'Organizations' },
    },
    {
        path: '/login',
        name: 'Login',
        component: LoginPage,
        meta: { guest: true },
    },
    {
        path: '/organizations',
        name: 'Organizations',
        component: SettingsPage,
        meta: { requiresAuth: true },
    },
    {
        path: '/organization/:id?',
        name: 'Organization',
        component: OrganizationPage,
        meta: { requiresAuth: true },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

function isAuthenticated() {
    return !!localStorage.getItem('token');
}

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
