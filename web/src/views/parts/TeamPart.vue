<script setup>
import { computed, ref, watch } from 'vue'
import { Plus, X } from '@lucide/vue'
import SaveBar from '../../components/SaveBar.vue'
import { api, ApiError } from '../../lib/api.js'
import { catalog } from '../../lib/catalog.js'
import { useLearner, useLeaveGuard } from '../../lib/learner.js'

const { learner, setLearner } = useLearner()
const rows = ref([])
const saving = ref(false)
const savedAt = ref(null)
const message = ref('')
const errors = ref({})

const DEFAULT_ROLES = ['Class adviser', 'Parent or guardian', 'SPED teacher', 'School head']

function reset() {
  const team = learner.value?.team ?? []
  rows.value = team.length
    ? team.map((m) => ({ role: m.role, name: m.name ?? '' }))
    : DEFAULT_ROLES.map((role) => ({ role, name: '' }))
  errors.value = {}
  message.value = ''
}
watch(() => learner.value?.id, reset, { immediate: true })

const clean = (list) => list.filter((r) => r.role.trim() || r.name.trim()).map((r) => ({ role: r.role.trim(), name: r.name.trim() }))
const dirty = computed(() => JSON.stringify(clean(rows.value)) !== JSON.stringify((learner.value?.team ?? []).map((m) => ({ role: m.role, name: m.name ?? '' }))))

function add() {
  if (rows.value.length < 15) rows.value.push({ role: '', name: '' })
}

async function save() {
  saving.value = true
  message.value = ''
  errors.value = {}
  try {
    const data = await api.put(`/api/learners/${learner.value.id}/team`, { team: clean(rows.value) })
    setLearner(data.learner)
    reset()
    savedAt.value = Date.now()
  } catch (e) {
    if (e instanceof ApiError && Object.keys(e.fields).length) {
      errors.value = e.fields
      message.value = 'Some rows need fixing.'
    } else {
      message.value = e.message
    }
  } finally {
    saving.value = false
  }
}

useLeaveGuard(dirty)
</script>

<template>
  <form novalidate @submit.prevent="save">
    <div class="part-head">
      <h2>IEP team</h2>
      <p>Everyone who plans and signs the IEP. Signature and date lines print blank, so the team signs on paper at the meeting.</p>
    </div>

    <datalist id="team-roles">
      <option v-for="role in catalog?.teamRoles ?? []" :key="role" :value="role" />
    </datalist>

    <table class="team">
      <thead>
        <tr><th scope="col">Role</th><th scope="col">Name</th><th scope="col"><span class="visually-hidden">Remove</span></th></tr>
      </thead>
      <tbody>
        <tr v-for="(row, i) in rows" :key="i">
          <td>
            <label class="visually-hidden" :for="`role-${i}`">Role, row {{ i + 1 }}</label>
            <input
              :id="`role-${i}`"
              v-model="row.role"
              class="input"
              list="team-roles"
              maxlength="80"
              :aria-invalid="errors[`team.${i}.role`] ? 'true' : undefined"
            />
            <p v-if="errors[`team.${i}.role`]" class="error small">{{ errors[`team.${i}.role`] }}</p>
          </td>
          <td>
            <label class="visually-hidden" :for="`name-${i}`">Name, row {{ i + 1 }}</label>
            <input :id="`name-${i}`" v-model="row.name" class="input" maxlength="120" placeholder="Leave blank to write by hand" />
          </td>
          <td>
            <button class="btn btn-icon btn-quiet" type="button" :aria-label="`Remove row ${i + 1}`" @click="rows.splice(i, 1)">
              <X :size="16" aria-hidden="true" />
            </button>
          </td>
        </tr>
      </tbody>
    </table>
    <button v-if="rows.length < 15" class="btn btn-quiet btn-small add" type="button" @click="add">
      <Plus :size="16" aria-hidden="true" /> Add a person
    </button>

    <SaveBar :saving="saving" :dirty="dirty" :saved-at="savedAt" :message="message" label="Save team" @reset="reset" />
  </form>
</template>

<style scoped>
.team { width: 100%; max-width: 44rem; border-collapse: collapse; }
th { text-align: left; font-size: var(--text-sm); font-weight: 600; color: var(--ink-3); padding: 0 var(--s2) var(--s2); }
td { padding: var(--s1) var(--s2); vertical-align: top; }
td:last-child { width: 1%; }
.error { color: var(--danger); margin-top: var(--s1); }
.add { margin-top: var(--s2); }
</style>
