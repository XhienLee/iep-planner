<script setup>
import { computed, nextTick, reactive, ref } from 'vue'
import { Plus, X } from '@lucide/vue'
import FormField from '../FormField.vue'
import GoalBankPicker from './GoalBankPicker.vue'
import { catalog } from '../../lib/catalog.js'

const props = defineProps({
  goal: { type: Object, default: null }, // null when adding a new goal
  saving: { type: Boolean, default: false },
  errors: { type: Object, default: () => ({}) },
  message: { type: String, default: '' },
})
const emit = defineEmits(['save', 'cancel'])

const isNew = computed(() => !props.goal)
const form = reactive({
  area: props.goal?.area ?? 'reading',
  statement: props.goal?.statement ?? '',
  baseline: props.goal?.baseline ?? '',
  criteria: props.goal?.criteria ?? '',
  method: props.goal?.method ?? '',
})
const steps = ref(isNew.value ? [{ description: '', target_date: '' }, { description: '', target_date: '' }] : [])

const areaOptions = computed(() => catalog.value?.goalAreas ?? [])
const bank = computed(() => catalog.value?.goalBank ?? [])
const bankOpen = ref(isNew.value)

const TEXT_FIELDS = ['statement', 'baseline', 'criteria', 'method']
const boxes = reactive({}) // field name -> wrapper element, to find its input
const setBox = (name) => (el) => { boxes[name] = el }

function focusFirstBlank() {
  for (const name of TEXT_FIELDS) {
    const at = form[name].indexOf('___')
    if (at < 0) continue
    const box = boxes[name]?.querySelector('textarea, input')
    if (!box) return
    box.focus()
    box.setSelectionRange(at, at + 3)
    return
  }
  boxes.statement?.querySelector('textarea')?.focus()
}

async function useBankGoal(goal) {
  const written = TEXT_FIELDS.some((name) => form[name].trim() !== '')
  if (written && !window.confirm('Replace what you wrote with this goal from the bank?')) return
  form.area = goal.area
  for (const name of TEXT_FIELDS) form[name] = goal[name]
  if (isNew.value) steps.value = goal.steps.map((description) => ({ description, target_date: '' }))
  bankOpen.value = false
  await nextTick()
  focusFirstBlank()
}

function addStep() {
  if (steps.value.length < 10) steps.value.push({ description: '', target_date: '' })
}

function submit() {
  const payload = { ...form }
  if (isNew.value) {
    payload.objectives = steps.value
      .filter((s) => s.description.trim() !== '')
      .map((s) => ({ description: s.description, target_date: s.target_date || null, done: false }))
  }
  emit('save', payload)
}

const BLANK = 'Fill in each ___ before you save.'
const blankIn = (name) => (form[name].includes('___') ? BLANK : '')
const stepHasBlank = (i) => steps.value[i]?.description.includes('___')
const hasBlank = computed(() => TEXT_FIELDS.some((name) => form[name].includes('___')) || steps.value.some((s) => s.description.includes('___')))
</script>

