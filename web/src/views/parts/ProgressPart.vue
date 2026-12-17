<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { Trash2 } from '@lucide/vue'
import ProgressChart from '../../components/progress/ProgressChart.vue'
import RatingPicker from '../../components/progress/RatingPicker.vue'
import QuarterReport from '../../components/progress/QuarterReport.vue'
import { api, ApiError } from '../../lib/api.js'
import { catalog, labelFor } from '../../lib/catalog.js'
import { formatDate, todayIso } from '../../lib/format.js'
import { useLearner } from '../../lib/learner.js'
import { applyOutbox, dropQueuedProgress, isOffline, queueProgress } from '../../lib/offline.js'

const { learner, setLearner } = useLearner()
const goals = computed(() => learner.value?.goals ?? [])
const ratings = computed(() => catalog.value?.ratings ?? [])

const drafts = reactive({})
const busy = ref(null)
const errors = reactive({})

watch(goals, (list) => {
  for (const g of list) drafts[g.id] ??= { entry_date: todayIso(), rating: null, note: '' }
}, { immediate: true })

const order = (entry) => (entry.pending ? Infinity : entry.id)

function newestFirst(entries) {
  return [...entries].sort((a, b) => b.entry_date.localeCompare(a.entry_date) || order(b) - order(a))
}

async function add(goal) {
  const d = drafts[goal.id]
  busy.value = goal.id
  errors[goal.id] = ''
  try {
    const data = await api.post(`/api/goals/${goal.id}/progress`, d)
    setLearner(applyOutbox(data.learner))
    drafts[goal.id] = { entry_date: d.entry_date, rating: null, note: '' }
  } catch (e) {
    if (isOffline(e)) {
      queueProgress(learner.value, goal, d)
      setLearner(applyOutbox(learner.value))
      drafts[goal.id] = { entry_date: d.entry_date, rating: null, note: '' }
      return
    }
    errors[goal.id] = e instanceof ApiError && Object.keys(e.fields).length ? Object.values(e.fields)[0] : e.message
  } finally {
    busy.value = null
  }
}

async function remove(goal, entry) {
  if (!window.confirm(`Delete the check from ${formatDate(entry.entry_date)}?`)) return
  if (entry.pending) {
    dropQueuedProgress(entry.id)
    setLearner({
      ...learner.value,
      goals: learner.value.goals.map((g) => (g.id === goal.id ? { ...g, progress: g.progress.filter((p) => p.id !== entry.id) } : g)),
    })
    return
  }
  busy.value = goal.id
  errors[goal.id] = ''
  try {
    const data = await api.del(`/api/progress/${entry.id}`)
    setLearner(data.learner)
  } catch (e) {
    errors[goal.id] = e.message
  } finally {
    busy.value = null
  }
}

const today = todayIso()
</script>

