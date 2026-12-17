<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { Printer } from '@lucide/vue'
import { api } from '../../lib/api.js'
import { formatDate, todayIso } from '../../lib/format.js'

const props = defineProps({ learnerId: { type: Number, required: true } })

const quarters = ref([])
const loadError = ref('')
const form = reactive({ quarter: 1, from: '', to: '', remarks: '' })

const ORDINALS = ['First', 'Second', 'Third', 'Fourth']

function pick(n) {
  const q = quarters.value.find((item) => item.quarter === n)
  form.quarter = n
  if (q) {
    form.from = q.from
    form.to = q.to
  }
}

onMounted(async () => {
  try {
    const data = await api.get(`/api/learners/${props.learnerId}/quarters`)
    quarters.value = data.quarters
    const today = todayIso()
    const current = data.quarters.find((q) => q.from <= today && today <= q.to)
    pick(current?.quarter ?? 1)
  } catch (e) {
    loadError.value = e.message
  }
})

const datesOk = computed(() => form.from && form.to && form.from <= form.to)

const href = computed(() => {
  const query = new URLSearchParams({ quarter: String(form.quarter), from: form.from, to: form.to })
  if (form.remarks.trim()) query.set('remarks', form.remarks.trim())
  return `/api/learners/${props.learnerId}/report?${query}`
})
</script>

<template>
  <section class="report" aria-labelledby="report-title">
    <div>
      <h3 id="report-title">Quarterly progress report</h3>
      <p class="muted small">
        One page for the parents and the adviser: each goal's checks in the quarter, how far the rating moved, the steps met and the next step.
      </p>
    </div>

    <p v-if="loadError" class="form-error" role="alert">{{ loadError }}</p>

    <template v-else-if="quarters.length">
      <fieldset class="quarters">
        <legend>Quarter</legend>
        <div class="options">
          <label v-for="q in quarters" :key="q.quarter" class="option" :class="{ on: form.quarter === q.quarter }">
            <input type="radio" name="quarter" :value="q.quarter" :checked="form.quarter === q.quarter" @change="pick(q.quarter)" />
            <span class="name">{{ ORDINALS[q.quarter - 1] }}</span>
            <span class="dates small muted tnum">{{ formatDate(q.from) }} to {{ formatDate(q.to) }}</span>
          </label>
        </div>
      </fieldset>

      <div class="row">
        <div class="field">
          <label for="report-from">From</label>
          <input id="report-from" v-model="form.from" class="input" type="date" required />
        </div>
        <div class="field">
          <label for="report-to">To</label>
          <input id="report-to" v-model="form.to" class="input" type="date" required :aria-invalid="datesOk ? undefined : 'true'" />
        </div>
      </div>
      <p v-if="!datesOk" class="form-error small">The end date must be on or after the start date.</p>
      <p class="hint">The dates come from the plan period. Change them to match your school's quarter.</p>

      <div class="field">
        <label for="report-remarks">Remarks for the family <span class="muted">(optional)</span></label>
        <textarea id="report-remarks" v-model="form.remarks" class="textarea" rows="3" maxlength="600" placeholder="Leave blank to write by hand on the printout" />
      </div>

      <div>
        <a
          class="btn btn-primary"
          :href="datesOk ? href : undefined"
          :aria-disabled="datesOk ? undefined : 'true'"
          target="_blank"
          rel="noopener"
        >
          <Printer :size="18" aria-hidden="true" />
          Print quarterly report
        </a>
      </div>
    </template>
  </section>
</template>

<style scoped>
.report {
  display: grid;
  gap: var(--s4);
  padding: var(--s5);
  border: 1px solid var(--line);
  border-radius: var(--radius-lg);
  background: var(--surface);
}
h3 { font-size: var(--text-lg); margin-bottom: var(--s1); }
.quarters { border: 0; padding: 0; margin: 0; min-width: 0; }
legend { font-size: var(--text-sm); font-weight: 600; color: var(--ink-2); padding: 0; margin-bottom: var(--s2); }
.options { display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: var(--s2); }
.option {
  position: relative;
  display: grid;
  gap: 2px;
  padding: var(--s2) var(--s3);
  border: 1px solid var(--line-strong);
  border-radius: var(--radius);
  cursor: pointer;
  transition: border-color var(--fast) var(--ease), background-color var(--fast) var(--ease);
}
.option input { position: absolute; opacity: 0; inset: 0; margin: 0; cursor: pointer; }
.option:hover { border-color: var(--accent); }
.option.on { border-color: var(--accent); background: var(--accent-softer); box-shadow: inset 0 0 0 1px var(--accent); }
.option:has(input:focus-visible) { outline: 2px solid var(--focus-ring); outline-offset: 2px; }
.name { font-weight: 600; }
.row { display: grid; grid-template-columns: repeat(2, minmax(0, 12rem)); gap: var(--s4); }
@media (max-width: 30rem) {
  .row { grid-template-columns: 1fr 1fr; gap: var(--s3); }
  .report { padding: var(--s4); }
}
</style>
