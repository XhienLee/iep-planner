<script setup>
import { computed } from 'vue'
import { daysUntil, formatDate } from '../lib/format.js'

const props = defineProps({
  date: { type: String, default: null },
})

const days = computed(() => daysUntil(props.date))
const note = computed(() => {
  if (days.value === null) return ''
  if (days.value < 0) return 'Past due'
  if (days.value === 0) return 'Today'
  if (days.value <= 30) return `In ${days.value} ${days.value === 1 ? 'day' : 'days'}`
  return ''
})
</script>

<template>
  <span v-if="date" class="review">
    <span>{{ formatDate(date) }}</span>
    <span v-if="note" class="badge" :class="days < 0 ? 'badge-warn' : 'badge-accent'">{{ note }}</span>
  </span>
  <span v-else class="muted">Not set</span>
</template>

<style scoped>
.review {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--s2);
}
</style>
