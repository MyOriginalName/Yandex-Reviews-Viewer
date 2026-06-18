<!-- Страница входа: форма email + пароль.
     При успешном входе сохраняет токен в localStorage и редиректит на /organizations. -->
<template>
  <div class="login-page">
    <div class="card">
      <h1>Вход в систему</h1>

      <div v-if="error" class="error">{{ error }}</div>

      <form @submit.prevent="handleLogin">
        <div class="form-group">
          <label for="email">Email</label>
          <input
            id="email"
            v-model="email"
            type="email"
            placeholder="admin@example.com"
            required
            autocomplete="email"
          />
        </div>

        <div class="form-group">
          <label for="password">Пароль</label>
          <input
            id="password"
            v-model="password"
            type="password"
            placeholder="admin123"
            required
            autocomplete="current-password"
          />
        </div>

        <button type="submit" class="btn btn-primary" :disabled="loading">
          {{ loading ? 'Вход...' : 'Войти' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { login } from '../api';

const router = useRouter();

const email = ref('');
const password = ref('');
const loading = ref(false); // Состояние загрузки (блокируем кнопку)
const error = ref('');      // Текст ошибки для показа пользователю

async function handleLogin() {
  loading.value = true;
  error.value = '';

  try {
    const { data } = await login(email.value, password.value);
    // Сохраняем токен и пользователя в localStorage
    localStorage.setItem('token', data.token);
    localStorage.setItem('user', JSON.stringify(data.user));
    router.push('/organizations');
  } catch (err) {
    // Показываем ошибку от сервера или общее сообщение
    error.value = err.response?.data?.message
      || err.response?.data?.errors?.email?.[0]
      || 'Ошибка при входе. Проверьте email и пароль.';
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.login-page { display: flex; justify-content: center; padding-top: 60px; }
.card { width: 100%; max-width: 400px; }
h1 { font-size: 24px; margin-bottom: 24px; text-align: center; }
.form-group { margin-bottom: 16px; }
label { display: block; margin-bottom: 6px; font-weight: 500; color: #555; font-size: 14px; }
input[type="email"], input[type="password"] {
  width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px;
  font-size: 16px; outline: none; transition: border-color 0.2s;
}
input:focus { border-color: #4a90d9; }
.btn { width: 100%; padding: 12px; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; transition: background 0.2s; }
.btn-primary { background: #4a90d9; color: #fff; }
.btn-primary:hover { background: #357abd; }
.btn-primary:disabled { background: #a0c4e8; cursor: not-allowed; }
</style>
