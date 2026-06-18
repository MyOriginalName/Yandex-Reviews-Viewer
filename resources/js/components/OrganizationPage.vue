<!-- Страница просмотра отзывов: выбор организации из списка,
     статистика (рейтинг, количество), пагинированный список отзывов,
     кнопка обновления (перепарсинг). -->
<template>
  <div class="org-page">
    <!-- Селектор организации -->
    <div v-if="organizations.length" class="card org-selector">
      <div class="selector-row">
        <select v-model="selectedId" @change="onOrgChange" class="org-select">
          <option v-for="org in organizations" :key="org.id" :value="org.id">
            {{ org.name || org.yandex_url }} — {{ org.total_reviews ?? 0 }} отзывов
          </option>
        </select>
        <router-link to="/organizations" class="btn btn-sm btn-outline">Список</router-link>
      </div>
    </div>

    <div v-if="error" class="card error-card"><p>{{ error }}</p></div>
    <div v-if="loading" class="loading">Загрузка...</div>

    <!-- Статистика и список отзывов -->
    <template v-if="stats && selectedId">
      <div class="card stats">
        <h1>{{ stats.name }}</h1>
        <div class="stats-grid">
          <div class="stat-item">
            <span class="stat-label">Рейтинг</span>
            <span class="stat-value">{{ stats.average_rating ?? '—' }}</span>
          </div>
          <div class="stat-item">
            <span class="stat-label">Оценок</span>
            <span class="stat-value">{{ stats.total_ratings ?? '—' }}</span>
          </div>
          <div class="stat-item">
            <span class="stat-label">Отзывов</span>
            <span class="stat-value">{{ stats.total_reviews ?? 0 }}</span>
          </div>
          <div class="stat-item">
            <span class="stat-label">Спарсено</span>
            <span class="stat-value">{{ stats.parsed_reviews ?? 0 }}</span>
          </div>
        </div>
        <p v-if="stats.parsed_at" class="parsed-at">
          Загружено {{ formatDate(stats.parsed_at) }}
          <button class="btn-link" :disabled="reparsing"
            @click="handleReParse">{{ reparsing ? '...' : 'Обновить' }}</button>
        </p>
      </div>

      <!-- Карточки отзывов -->
      <div v-if="reviews.length" class="reviews">
        <div v-for="review in reviews" :key="review.id || review.yandex_review_id"
             class="card review-card">
          <div class="review-header">
            <span class="review-author">{{ review.author }}</span>
            <span class="review-date">{{ formatDate(review.date) }}</span>
            <span class="review-rating">★ {{ review.rating }}</span>
          </div>
          <p class="review-text">{{ review.text }}</p>
        </div>
      </div>

      <div v-if="stats.parsed_at && reviews.length === 0 && !loading"
           class="card empty-card">
        <p>Нет отзывов.</p>
      </div>

      <!-- Пагинация -->
      <div v-if="lastPage > 1" class="pagination">
        <button :disabled="page <= 1" @click="goTo(page - 1)">«</button>
        <template v-for="p in visiblePages" :key="p">
          <span v-if="p === '…'" class="ellipsis">…</span>
          <button v-else :class="{ active: p === page }" @click="goTo(p)">{{ p }}</button>
        </template>
        <button :disabled="page >= lastPage" @click="goTo(page + 1)">»</button>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { getOrganizations, getOrganizationStats,
         getOrganizationReviews, parseOrganization } from '../api'

const route = useRoute()
const router = useRouter()

const organizations = ref([])
const selectedId = ref(null)
const stats = ref(null)
const reviews = ref([])
const loading = ref(true)
const reparsing = ref(false)
const error = ref('')
const page = ref(1)
const lastPage = ref(1)

onMounted(async () => {
  try {
    const { data } = await getOrganizations()
    organizations.value = data || []
    // Если в URL есть ID организации — выбираем её
    const urlId = route.params.id ? Number(route.params.id) : null
    if (urlId && organizations.value.some(o => o.id === urlId)) {
      selectedId.value = urlId
    } else if (organizations.value.length) {
      selectedId.value = organizations.value[0].id
    }
    if (selectedId.value) await loadData()
  } catch {} finally {
    loading.value = false
  }
})

// Следим за изменением ID в URL
watch(() => route.params.id, (id) => {
  if (id && organizations.value.length) {
    selectedId.value = Number(id)
    loadData()
  }
})

function onOrgChange() {
  router.replace('/organization/' + selectedId.value)
}

