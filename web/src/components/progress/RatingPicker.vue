<script setup>
import { useId } from 'vue'

defineProps({
  ratings: { type: Array, required: true },
  label: { type: String, default: 'How did it go?' },
})
const model = defineModel({ type: Number, default: null })
const name = useId()
</script>

<template>
  <fieldset class="picker">
    <legend>{{ label }}</legend>
    <div class="options">
      <label v-for="r in ratings" :key="r.value" class="option" :class="{ on: model === r.value }">
        <input v-model="model" type="radio" :name="name" :value="r.value" />
        <span class="dots" aria-hidden="true">
          <i v-for="n in 4" :key="n" :class="{ fill: n <= r.value }" />
        </span>
        <span>{{ r.label }}</span>
      </label>
    </div>
  </fieldset>
</template>

<style scoped>
.picker { border: 0; padding: 0; margin: 0; min-width: 0; }
legend { font-size: var(--text-sm); font-weight: 600; color: var(--ink-2); padding: 0; margin-bottom: var(--s2); }
.options { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); border: 1px solid var(--line-strong); border-radius: var(--radius); overflow: hidden; }
.option {
  position: relative;
  display: grid;
  justify-items: center;
  gap: var(--s1);
  padding: var(--s2) var(--s1);
  font-size: var(--text-xs);
  text-align: center;
  color: var(--ink-2);
  background: var(--surface);
  border-left: 1px solid var(--line);
  cursor: pointer;
  transition: background var(--fast) var(--ease), color var(--fast) var(--ease);
}
.option:first-child { border-left: 0; }
.option:hover { background: var(--ground); }
.option.on { background: var(--accent); color: var(--on-accent); }
.option input { position: absolute; opacity: 0; inset: 0; margin: 0; cursor: pointer; }
.option:has(input:focus-visible) { outline: 3px solid var(--focus-ring); outline-offset: -3px; }
.dots { display: flex; gap: 3px; }
.dots i { width: 6px; height: 6px; border-radius: 50%; border: 1px solid currentColor; opacity: 0.7; }
.dots i.fill { background: currentColor; opacity: 1; }
@media (max-width: 30rem) {
  .options { grid-template-columns: 1fr; }
  .option { grid-template-columns: auto 1fr; justify-items: start; text-align: left; border-left: 0; border-top: 1px solid var(--line); }
  .option:first-child { border-top: 0; }
}
</style>
