<script setup>
import { computed, ref, watch } from 'vue'
import { Plus } from '@lucide/vue'
import SaveBar from '../../components/SaveBar.vue'
import { api, ApiError } from '../../lib/api.js'
import { catalog } from '../../lib/catalog.js'
import { useLearner, useLeaveGuard } from '../../lib/learner.js'

const { learner, setLearner } = useLearner()

const rows = ref([])
const custom = ref({})
const saving = ref(false)
const savedAt = ref(null)
const message = ref('')
const errors = ref({})

function reset() {
  const saved = learner.value?.supports ?? []
  const options = catalog.value?.supportOptions ?? {}
  const list = []
  for (const category of catalog.value?.supportCategories ?? []) {
    const labels = [...(options[category.value] ?? [])]
    for (const s of saved) {
      if (s.category === category.value && !labels.includes(s.label)) labels.push(s.label)
    }
    for (const label of labels) {
      const hit = saved.find((s) => s.category === category.value && s.label === label)
      list.push({ category: category.value, label, checked: !!hit, note: hit?.note ?? '' })
    }
  }
  rows.value = list
  custom.value = {}
  errors.value = {}
  message.value = ''
}
watch(() => [learner.value?.id, catalog.value], reset, { immediate: true })

function selected(list) {
  return list.filter((r) => r.checked).map((r) => ({ category: r.category, label: r.label, note: r.note.trim() }))
}
const key = (list) => JSON.stringify(list.map((s) => [s.category, s.label, s.note]).sort())
const dirty = computed(() => key(selected(rows.value)) !== key((learner.value?.supports ?? []).map((s) => ({ ...s, note: s.note ?? '' }))))
const count = computed(() => rows.value.filter((r) => r.checked).length)

const groups = computed(() =>
  (catalog.value?.supportCategories ?? []).map((c) => ({
    ...c,
    rows: rows.value.filter((r) => r.category === c.value),
    picked: rows.value.filter((r) => r.category === c.value && r.checked).length,
  })),
)

function addCustom(category) {
  const label = (custom.value[category] ?? '').trim()
  if (!label) return
  const existing = rows.value.find((r) => r.category === category && r.label.toLowerCase() === label.toLowerCase())
  if (existing) existing.checked = true
  else rows.value.push({ category, label, checked: true, note: '' })
  custom.value[category] = ''
}

async function save() {
  saving.value = true
  message.value = ''
  errors.value = {}
  try {
    const data = await api.put(`/api/learners/${learner.value.id}/supports`, { supports: selected(rows.value) })
    setLearner(data.learner)
    reset()
    savedAt.value = Date.now()
  } catch (e) {
    message.value = e instanceof ApiError && Object.keys(e.fields).length
      ? Object.values(e.fields)[0]
      : e.message
  } finally {
    saving.value = false
  }
}

useLeaveGuard(dirty)
</script>

<template>
  <form novalidate @submit.prevent="save">
    <div class="part-head">
      <h2>Accommodations, modifications and services</h2>
      <p>
        Tick what this learner gets in class. Add a short note where it helps the next teacher, like
        <span class="example">in math and science</span>.
        <span class="tnum">{{ count }}</span> chosen.
      </p>
    </div>

    <section v-for="group in groups" :key="group.value" class="group" :aria-labelledby="`cat-${group.value}`">
      <h3 :id="`cat-${group.value}`">
        {{ group.label }}
        <span v-if="group.picked" class="badge badge-accent tnum">{{ group.picked }}</span>
      </h3>
      <ul>
        <li v-for="row in group.rows" :key="row.label" :class="{ on: row.checked }">
          <label class="checkbox">
            <input v-model="row.checked" type="checkbox" />
            <span>{{ row.label }}</span>
          </label>
          <input
            v-if="row.checked"
            v-model="row.note"
            class="input note"
            maxlength="200"
            :aria-label="`Note for ${row.label}`"
            placeholder="Note (optional)"
          />
        </li>
      </ul>
      <div class="own">
        <label class="visually-hidden" :for="`own-${group.value}`">Add your own under {{ group.label }}</label>
        <input
          :id="`own-${group.value}`"
          v-model="custom[group.value]"
          class="input"
          maxlength="200"
          placeholder="Add your own"
          @keydown.enter.prevent="addCustom(group.value)"
        />
        <button class="btn btn-quiet btn-small" type="button" :disabled="!(custom[group.value] ?? '').trim()" @click="addCustom(group.value)">
          <Plus :size="16" aria-hidden="true" /> Add
        </button>
      </div>
    </section>

    <SaveBar :saving="saving" :dirty="dirty" :saved-at="savedAt" :message="message" label="Save supports" @reset="reset" />
  </form>
</template>

<style scoped>
.example { font-style: italic; }
.group { padding: var(--s5) 0; border-top: 1px solid var(--line); }
.group:first-of-type { border-top: 0; padding-top: 0; }
h3 { font-size: var(--text-md); display: flex; align-items: center; gap: var(--s2); margin-bottom: var(--s3); }
ul {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr));
  gap: var(--s1) var(--s5);
}
li { display: grid; gap: var(--s1); padding: var(--s2); border-radius: var(--radius); }
li:hover { background: var(--ground); }
li.on { background: var(--accent-softer); }
.note { min-height: 2.25rem; font-size: var(--text-sm); margin-left: calc(1.125rem + var(--s2)); width: calc(100% - 1.125rem - var(--s2)); }
.own { display: flex; gap: var(--s2); margin-top: var(--s3); max-width: 28rem; }
</style>