<template>
  <div>
    <div class="part-head">
      <h2>Progress monitoring</h2>
      <p>Each time you check a goal, give it a rating and a short note. The line shows the term at a glance, and the latest check prints on the IEP.</p>
    </div>

    <div v-if="!goals.length" class="empty">
      <h3>Add a goal first</h3>
      <p>Progress is tracked per goal. Once a goal is in, you can log a check in a few seconds.</p>
      <RouterLink class="btn btn-primary" :to="{ name: 'learner-goals' }">Go to goals</RouterLink>
    </div>

    <section v-for="(goal, i) in goals" :key="goal.id" class="goal" :aria-labelledby="`pg-${goal.id}`">
      <div>
        <h3 :id="`pg-${goal.id}`" class="goal-title">
          Goal {{ i + 1 }}<span class="visually-hidden">, </span><span class="area">{{ labelFor(catalog?.goalAreas, goal.area) }}</span>
        </h3>
        <p class="statement">{{ goal.statement }}</p>
      </div>

      <ProgressChart
        v-if="goal.progress.length"
        :entries="goal.progress"
        :ratings="ratings"
        :title="`Goal ${i + 1}`"
      />
      <p v-else class="none muted small">No checks yet. Log the first one below to start the line.</p>

      <form class="add" novalidate @submit.prevent="add(goal)">
        <RatingPicker v-model="drafts[goal.id].rating" :ratings="ratings" />
        <div class="add-row">
          <div class="field date">
            <label :for="`pd-${goal.id}`">Date</label>
            <input :id="`pd-${goal.id}`" v-model="drafts[goal.id].entry_date" class="input" type="date" :max="today" required />
          </div>
          <div class="field note">
            <label :for="`pn-${goal.id}`">What you saw</label>
            <input :id="`pn-${goal.id}`" v-model="drafts[goal.id].note" class="input" maxlength="500" placeholder="For example: read 12 of 20 words" />
          </div>
          <button
            class="btn btn-primary"
            type="submit"
            :disabled="busy === goal.id || drafts[goal.id].rating === null || !drafts[goal.id].entry_date"
          >
            Log check
          </button>
        </div>
        <p v-if="errors[goal.id]" class="form-error" role="alert">{{ errors[goal.id] }}</p>
      </form>

      <details v-if="goal.progress.length" class="log">
        <summary>All checks <span class="tnum muted">({{ goal.progress.length }})</span></summary>
        <table>
          <thead>
            <tr><th scope="col">Date</th><th scope="col">Rating</th><th scope="col">Note</th><th scope="col"><span class="visually-hidden">Delete</span></th></tr>
          </thead>
          <tbody>
            <tr v-for="entry in newestFirst(goal.progress)" :key="entry.id">
              <td class="tnum nowrap">{{ formatDate(entry.entry_date) }}</td>
              <td class="nowrap">{{ labelFor(ratings, entry.rating) }}</td>
              <td>
                {{ entry.note || '-' }}
                <span v-if="entry.pending" class="pending">Waiting to sync</span>
              </td>
              <td>
                <button
                  class="btn btn-icon btn-quiet"
                  type="button"
                  :disabled="busy === goal.id"
                  :aria-label="`Delete the check from ${formatDate(entry.entry_date)}`"
                  @click="remove(goal, entry)"
                >
                  <Trash2 :size="16" aria-hidden="true" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </details>
    </section>

    <QuarterReport v-if="goals.length" :learner-id="learner.id" />
  </div>
</template>

<style scoped>
.goal { display: grid; gap: var(--s4); padding: var(--s6) 0; border-top: 1px solid var(--line); }
.goal:first-of-type { border-top: 0; padding-top: 0; }
.report { margin-top: var(--s6); }
.none { padding: var(--s4); background: var(--ground); border-radius: var(--radius); }
.add { display: grid; gap: var(--s3); padding: var(--s4); background: var(--ground); border-radius: var(--radius-lg); }
.add-row { display: grid; grid-template-columns: 11rem 1fr auto; gap: var(--s3); align-items: end; }
.log summary { cursor: pointer; font-weight: 600; font-size: var(--text-sm); color: var(--ink-2); width: fit-content; }
.log summary:hover { color: var(--ink); }
table { width: 100%; border-collapse: collapse; margin-top: var(--s3); font-size: var(--text-sm); }
th { text-align: left; font-weight: 600; color: var(--ink-3); padding: var(--s2); border-bottom: 1px solid var(--line); }
td { padding: var(--s2); border-bottom: 1px solid var(--line); vertical-align: top; color: var(--ink-2); }
td:last-child { width: 1%; padding: 0; vertical-align: middle; }
.nowrap { white-space: nowrap; }
.pending { display: inline-block; margin-left: var(--s2); padding: 0 var(--s2); border-radius: 999px; background: var(--warn-soft); color: var(--warn); font-size: var(--text-xs); font-weight: 600; }
@media (max-width: 40rem) {
  .add-row { grid-template-columns: 1fr; }
}
</style>
