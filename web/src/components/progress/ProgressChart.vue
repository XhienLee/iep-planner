<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { parseDate, formatShortDate } from '../../lib/format.js'

const props = defineProps({
  entries: { type: Array, required: true }, // [{ entry_date, rating, note }]
  ratings: { type: Array, required: true }, // [{ value, label }]
  title: { type: String, required: true },
})

const figure = ref(null)
const width = ref(640)
let observer = null
onMounted(() => {
  if (typeof ResizeObserver === 'undefined' || !figure.value) return
  observer = new ResizeObserver(([entry]) => {
    width.value = Math.max(280, Math.round(entry.contentRect.width))
  })
  observer.observe(figure.value)
})
onBeforeUnmount(() => observer?.disconnect())

const H = 220
const pad = { top: 14, right: 18, bottom: 30, left: 96 }
const W = computed(() => width.value)
const innerW = computed(() => W.value - pad.left - pad.right)
const innerH = H - pad.top - pad.bottom

const sorted = computed(() =>
  [...props.entries].sort((a, b) => a.entry_date.localeCompare(b.entry_date) || (a.pending ? Infinity : a.id) - (b.pending ? Infinity : b.id)),
)

const domain = computed(() => {
  const times = sorted.value.map((e) => parseDate(e.entry_date).getTime())
  let min = Math.min(...times)
  let max = Math.max(...times)
  if (min === max) {
    min -= 7 * 864e5
    max += 7 * 864e5
  }
  return [min, max]
})

const x = (date) => {
  const [min, max] = domain.value
  return pad.left + ((parseDate(date).getTime() - min) / (max - min)) * innerW.value
}
const y = (rating) => pad.top + innerH - (rating / 4) * innerH

const points = computed(() => sorted.value.map((e) => ({ ...e, cx: x(e.entry_date), cy: y(e.rating) })))
const path = computed(() => points.value.map((p, i) => `${i ? 'L' : 'M'}${p.cx.toFixed(1)},${p.cy.toFixed(1)}`).join(' '))

const ticks = computed(() => {
  const [min, max] = domain.value
  const count = W.value < 420 ? 2 : 4
  return Array.from({ length: count + 1 }, (_, i) => {
    const t = new Date(min + ((max - min) * i) / count)
    const iso = `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`
    return { x: pad.left + (innerW.value * i) / count, label: formatShortDate(iso), anchor: i === 0 ? 'start' : i === count ? 'end' : 'middle' }
  })
})

const active = ref(null)
const tip = computed(() => {
  if (active.value === null) return null
  const p = points.value[active.value]
  if (!p) return null
  return {
    left: `${(p.cx / W.value) * 100}%`,
    top: `${(p.cy / H) * 100}%`,
    flip: p.cx > W.value * 0.6,
    date: formatShortDate(p.entry_date),
    label: props.ratings.find((r) => r.value === p.rating)?.label ?? p.rating,
    note: p.note,
  }
})

const summary = computed(() => {
  const list = sorted.value
  if (!list.length) return ''
  const first = list[0]
  const last = list[list.length - 1]
  const name = (v) => props.ratings.find((r) => r.value === v)?.label ?? v
  return `${props.title}: ${list.length} checks, from ${name(first.rating)} on ${formatShortDate(first.entry_date)} to ${name(last.rating)} on ${formatShortDate(last.entry_date)}.`
})
</script>

<template>
  <figure ref="figure" class="chart" @mouseleave="active = null">
    <svg :viewBox="`0 0 ${W} ${H}`" role="img" :aria-label="summary" preserveAspectRatio="xMinYMin meet">
      <g class="grid">
        <g v-for="r in ratings" :key="r.value">
          <line :x1="pad.left" :x2="W - pad.right" :y1="y(r.value)" :y2="y(r.value)" />
          <text :x="pad.left - 10" :y="y(r.value)" dy="0.35em" text-anchor="end">{{ r.label }}</text>
        </g>
      </g>
      <g class="axis">
        <text v-for="t in ticks" :key="t.x" :x="t.x" :y="H - 8" :text-anchor="t.anchor">{{ t.label }}</text>
      </g>
      <path v-if="points.length > 1" class="line" :d="path" />
      <g class="points">
        <circle
          v-for="(p, i) in points"
          :key="p.id"
          :cx="p.cx"
          :cy="p.cy"
          :r="active === i ? 6 : 4.5"
          :class="{ last: i === points.length - 1 }"
        />
      </g>
      <g class="hits">
        <rect
          v-for="(p, i) in points"
          :key="`hit-${p.id}`"
          :x="p.cx - 14"
          :y="pad.top - 8"
          width="28"
          :height="innerH + 16"
          tabindex="0"
          :aria-label="`${formatShortDate(p.entry_date)}: ${ratings.find((r) => r.value === p.rating)?.label}`"
          @mouseenter="active = i"
          @focus="active = i"
          @blur="active = null"
        />
      </g>
    </svg>
    <div v-if="tip" class="tip" :class="{ flip: tip.flip }" :style="{ left: tip.left, top: tip.top }" aria-hidden="true">
      <p class="tip-date">{{ tip.date }}</p>
      <p class="tip-value">{{ tip.label }}</p>
      <p v-if="tip.note" class="tip-note">{{ tip.note }}</p>
    </div>
  </figure>
</template>

<style scoped>
.chart { position: relative; margin: 0; }
svg { display: block; width: 100%; height: auto; overflow: visible; }
.grid line { stroke: var(--line); stroke-width: 1; }
.grid text, .axis text { fill: var(--ink-3); font-size: 12px; font-variant-numeric: tabular-nums; }
.line { fill: none; stroke: var(--accent); stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; }
.points circle { fill: var(--accent); stroke: var(--surface); stroke-width: 2; transition: r var(--fast) var(--ease); }
.hits rect { fill: transparent; cursor: default; outline: none; }
.hits rect:focus-visible { fill: rgb(28 107 74 / 0.08); }
.tip {
  position: absolute;
  transform: translate(12px, -50%);
  min-width: 9rem;
  max-width: 16rem;
  padding: var(--s2) var(--s3);
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  box-shadow: var(--shadow-pop);
  pointer-events: none;
  font-size: var(--text-sm);
}
.tip.flip { transform: translate(calc(-100% - 12px), -50%); }
.tip-date { color: var(--ink-3); font-size: var(--text-xs); }
.tip-value { font-weight: 600; color: var(--ink); }
.tip-note { color: var(--ink-2); margin-top: var(--s1); }
</style>
