<script setup>
import { computed, ref } from 'vue'
import { Pencil, Plus, Trash2, X } from '@lucide/vue'
import { api } from '../../lib/api.js'
import { catalog, labelFor } from '../../lib/catalog.js'
import { formatShortDate } from '../../lib/format.js'
import { useLearner } from '../../lib/learner.js'

const props = defineProps({
  goal: { type: Object, required: true },
  number: { type: Number, required: true },
})
const emit = defineEmits(['edit'])
const { setLearner } = useLearner()

const busy = ref(false)
const error = ref('')
const adding = ref(false)
const newStep = ref({ description: '', target_date: '' })

const metCount = computed(() => props.goal.objectives.filter((o) => o.done).length)

async function run(fn) {
  busy.value = true
  error.value = ''
  try {
    const data = await fn()
    if (data?.learner) setLearner(data.learner)
    return true
  } catch (e) {
    error.value = e.fields && Object.values(e.fields)[0] ? Object.values(e.fields)[0] : e.message
    return false
  } finally {
    busy.value = false
  }
}

function toggle(step) {
  run(() => api.put(`/api/objectives/${step.id}`, { ...step, done: !step.done }))
}

function removeStep(step) {
  if (!window.confirm(`Remove the step "${step.description}"?`)) return
  run(() => api.del(`/api/objectives/${step.id}`))
}

async function saveStep() {
  const ok = await run(() =>
    api.post(`/api/goals/${props.goal.id}/objectives`, {
      description: newStep.value.description,
      target_date: newStep.value.target_date || null,
      done: false,
    }),
  )
  if (ok) {
    newStep.value = { description: '', target_date: '' }
    adding.value = false
  }
}

function removeGoal() {
  const note = props.goal.progress.length ? ` Its ${props.goal.progress.length} progress entries go with it.` : ''
  if (!window.confirm(`Delete goal ${props.number}?${note} This can't be undone.`)) return
  run(() => api.del(`/api/goals/${props.goal.id}`))
}
</script>

<template>
  <article class="goal" :aria-labelledby="`goal-${goal.id}-title`">
    <header class="goal-head">
      <div>
        <h3 :id="`goal-${goal.id}-title`" class="goal-title">
          Goal {{ number }}<span class="visually-hidden">, </span><span class="area">{{ labelFor(catalog?.goalAreas, goal.area) }}</span>
        </h3>
        <p class="statement">{{ goal.statement }}</p>
      </div>
      <div class="tools">
        <button class="btn btn-icon btn-quiet" type="button" :aria-label="`Edit goal ${number}`" :disabled="busy" @click="emit('edit')">
          <Pencil :size="16" aria-hidden="true" />
        </button>
        <button class="btn btn-icon btn-quiet" type="button" :aria-label="`Delete goal ${number}`" :disabled="busy" @click="removeGoal">
          <Trash2 :size="16" aria-hidden="true" />
        </button>
      </div>
    </header>

    <dl v-if="goal.baseline || goal.criteria || goal.method" class="facts">
      <div v-if="goal.baseline"><dt>Now</dt><dd>{{ goal.baseline }}</dd></div>
      <div v-if="goal.criteria"><dt>Met when</dt><dd>{{ goal.criteria }}</dd></div>
      <div v-if="goal.method"><dt>Checked by</dt><dd>{{ goal.method }}</dd></div>
    </dl>

    <div class="steps">
      <p class="steps-title">
        Steps
        <span v-if="goal.objectives.length" class="muted small tnum">{{ metCount }} of {{ goal.objectives.length }} met</span>
      </p>
      <ol v-if="goal.objectives.length">
        <li v-for="step in goal.objectives" :key="step.id" :class="{ met: step.done }">
          <label class="checkbox">
            <input type="checkbox" :checked="step.done" :disabled="busy" @change="toggle(step)" />
            <span>{{ step.description }}</span>
          </label>
          <span v-if="step.target_date" class="when small muted tnum">by {{ formatShortDate(step.target_date) }}</span>
          <button class="btn btn-icon btn-quiet remove" type="button" :aria-label="`Remove step: ${step.description}`" :disabled="busy" @click="removeStep(step)">
            <X :size="16" aria-hidden="true" />
          </button>
        </li>
      </ol>
      <p v-else class="muted small">No steps yet. Break the goal into two to four smaller steps you can check off.</p>

      <form v-if="adding" class="add-step" novalidate @submit.prevent="saveStep">
        <label class="visually-hidden" :for="`new-step-${goal.id}`">New step</label>
        <input :id="`new-step-${goal.id}`" v-model="newStep.description" class="input" maxlength="400" placeholder="Next step" />
        <label class="visually-hidden" :for="`new-step-date-${goal.id}`">Target date</label>
        <input :id="`new-step-date-${goal.id}`" v-model="newStep.target_date" class="input" type="date" />
        <button class="btn btn-primary btn-small" type="submit" :disabled="busy || !newStep.description.trim()">Add</button>
        <button class="btn btn-quiet btn-small" type="button" @click="adding = false">Cancel</button>
      </form>
      <button v-else-if="goal.objectives.length < 10" class="btn btn-quiet btn-small" type="button" @click="adding = true">
        <Plus :size="16" aria-hidden="true" /> Add a step
      </button>
    </div>

    <p v-if="error" class="form-error" role="alert">{{ error }}</p>
  </article>
</template>

<style scoped>
.goal { display: grid; gap: var(--s4); padding: var(--s5) 0; border-top: 1px solid var(--line); }
.goal:first-child { border-top: 0; padding-top: 0; }
.goal-head { display: flex; gap: var(--s4); justify-content: space-between; align-items: flex-start; }
.tools { display: flex; gap: var(--s1); flex: none; }
.facts { display: grid; gap: var(--s2); margin: 0; }
.facts div { display: grid; grid-template-columns: 6.5rem 1fr; gap: var(--s3); }
.facts dt { color: var(--ink-3); font-size: var(--text-sm); }
.facts dd { margin: 0; color: var(--ink-2); }
.steps { display: grid; gap: var(--s2); justify-items: start; }
.steps-title { font-weight: 600; display: flex; gap: var(--s3); align-items: baseline; }
.steps ol { list-style: none; padding: 0; margin: 0; display: grid; gap: var(--s1); width: 100%; }
.steps li {
  display: grid;
  grid-template-columns: 1fr auto auto;
  align-items: center;
  gap: var(--s3);
  padding: var(--s1) var(--s2);
  border-radius: var(--radius);
}
.steps li:hover { background: var(--ground); }
.steps li.met span:not(.when) { color: var(--ink-3); text-decoration: line-through; text-decoration-color: var(--line-strong); }
.remove { opacity: 0; transition: opacity var(--fast) var(--ease); }
.steps li:hover .remove, .remove:focus-visible { opacity: 1; }
@media (hover: none) { .remove { opacity: 1; } }
.add-step { display: grid; grid-template-columns: 1fr 10rem auto auto; gap: var(--s2); width: 100%; }
@media (max-width: 40rem) {
  .facts div { grid-template-columns: 1fr; gap: 0; }
  .add-step { grid-template-columns: 1fr 1fr; }
  .add-step .input:first-of-type { grid-column: 1 / -1; }
}
</style>
