<!-- Страница управления организациями: добавить ссылку, посмотреть список,
     удалить. После добавления автоматически запускает парсинг и опрашивает
     сервер каждые 3 секунды (polling) до завершения. -->
<template>
  <div class="settings-page">
    <div class="card">
      <h1>Организации</h1>
      <p class="hint">Вставьте ссылку на карточку организации в Яндекс.Картах</p>

      <div v-if="error" class="error">{{ error }}</div>
      <div v-if="success" class="success">{{ success }}</div>

      <form @submit.prevent="handleAdd">
        <div class="form-group">
          <label for="url">Ссылка на Яндекс.Карты</label>
          <div class="input-row">
            <input id="url" v-model="newUrl" type="url"
              placeholder="https://yandex.ru/maps/org/.../" required :disabled="adding" />
            <button type="submit" class="btn btn-primary" :disabled="adding || !newUrl">
              {{ adding ? '...' : '+' }}
            </button>
          </div>
        </div>
      </form>
    </div>

    <!-- Список организаций -->
    <div v-if="organizations.length" class="card">
      <div v-for="org in organizations" :key="org.id" class="org-row"
           :class="{ loading: loadingId === org.id }">
        <div class="org-info">
          <span class="org-name">{{ org.name || org.yandex_url }}</span>
          <span v-if="org.parsing" class="org-meta parsing">Парсинг...</span>
          <span v-else-if="org.parsed_at" class="org-meta">
            {{ org.parsed_reviews ?? org.reviews_count ?? 0 }} отзывов ·
            загружено {{ formatDate(org.parsed_at) }}
            <span v-if="org.average_rating" class="rating">★ {{ org.average_rating }}</span>
          </span>
          <span v-else class="org-meta muted">Ожидает парсинга</span>
        </div>
        <div class="org-actions">
          <router-link :to="'/organization/' + org.id"
            class="btn btn-sm btn-outline">Отзывы</router-link>
          <button class="btn btn-sm btn-danger"
            :disabled="loadingId === org.id" @click="handleDelete(org)">×</button>
        </div>
      </div>
    </div>

    <div v-if="loading" class="loading">Загрузка...</div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { getOrganizations, createOrganization, deleteOrganization,
         parseOrganization, getOrganizationStats } from '../api'

const organizations = ref([])
const newUrl = ref('')
const loading = ref(true)
const adding = ref(false)
const loadingId = ref(null) // ID организации, с которой сейчас работаем
const error = ref('')
const success = ref('')

let pollTimer = null

onMounted(async () => { await loadOrgs() })

onUnmounted(() => { clearInterval(pollTimer) })

// Периодический опрос статуса парсинга (каждые 3 секунды)
function startPoll(orgId) {
  clearInterval(pollTimer)
  let attempts = 0
  pollTimer = setInterval(async () => {
    attempts++
    if (attempts > 200) { // ~10 минут максимум
      clearInterval(pollTimer)
      loadingId.value = null
      error.value = 'Парсинг не завершился вовремя'
      return
    }
    try {
      const { data } = await getOrganizationStats(orgId)
      const org = organizations.value.find(o => o.id === orgId)
      if (!org) { clearInterval(pollTimer); return }
      if (!data.parsing) { // Парсинг завершён
        Object.assign(org, data)
        clearInterval(pollTimer)
        loadingId.value = null
        success.value = 'Отзывы загружены!'
      }
    } catch {}
  }, 3000)
}

// Загрузка списка организаций с сервера
async function loadOrgs() {
  loading.value = true
  try {
    const { data } = await getOrganizations()
    organizations.value = data || []
    // Если есть организации в процессе парсинга — начинаем опрашивать
    for (const org of organizations.value) {
      if (org.parsing) startPoll(org.id)
    }
  } catch {} finally {
    loading.value = false
  }
}

// Добавление новой организации и запуск парсинга
async function handleAdd() {
  adding.value = true
  error.value = ''
  success.value = ''
  clearInterval(pollTimer)
  try {
    const { data: org } = await createOrganization(newUrl.value)
    organizations.value.unshift(org) // Добавляем в начало списка
    newUrl.value = ''
    loadingId.value = org.id
    await parseOrganization(org.id) // Запускаем парсинг
    startPoll(org.id)
  } catch (err) {
    loadingId.value = null
    error.value = err.response?.data?.message
      || err.response?.data?.errors?.yandex_url?.[0]
      || 'Ошибка'
  } finally {
    adding.value = false
  }
}

// Удаление организации
async function handleDelete(org) {
  if (!confirm(`Удалить «${org.name || org.yandex_url}»?`)) return
  loadingId.value = org.id
  clearInterval(pollTimer)
  try {
    await deleteOrganization(org.id)
    organizations.value = organizations.value.filter(o => o.id !== org.id)
    success.value = 'Удалено'
  } catch (err) {
    error.value = err.response?.data?.message || 'Ошибка при удалении'
  } finally {
    loadingId.value = null
  }
}

function formatDate(d) {
  return d ? new Date(d).toLocaleDateString('ru-RU',
    { day: 'numeric', month: 'short', year: 'numeric' }) : ''
}
</script>

<style scoped>
.settings-page { max-width: 700px; margin: 0 auto; }
h1 { font-size: 24px; margin-bottom: 8px; }
.hint { color: #888; margin-bottom: 24px; }
.form-group { margin-bottom: 16px; }
.input-row { display: flex; gap: 8px; }
.input-row input { flex: 1; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 16px; outline: none; }
input:focus { border-color: #4a90d9; }
input:disabled { background: #f5f5f5; }
.org-row { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f0f0f0; gap: 12px; flex-wrap: wrap; }
.org-row:last-child { border-bottom: none; }
.org-row.loading { opacity: 0.6; pointer-events: none; }
.org-info { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.org-name { font-weight: 600; color: #333; word-break: break-all; }
.org-meta { font-size: 12px; color: #888; }
.org-meta.muted { color: #bbb; }
.org-meta.parsing { color: #4a90d9; }
.rating { color: #f5a623; margin-left: 8px; }
.org-actions { display: flex; gap: 6px; align-items: center; flex-shrink: 0; }
.btn { border: none; border-radius: 6px; cursor: pointer; transition: all 0.15s; white-space: nowrap; }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-sm { padding: 6px 14px; font-size: 13px; }
.btn-primary { background: #4a90d9; color: #fff; padding: 10px 18px; font-size: 18px; }
.btn-primary:hover:not(:disabled) { background: #357abd; }
.btn-danger { background: #d9534f; color: #fff; }
.btn-danger:hover:not(:disabled) { background: #c9302c; }
.btn-outline { background: #fff; color: #4a90d9; border: 1px solid #4a90d9; text-decoration: none; display: inline-flex; align-items: center; }
.btn-outline:hover { background: #f0f7ff; }
.success { margin-top: 16px; padding: 12px; background: #f0fff0; border: 1px solid #ccffcc; color: #006600; border-radius: 8px; }
.loading { text-align: center; padding: 40px; color: #999; }
.error { background: #fff0f0; border: 1px solid #ffcccc; color: #cc0000; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; }
</style>
