<script setup>
import { computed, ref, useId } from 'vue'
import { Search, X } from '@lucide/vue'
import { labelFor } from '../../lib/catalog.js'

const props = defineProps({
  goals: { type: Array, required: true }, // catalog.goalBank
  areas: { type: Array, required: true }, // catalog.goalAreas
  area: { type: String, required: true }, // the area picked in the goal form
})
const emit = defineEmits(['pick'])

const query = ref('')
const id = useId()

const words = computed(() => query.value.toLowerCase().split(/\s+/).filter(Boolean))

const shown = computed(() => {
  if (!words.value.length) return props.goals.filter((g) => g.area === props.area)
  return props.goals.filter((g) => {
    const text = [g.skill, g.statement, ...g.steps, labelFor(props.areas, g.area)].join(' ').toLowerCase()
    return words.value.every((w) => text.includes(w))
  })
})
const searching = computed(() => words.value.length > 0)
</script>

<template>
  <section class="bank" :aria-labelledby="`${id}-title`">
    <div class="head">
      <h4 :id="`${id}-title`">Goal bank</h4>
      <p class="muted small">
        Ready-made goals with a baseline, how to check and three steps. Pick one, then fill each ___ and change any words to fit the learner.
      </p>
    </div>

    <div class="search">
      <label class="visually-hidden" :for="`${id}-q`">Search the goal bank</label>
      <Search class="icon" :size="16" aria-hidden="true" />
      <input
        :id="`${id}-q`"
        v-model="query"
        class="input"
        type="search"
        placeholder="Search all areas, like money or name"
        autocomplete="off"
      />
      <button v-if="query" class="btn btn-icon btn-quiet clear" type="button" aria-label="Clear the search" @click="query = ''">
        <X :size="16" aria-hidden="true" />
      </button>
    </div>

    <p class="count small muted" aria-live="polite">
      <template v-if="searching">{{ shown.length }} {{ shown.length === 1 ? 'goal matches' : 'goals match' }} "{{ query.trim() }}"</template>
      <template v-else>{{ shown.length }} goals for {{ labelFor(areas, area) }}</template>
    </p>

    <ul v-if="shown.length" class="list">
      <li v-for="goal in shown" :key="goal.id" class="item">
        <div class="text">
          <p class="skill">
            {{ goal.skill }}<template v-if="searching"><span class="visually-hidden">, </span><span class="area">{{ labelFor(areas, goal.area) }}</span></template>
          </p>
          <p class="statement-text">{{ goal.statement }}</p>
        </div>
        <button class="btn btn-small" type="button" :aria-label="`Use the goal: ${goal.skill}`" @click="emit('pick', goal)">
          Use this goal
        </button>
      </li>
    </ul>
    <p v-else class="none small">
      No goal in the bank matches. Try another word, or write your own goal below.
    </p>
  </section>
</template>

<style scoped>
.bank {
  display: grid;
  gap: var(--s3);
  padding: var(--s4);
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: var(--radius);
}
h4 { font-size: var(--text-md); }
.head { display: grid; gap: var(--s1); }
.search { position: relative; max-width: 28rem; }
.search .input { padding-left: 2.25rem; padding-right: 2.5rem; }
.search .icon { position: absolute; left: var(--s3); top: 50%; translate: 0 -50%; color: var(--ink-3); pointer-events: none; }
.search .clear { position: absolute; right: 0.125rem; top: 50%; translate: 0 -50%; min-height: 2rem; width: 2rem; }
.list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  max-height: 22rem;
  overflow-y: auto;
  border-top: 1px solid var(--line);
  overscroll-behavior: contain;
}
.item {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: var(--s3);
  align-items: center;
  padding: var(--s3) 0;
  border-bottom: 1px solid var(--line);
}
.text { display: grid; gap: 2px; min-width: 0; }
.skill { font-weight: 600; font-size: var(--text-sm); }
.area { font-weight: 400; color: var(--ink-3); margin-left: var(--s2); }
.statement-text { font-size: var(--text-sm); color: var(--ink-2); }
.none { color: var(--ink-2); }
@media (max-width: 30rem) {
  .item { grid-template-columns: 1fr; }
  .item .btn { justify-self: start; }
}
</style>
