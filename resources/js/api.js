// Axios-клиент для общения с Laravel API.
// Автоматически подставляет Bearer-токен из localStorage.
// При 401 (неавторизован) чистит localStorage и редиректит на /login.

import axios from 'axios';

const api = axios.create({
    baseURL: '/api', // Все запросы к /api/*
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
    },
});

// Interceptor: добавляем токен к каждому запросу
api.interceptors.request.use((config) => {
    const token = localStorage.getItem('token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

// Interceptor: при 401 — сбрасываем аутентификацию
api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.href = '/login';
        }
        return Promise.reject(error);
    }
);

// --- Авторизация ---
export function login(email, password) {
    return api.post('/login', { email, password });
}
export function logout() {
    return api.post('/logout');
}
export function me() {
    return api.get('/me');
}

// --- Организации ---
export function getOrganizations() {
    return api.get('/settings');
}
export function createOrganization(yandexUrl) {
    return api.post('/settings', { yandex_url: yandexUrl });
}
export function deleteOrganization(id) {
    return api.delete(`/settings/${id}`);
}

// --- Парсинг и данные ---
export function parseOrganization(organizationId) {
    return api.post('/organizations/parse', { organization_id: organizationId });
}
export function getOrganizationStats(id) {
    return api.get(`/organizations/${id}/stats`);
}
export function getOrganizationReviews(id, page = 1, perPage = 50) {
    return api.get(`/organizations/${id}/reviews`, {
        params: { page, per_page: perPage },
    });
}

export default api;
