<script setup>
import { computed, provide, ref, shallowRef, watch } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import { ArrowLeft, Check, Printer, Trash2 } from '@lucide/vue'
import { api } from '../lib/api.js'
import { applyOutbox, offline } from '../lib/offline.js'
import { loadCatalog, catalog, labelFor } from '../lib/catalog.js'
import { LEARNER_KEY } from '../lib/learner.js'
import { fullName } from '../lib/format.js'
import { LEARNER_PARTS } from '../router.js'

const props = defineProps({ id: { type: Number, required: true } })
const router = useRouter()

const learner = shallowRef(null)
const error = ref('')
const deleting = ref(false)

function setLearner(value) {
  learner.value = value
}

provide(LEARNER_KEY, { learner, setLearner })

async function load() {
  error.value = ''
  learner.value = null
  try {
    const [data] = await Promise.all([api.get(`/api/learners/${props.id}`), loadCatalog()])
    learner.value = applyOutbox(data.learner)
  } catch (e) {
    error.value = e.status === 404 ? 'not-found' : e.message
  }
}
watch(() => props.id, load, { immediate: true })

watch(() => offline.syncedAt, async () => {
  if (!learner.value) return
  try {
    const data = await api.get(`/api/learners/${props.id}`)
    learner.value = applyOutbox(data.learner)
  } catch {
  }
})

const done = computed(() => {
  const l = learner.value
  if (!l) return {}
  return {
    'learner-info': true,
    'learner-levels': [l.strengths, l.present_academic, l.present_functional].some((t) => t && t.trim()),
    'learner-goals': l.goals.length > 0,
    'learner-supports': l.supports.length > 0,
    'learner-progress': l.goals.some((g) => g.progress.length > 0),
    'learner-team': l.team.length > 0,
  }
})

const meta = computed(() => {
  const l = learner.value
  if (!l) return []
  return [
    [l.grade_level, l.section].filter(Boolean).join(' · '),
    l.school_year ? `School year ${l.school_year}` : '',
  ].filter(Boolean)
})

async function remove() {
  const name = fullName(learner.value)
  if (!window.confirm(`Delete ${name} and their whole plan? This removes their goals, progress, supports and team, and can't be undone.`)) {
    return
  }
  deleting.value = true
  try {
    await api.del(`/api/learners/${props.id}`)
    router.push({ name: 'learners' })
  } catch (e) {
    error.value = e.message
    deleting.value = false
  }
}
</script>

<template>
  <div class="page">
    <RouterLink class="back" :to="{ name: 'learners' }">
      <ArrowLeft :size="16" aria-hidden="true" /> Your learners
    </RouterLink>

    <div v-if="error === 'not-found'" class="missing">
      <h1>We couldn't find this learner</h1>
      <p class="muted">They may have been deleted, or they belong to another teacher's account.</p>
    </div>
    <p v-else-if="error && !learner" class="form-error" role="alert">
      {{ error }} <button class="btn btn-small" type="button" @click="load">Try again</button>
    </p>

    <div v-else-if="!learner" aria-busy="true" aria-label="Loading learner">
      <div class="skeleton" style="height: 2.5rem; width: 18rem" />
      <div class="skeleton" style="height: 24rem; margin-top: var(--s5)" />
    </div>

    <template v-else>
      <header class="learner-head">
        <div class="title">
          <h1>{{ fullName(learner) }}</h1>
          <p class="meta">
            <span v-for="item in meta" :key="item">{{ item }}</span>
            <span class="badge">{{ labelFor(catalog?.assessmentStatuses, learner.assessment_status) }}</span>
            <span v-if="learner.is_sample" class="badge badge-sample">Sample learner, not a real child</span>
          </p>
        </div>
        <div class="actions">
          <a class="btn btn-primary" :href="`/api/learners/${learner.id}/pdf`" target="_blank" rel="noopener">
            <Printer :size="18" aria-hidden="true" />
            Print IEP
          </a>
          <button class="btn btn-quiet btn-danger" type="button" :disabled="deleting" :aria-busy="deleting" @click="remove">
            <Trash2 :size="16" aria-hidden="true" />
            Delete
          </button>
        </div>
      </header>
      <p v-if="error" class="form-error" role="alert">{{ error }}</p>

      <div class="workspace">
        <nav class="rail" aria-label="Parts of the IEP">
          <ol>
            <li v-for="part in LEARNER_PARTS" :key="part.name">
              <RouterLink :to="{ name: part.name, params: { id: learner.id } }" class="part-link">
                <span class="mark" :class="{ done: done[part.name] }" aria-hidden="true">
                  <Check v-if="done[part.name]" :size="12" :stroke-width="3" />
                  <template v-else>{{ part.number }}</template>
                </span>
                <span class="part-label">{{ part.label }}</span>
                <span class="visually-hidden">{{ done[part.name] ? '(filled in)' : '(not filled in yet)' }}</span>
              </RouterLink>
            </li>
          </ol>
        </nav>
        <section class="sheet">
          <RouterView v-slot="{ Component }">
            <component :is="Component" :key="learner.id" />
          </RouterView>
        </section>
      </div>
    </template>
  </div>
