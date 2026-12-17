<script setup>
import { ref, watch, onBeforeUnmount } from 'vue'
import { Check } from '@lucide/vue'

const props = defineProps({
  saving: { type: Boolean, default: false },
  dirty: { type: Boolean, default: false },
  savedAt: { type: Number, default: null },
  label: { type: String, default: 'Save' },
  message: { type: String, default: '' },
  offline: { type: Boolean, default: false },
})
defineEmits(['reset'])

const showSaved = ref(false)
let timer = null
watch(() => props.savedAt, (value) => {
  if (!value) return
  showSaved.value = true
  clearTimeout(timer)
  timer = setTimeout(() => { showSaved.value = false }, 4000)
})
watch(() => props.dirty, (value) => { if (value) showSaved.value = false })
onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div class="save-bar">
    <p v-if="message" class="error" role="alert">{{ message }}</p>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit" :disabled="saving || !dirty" :aria-busy="saving">
        {{ saving ? 'Saving…' : label }}
      </button>
      <button v-if="dirty && !saving" class="btn btn-quiet" type="button" @click="$emit('reset')">Undo changes</button>
      <span class="status" aria-live="polite">
        <span v-if="showSaved && !dirty && offline" class="saved-note"><Check :size="16" aria-hidden="true" /> Saved on this device. It syncs when you're back online.</span>
        <span v-else-if="showSaved && !dirty" class="saved-note"><Check :size="16" aria-hidden="true" /> Saved</span>
        <span v-else-if="dirty" class="muted small">Not saved yet</span>
      </span>
    </div>
  </div>
</template>

<style scoped>
.save-bar {
  position: sticky;
  bottom: 0;
  z-index: 5;
  margin-top: var(--s5);
  padding: var(--s3) 0;
  background: var(--surface);
  border-top: 1px solid var(--line);
}
.error {
  margin-bottom: var(--s2);
  font-size: var(--text-sm);
  color: var(--danger);
}
.status { min-height: 1.5rem; display: inline-flex; align-items: center; }
</style>
