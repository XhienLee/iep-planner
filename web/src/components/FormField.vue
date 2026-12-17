<script setup>
import { computed, useId } from 'vue'

const props = defineProps({
  label: { type: String, required: true },
  name: { type: String, required: true },
  as: { type: String, default: 'input' }, // input | textarea | select
  type: { type: String, default: 'text' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  required: { type: Boolean, default: false },
  options: { type: Array, default: () => [] }, // for select: [{ value, label }]
  rows: { type: Number, default: 4 },
  maxlength: { type: Number, default: undefined },
  placeholder: { type: String, default: '' },
  autocomplete: { type: String, default: undefined },
  list: { type: String, default: undefined },
})

const model = defineModel({ type: [String, Number, null], default: '' })
const id = useId()
const hintId = computed(() => (props.hint ? `${id}-hint` : undefined))
const errorId = computed(() => (props.error ? `${id}-error` : undefined))
const describedBy = computed(() => [hintId.value, errorId.value].filter(Boolean).join(' ') || undefined)
</script>

<template>
  <div class="field">
    <label :for="id">
      {{ label }}<span v-if="required" class="req" aria-hidden="true"> *</span>
    </label>
    <textarea
      v-if="as === 'textarea'"
      :id="id"
      v-model="model"
      class="textarea"
      :name="name"
      :rows="rows"
      :maxlength="maxlength"
      :placeholder="placeholder"
      :required="required"
      :aria-invalid="error ? 'true' : undefined"
      :aria-describedby="describedBy"
    />
    <select
      v-else-if="as === 'select'"
      :id="id"
      v-model="model"
      class="select"
      :name="name"
      :required="required"
      :aria-invalid="error ? 'true' : undefined"
      :aria-describedby="describedBy"
    >
      <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
    </select>
    <input
      v-else
      :id="id"
      v-model="model"
      class="input"
      :name="name"
      :type="type"
      :maxlength="maxlength"
      :placeholder="placeholder"
      :autocomplete="autocomplete"
      :list="list"
      :required="required"
      :aria-invalid="error ? 'true' : undefined"
      :aria-describedby="describedBy"
    />
    <p v-if="hint" :id="hintId" class="hint">{{ hint }}</p>
    <p v-if="error" :id="errorId" class="error">{{ error }}</p>
  </div>
</template>

<style scoped>
.req { color: var(--danger); }
</style>