</template>

<style scoped>
.back {
  display: inline-flex;
  align-items: center;
  gap: var(--s1);
  margin-bottom: var(--s3);
  font-size: var(--text-sm);
  color: var(--ink-2);
  text-decoration: none;
}
.back:hover { color: var(--ink); text-decoration: underline; }
.missing { display: grid; gap: var(--s2); }

.learner-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: var(--s4);
  margin-bottom: var(--s5);
}
.meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--s2) var(--s3);
  margin-top: var(--s2);
  font-size: var(--text-sm);
  color: var(--ink-2);
}
.actions {
  display: flex;
  gap: var(--s2);
}

.workspace {
  display: grid;
  grid-template-columns: 14rem minmax(0, 1fr);
  gap: var(--s5);
  align-items: start;
}
.rail {
  position: sticky;
  top: var(--s4);
}
.rail ol {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 2px;
}
.part-link {
  display: flex;
  align-items: center;
  gap: var(--s3);
  min-height: 2.75rem;
  padding: var(--s2) var(--s3);
  border-radius: var(--radius);
  color: var(--ink-2);
  font-size: var(--text-sm);
  font-weight: 600;
  text-decoration: none;
  transition: background-color var(--fast) var(--ease), color var(--fast) var(--ease);
}
.part-link:hover { background: var(--panel); color: var(--ink); }
.part-link.router-link-active {
  background: var(--surface);
  color: var(--ink);
  box-shadow: 0 0 0 1px var(--line);
}
.mark {
  flex: none;
  display: grid;
  place-items: center;
  width: 1.5rem;
  height: 1.5rem;
  border: 1.5px solid var(--line-strong);
  border-radius: 999px;
  font-size: var(--text-xs);
  color: var(--ink-3);
  background: var(--surface);
}
.mark.done {
  border-color: var(--accent);
  background: var(--accent);
  color: var(--on-accent);
}
.router-link-active .mark:not(.done) { border-color: var(--accent); color: var(--accent-ink); }

.sheet {
  min-width: 0;
  padding: var(--s5) var(--s5) 0;
  border: 1px solid var(--line);
  border-radius: var(--radius-lg);
  background: var(--surface);
}

@media (max-width: 52rem) {
  .workspace { grid-template-columns: 1fr; gap: var(--s3); }
  .rail {
    position: static;
    margin: 0 calc(-1 * var(--s4));
    padding: 0 var(--s4);
    overflow-x: auto;
    scrollbar-width: none;
  }
  .rail ol { display: flex; gap: var(--s1); width: max-content; }
  .part-link { min-height: 2.5rem; }
  .sheet { padding: var(--s4) var(--s4) 0; }
  .learner-head { align-items: flex-start; }
}
</style>