<template>
  <form class="editor" novalidate @submit.prevent="submit">
    <h3>{{ isNew ? 'New goal' : 'Edit goal' }}</h3>

    <div class="form-grid">
      <FormField v-model="form.area" as="select" label="Area" name="area" :options="areaOptions" :error="errors.area" />
    </div>

    <details v-if="bank.length" class="bank-wrap" :open="bankOpen" @toggle="bankOpen = $event.target.open">
      <summary>{{ bankOpen ? 'Hide the goal bank' : 'Start from the goal bank' }}</summary>
      <GoalBankPicker :goals="bank" :areas="areaOptions" :area="form.area" @pick="useBankGoal" />
    </details>

    <div :ref="setBox('statement')">
      <FormField
        v-model="form.statement"
        as="textarea"
        :rows="3"
        label="Goal for the year"
        name="statement"
        required
        hint="Say what the learner will do, how well, and how you will know. Fill each ___ with a number."
        :error="errors.statement || blankIn('statement')"
        :maxlength="600"
      />
    </div>

    <div class="form-grid">
      <div :ref="setBox('baseline')">
        <FormField
          v-model="form.baseline"
          as="textarea"
          :rows="2"
          label="Where they are now"
          name="baseline"
          hint="The starting point, like 8 of 20 words in July."
          :error="errors.baseline || blankIn('baseline')"
          :maxlength="600"
        />
      </div>
      <div :ref="setBox('criteria')">
        <FormField
          v-model="form.criteria"
          as="textarea"
          :rows="2"
          label="Counts as met when"
          name="criteria"
          hint="For example: 16 of 20 words on 3 tries in a row."
          :error="errors.criteria || blankIn('criteria')"
          :maxlength="200"
        />
      </div>
    </div>
    <div :ref="setBox('method')">
      <FormField
        v-model="form.method"
        label="How you will check"
        name="method"
        hint="Work samples, a checklist, observation, a short quiz."
        :error="errors.method || blankIn('method')"
        :maxlength="200"
      />
    </div>

    <fieldset v-if="isNew" class="steps">
      <legend>Steps toward the goal</legend>
      <p class="hint">Short-term objectives, in the order you will teach them. You can add more later.</p>
      <ol>
        <li v-for="(step, i) in steps" :key="i" class="step-row">
          <span class="num" aria-hidden="true">{{ i + 1 }}</span>
          <label class="visually-hidden" :for="`step-${i}`">Step {{ i + 1 }}</label>
          <input
            :id="`step-${i}`"
            v-model="step.description"
            class="input"
            maxlength="400"
            placeholder="What the learner will do first"
            :aria-invalid="stepHasBlank(i) ? 'true' : undefined"
          />
          <label class="visually-hidden" :for="`step-date-${i}`">Target date for step {{ i + 1 }}</label>
          <input :id="`step-date-${i}`" v-model="step.target_date" class="input date" type="date" />
          <button
            type="button"
            class="btn btn-icon btn-quiet"
            :aria-label="`Remove step ${i + 1}`"
            @click="steps.splice(i, 1)"
          >
            <X :size="16" aria-hidden="true" />
          </button>
        </li>
      </ol>
      <p v-if="steps.some((s) => s.description.includes('___'))" class="form-error small">{{ BLANK }}</p>
      <button v-if="steps.length < 10" type="button" class="btn btn-quiet btn-small" @click="addStep">
        <Plus :size="16" aria-hidden="true" /> Add a step
      </button>
    </fieldset>

    <p v-if="message" class="form-error" role="alert">{{ message }}</p>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit" :disabled="saving || hasBlank || !form.statement.trim()" :aria-busy="saving">
        {{ saving ? 'Saving…' : isNew ? 'Add goal' : 'Save goal' }}
      </button>
      <button class="btn btn-quiet" type="button" :disabled="saving" @click="emit('cancel')">Cancel</button>
    </div>
  </form>
</template>

<style scoped>
.editor {
  display: grid;
  gap: var(--s4);
  padding: var(--s5);
  background: var(--accent-softer);
  border: 1px solid var(--line);
  border-radius: var(--radius-lg);
}
h3 { font-size: var(--text-lg); }
.bank-wrap { display: grid; gap: var(--s3); }
.bank-wrap > summary {
  justify-self: start;
  cursor: pointer;
  font-weight: 600;
  color: var(--accent-ink);
  padding: var(--s1) 0;
}
.bank-wrap > summary:hover { color: var(--accent-hover); }
.bank-wrap[open] > summary { margin-bottom: var(--s3); }
.steps { border: 0; padding: 0; margin: 0; display: grid; gap: var(--s2); }
.steps legend { font-weight: 600; padding: 0; }
.steps ol { list-style: none; padding: 0; margin: 0; display: grid; gap: var(--s2); }
.step-row { display: grid; grid-template-columns: 1.5rem 1fr 10rem auto; gap: var(--s2); align-items: center; }
.num { font-variant-numeric: tabular-nums; color: var(--ink-3); text-align: right; }
@media (max-width: 40rem) {
  .editor { padding: var(--s4); }
  .step-row { grid-template-columns: 1.5rem 1fr auto; }
  .step-row .date { grid-column: 2; }
}
</style>
