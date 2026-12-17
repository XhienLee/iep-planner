<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { Plus, Search } from '@lucide/vue'
import { api } from '../lib/api.js'
import { daysUntil, formatDate, fullName } from '../lib/format.js'
import ReviewDue from '../components/ReviewDue.vue'

const learners = ref(null)
const error = ref('')
const query = ref('')

onMounted(load)

async function load() {
  error.value = ''
  try {
    learners.value = (await api.get('/api/learners')).learners
  } catch (e) {
    error.value = e.message
  }
}

const filtered = computed(() => {
  const list = learners.value ?? []
  const q = query.value.trim().toLowerCase()
  if (!q) return list
  return list.filter((l) =>
    [l.first_name, l.last_name, l.grade_level, l.section, l.needs].join(' ').toLowerCase().includes(q),
  )
})

const dueSoon = computed(() =>
  (learners.value ?? []).filter((l) => {
    const days = daysUntil(l.review_date)
    return days !== null && days <= 30
  }).length,
)
</script>

<template>
  <div class="page">
    <div class="head">
      <div>
        <h1>Your learners</h1>
        <p v-if="learners && learners.length" class="muted summary">
          {{ learners.length }} {{ learners.length === 1 ? 'learner' : 'learners' }}
          <template v-if="dueSoon"> · {{ dueSoon }} with a review in the next 30 days</template>
        </p>
      </div>
      <RouterLink class="btn btn-primary" :to="{ name: 'learner-new' }">
        <Plus :size="18" aria-hidden="true" />
        Add learner
      </RouterLink>
    </div>

    <p v-if="error" class="form-error" role="alert">
      {{ error }}
      <button class="btn btn-small" type="button" @click="load">Try again</button>
    </p>

    <div v-else-if="learners === null" class="loading" aria-busy="true" aria-label="Loading learners">
      <div v-for="n in 3" :key="n" class="skeleton row-skeleton" />
    </div>

    <section v-else-if="learners.length === 0" class="empty">
      <h2>Add your first learner</h2>
      <p>
        Start with the learner's grade and needs. Then write their present levels, goals with steps, the supports they get
        and who is on their team. Each part fills in the printed IEP.
      </p>
      <RouterLink class="btn btn-primary" :to="{ name: 'learner-new' }">
        <Plus :size="18" aria-hidden="true" />
        Add learner
      </RouterLink>
    </section>

    <template v-else>
      <div class="tools">
        <label class="search">
          <Search :size="18" aria-hidden="true" />
          <span class="visually-hidden">Search learners</span>
          <input v-model="query" class="input" type="search" placeholder="Search by name, grade or needs" />
        </label>
      </div>

      <table class="learners">
        <thead>
          <tr>
            <th scope="col">Learner</th>
            <th scope="col">Needs</th>
            <th scope="col" class="num">Goals</th>
            <th scope="col">Last progress</th>
            <th scope="col">Next review</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="learner in filtered" :key="learner.id">
            <td class="who">
              <RouterLink class="name" :to="{ name: 'learner-info', params: { id: learner.id } }">
                {{ fullName(learner) }}
              </RouterLink>
              <span class="meta">
                {{ learner.grade_level }}<template v-if="learner.section"> · {{ learner.section }}</template>
                <span v-if="learner.is_sample" class="badge badge-sample">Sample</span>
              </span>
            </td>
            <td class="needs"><span>{{ learner.needs }}</span></td>
            <td class="num" data-label="Goals">{{ learner.goal_count }}</td>
            <td data-label="Last progress">
              <span v-if="learner.last_progress">{{ formatDate(learner.last_progress) }}</span>
              <span v-else class="muted">None yet</span>
            </td>
            <td data-label="Next review">
              <ReviewDue :date="learner.review_date" />
            </td>
          </tr>
        </tbody>
      </table>
      <p v-if="filtered.length === 0" class="no-match muted">No learners match "{{ query }}".</p>
    </template>
  </div>
</template>

<style scoped>
.head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: var(--s4);
  margin-bottom: var(--s5);
}
.summary { margin-top: var(--s1); }

.tools { margin-bottom: var(--s3); }
.search {
  position: relative;
  display: block;
  max-width: 24rem;
}
.search svg {
  position: absolute;
  left: var(--s3);
  top: 50%;
  translate: 0 -50%;
  color: var(--ink-3);
  pointer-events: none;
}
.search .input { padding-left: 2.4rem; }

.learners {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: var(--radius-lg);
  overflow: hidden;
}
th {
  padding: var(--s3) var(--s4);
  text-align: left;
  font-size: var(--text-xs);
  font-weight: 600;
  color: var(--ink-3);
  background: var(--accent-softer);
  border-bottom: 1px solid var(--line);
}
td {
  padding: var(--s3) var(--s4);
  vertical-align: top;
  border-bottom: 1px solid var(--line);
  font-size: var(--text-sm);
}
tbody tr:last-child td { border-bottom: 0; }
tbody tr { position: relative; transition: background-color var(--fast) var(--ease); }
tbody tr:hover { background: var(--accent-softer); }
.num { text-align: right; width: 5rem; }

.who { min-width: 12rem; }
.name {
  font-size: var(--text-md);
  font-weight: 700;
  color: var(--ink);
  text-decoration: none;
}
.name:hover { text-decoration: underline; }
.name::after {
  content: '';
  position: absolute;
  inset: 0;
}
.name:focus-visible { outline: none; }
.name:focus-visible::after {
  outline: 2px solid var(--accent);
  outline-offset: -2px;
  border-radius: var(--radius);
}
.meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--s2);
  margin-top: 2px;
  color: var(--ink-3);
}
.needs { max-width: 28rem; color: var(--ink-2); }
.needs span {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.loading { display: grid; gap: var(--s2); }
.row-skeleton { height: 4rem; }

.empty {
  padding: var(--s6);
  border: 1px dashed var(--line-strong);
  border-radius: var(--radius-lg);
  background: var(--surface);
  display: grid;
  justify-items: start;
  gap: var(--s3);
}
.empty p { max-width: 60ch; color: var(--ink-2); }
.no-match { padding: var(--s4); }

@media (max-width: 48rem) {
  .head { align-items: center; }
  .learners thead { display: none; }
  .learners,
  .learners tbody,
  .learners tr,
  .learners td { display: block; }
  .learners tr {
    display: grid;
    grid-template-columns: repeat(3, auto);
    justify-content: start;
    column-gap: var(--s5);
    padding: var(--s3) var(--s4);
    border-bottom: 1px solid var(--line);
  }
  .learners tbody tr:last-child { border-bottom: 0; }
  .learners td { padding: 0; border: 0; }
  .who, .needs { grid-column: 1 / -1; }
  .needs { margin: var(--s1) 0 var(--s2); }
  .num { width: auto; text-align: left; }
  td[data-label]::before {
    content: attr(data-label);
    display: block;
    font-size: var(--text-xs);
    color: var(--ink-3);
  }
}
</style>
