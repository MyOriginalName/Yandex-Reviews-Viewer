<!-- Корневой компонент Vue-приложения.
     Содержит навбар (если пользователь авторизован) и router-view для страниц. -->
<template>
  <div id="app">
    <nav v-if="isAuthenticated">
      <router-link to="/organizations">Организации</router-link>
      <router-link to="/organization">Отзывы</router-link>
      <button @click="handleLogout" class="logout-btn">Выйти</button>
    </nav>
    <main>
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { logout as apiLogout } from './api';

const router = useRouter();
// Проверяем, есть ли токен в localStorage (авторизован ли пользователь)
const isAuthenticated = ref(!!localStorage.getItem('token'));

async function handleLogout() {
  try {
    await apiLogout(); // Удаляем токен на сервере
  } catch {
    // Игнорируем ошибку при выходе
  }
  localStorage.clear();
  isAuthenticated.value = false;
  router.push('/login');
}
</script>

<style>
/* Глобальные стили всего приложения */
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, sans-serif;
  background: #f5f5f5; color: #333; min-height: 100vh;
}
#app { max-width: 960px; margin: 0 auto; padding: 20px; }
nav {
  display: flex; gap: 16px; align-items: center; margin-bottom: 24px;
  padding: 12px 16px; background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
nav a { color: #4a90d9; text-decoration: none; font-weight: 500; }
nav a:hover { text-decoration: underline; }
nav a.router-link-active { color: #2c6cb0; }
.logout-btn {
  margin-left: auto; background: none; border: 1px solid #e0e0e0;
  padding: 6px 16px; border-radius: 6px; cursor: pointer; color: #666; font-size: 14px;
}
.logout-btn:hover { background: #f5f5f5; }
.loading { text-align: center; padding: 40px; color: #999; }
.error {
  background: #fff0f0; border: 1px solid #ffcccc; color: #cc0000;
  padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;
}
.card {
  background: #fff; border-radius: 8px; padding: 24px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 16px;
}
</style>
