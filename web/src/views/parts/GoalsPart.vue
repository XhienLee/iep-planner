<script setup>
import { computed, ref } from 'vue'
import { Plus } from '@lucide/vue'
import GoalEditor from '../../components/goals/GoalEditor.vue'
import GoalItem from '../../components/goals/GoalItem.vue'
import { api, ApiError } from '../../lib/api.js'
import { useLearner } from '../../lib/learner.js'

const { learner, setLearner } = useLearner()
const goals = computed(() => learner.value?.goals ?? [])

const editing = ref(null)
const saving = ref(false)
const errors = ref({})
const message = ref('')

function open(target) {
  editing.value = target
  errors.value = {}
  message.value = ''
}

async function save(payload) {
  saving.value = true
  errors.value = {}
  message.value = ''
  try {
    const data = editing.value === 'new'
      ? await api.post(`/api/learners/${learner.value.id}/goals`, payload)
      : await api.put(`/api/goals/${editing.value}`, payload)
    setLearner(data.learner)
    editing.value = null
  } catch (e) {
    if (e instanceof ApiError && Object.keys(e.fields).length) {
      errors.value = e.fields
      message.value = 'Some fields need fixing.'
    } else {
      message.value = e.message
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <div class="part-head head-row">
      <div>
        <h2>Annual goals and steps</h2>
        <p>One goal for each need that matters most this year, each broken into steps you can check off.</p>
      </div>
      <button v-if="goals.length && editing !== 'new'" class="btn btn-primary" type="button" @click="open('new')">
        <Plus :size="18" aria-hidden="true" /> Add a goal
      </button>
    </div>

    <GoalEditor
      v-if="editing === 'new'"
      class="new-editor"
      :saving="saving"
      :errors="errors"
      :message="message"
      @save="save"
      @cancel="editing = null"
    />

    <div v-if="goals.length" class="goals">
      <template v-for="(goal, i) in goals" :key="goal.id">
        <GoalEditor
          v-if="editing === goal.id"
          class="inline-editor"
          :goal="goal"
          :saving="saving"
          :errors="errors"
          :message="message"
          @save="save"
          @cancel="editing = null"
        />
        <GoalItem v-else :goal="goal" :number="i + 1" @edit="open(goal.id)" />
      </template>
    </div>

    <div v-else-if="editing !== 'new'" class="empty">
      <h3>No goals yet</h3>
      <p>Start from the present levels. Pick an area and a ready-made goal, then put in the numbers for this learner.</p>
      <button class="btn btn-primary" type="button" @click="open('new')">
        <Plus :size="18" aria-hidden="true" /> Add the first goal
      </button>
    </div>
  </div>
</template>

<style scoped>
.head-row { display: flex; justify-content: space-between; gap: var(--s4); align-items: flex-start; flex-wrap: wrap; }
.new-editor { margin-bottom: var(--s6); }
.inline-editor { margin: var(--s4) 0; }
</style>