// Загружаем статистику и первую страницу отзывов
async function loadData() {
  if (!selectedId.value) return
  error.value = ''
  loading.value = true
  page.value = 1
  try {
    const [statsRes, reviewsRes] = await Promise.all([
      getOrganizationStats(selectedId.value),
      getOrganizationReviews(selectedId.value, 1, 50),
    ])
    stats.value = statsRes.data
    reviews.value = reviewsRes.data.data || []
    page.value = reviewsRes.data.current_page
    lastPage.value = reviewsRes.data.last_page
  } catch (err) {
    error.value = err.response?.data?.message || 'Ошибка загрузки'
  } finally {
    loading.value = false
  }
}

// Переход на страницу пагинации
async function goTo(p) {
  if (p < 1 || p > lastPage.value || p === page.value) return
  page.value = p
  try {
    const { data } = await getOrganizationReviews(selectedId.value, p, 50)
    reviews.value = data.data || []
    page.value = data.current_page
    lastPage.value = data.last_page
    window.scrollTo({ top: 0, behavior: 'smooth' })
  } catch {}
}

// Повторный парсинг (обновление отзывов)
async function handleReParse() {
  reparsing.value = true
  try {
    await parseOrganization(selectedId.value)
    await new Promise(r => setTimeout(r, 5000)) // Ждём 5 сек пока спарсится
    await loadData()
  } catch (err) {
    error.value = err.response?.data?.message || 'Ошибка'
  } finally {
    reparsing.value = false
  }
}

// Вычисляем видимые страницы пагинации (с многоточиями)
const visiblePages = computed(() => {
  const p = page.value
  const t = lastPage.value
  if (t <= 7) return Array.from({ length: t }, (_, i) => i + 1)
  const pages = [1]
  let start = Math.max(2, p - 1)
  let end = Math.min(t - 1, p + 1)
  if (p <= 3) { start = 2; end = Math.min(5, t - 1) }
  if (p >= t - 2) { start = Math.max(2, t - 4); end = t - 1 }
  if (start > 2) pages.push('…')
  for (let i = start; i <= end; i++) pages.push(i)
  if (end < t - 1) pages.push('…')
  pages.push(t)
  return pages
})

function formatDate(d) {
  return d ? new Date(d).toLocaleDateString('ru-RU',
    { day: 'numeric', month: 'long', year: 'numeric' }) : ''
}
</script>

<style scoped>
.org-selector { padding: 16px 24px; }
.selector-row { display: flex; gap: 10px; align-items: center; }
.org-select { flex: 1; padding: 8px 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 15px; background: #fff; }
.stats { text-align: center; }
.stats h1 { font-size: 22px; margin-bottom: 20px; }
.stats-grid { display: flex; justify-content: center; gap: 40px; margin-bottom: 12px; }
.stat-item { display: flex; flex-direction: column; align-items: center; }
.stat-label { font-size: 13px; color: #888; margin-bottom: 4px; }
.stat-value { font-size: 28px; font-weight: 700; color: #333; }
.parsed-at { font-size: 12px; color: #aaa; margin-top: 8px; }
.review-card { margin-bottom: 12px; }
.review-header { display: flex; gap: 12px; align-items: center; margin-bottom: 8px; flex-wrap: wrap; }
.review-author { font-weight: 600; color: #333; }
.review-date { font-size: 13px; color: #999; }
.review-rating { margin-left: auto; color: #f5a623; font-weight: 600; }
.review-text { line-height: 1.6; color: #444; white-space: pre-wrap; }
.pagination { display: flex; justify-content: center; align-items: center; gap: 4px; margin-top: 24px; flex-wrap: wrap; }
.pagination button { min-width: 36px; height: 36px; border: 1px solid #ddd; border-radius: 6px; background: #fff; cursor: pointer; font-size: 14px; }
.pagination button.active { background: #4a90d9; color: #fff; border-color: #4a90d9; }
.pagination button:disabled { opacity: 0.35; cursor: not-allowed; }
.ellipsis { min-width: 20px; text-align: center; color: #888; }
.btn { border: none; border-radius: 6px; cursor: pointer; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-sm { padding: 6px 14px; font-size: 13px; }
.btn-outline { background: #fff; color: #4a90d9; border: 1px solid #4a90d9; }
.btn-outline:hover { background: #f0f7ff; }
.btn-link { background: none; border: none; color: #4a90d9; cursor: pointer; font-size: 12px; text-decoration: underline; padding: 0; margin-left: 8px; }
.loading { text-align: center; padding: 40px; color: #888; }
.error-card { text-align: center; }
.error-card p { margin-bottom: 16px; color: #c00; }
.empty-card { text-align: center; color: #999; padding: 30px; }
</style>
