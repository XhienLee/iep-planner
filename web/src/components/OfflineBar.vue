<script setup>
import { CloudOff, RefreshCw, X } from '@lucide/vue'
import { offline, dismissNote, sync } from '../lib/offline.js'

function changes(n) {
  return n === 1 ? '1 change' : `${n} changes`
}
</script>

<template>
  <div class="offline-bar">
    <div v-if="!offline.online" class="bar offline" role="status">
      <CloudOff :size="18" aria-hidden="true" />
      <p>
        <strong>You're offline.</strong>
        Learner details, present levels and progress checks are saved on this device and sync when you're back.
        Goals, supports and the team need a connection.
        <span v-if="offline.pending" class="tnum">{{ changes(offline.pending) }} waiting to sync.</span>
      </p>
    </div>
    <div v-else-if="offline.pending" class="bar waiting" role="status">
      <RefreshCw :size="18" aria-hidden="true" :class="{ spin: offline.syncing }" />
      <p>
        <span class="tnum">{{ changes(offline.pending) }}</span> from offline
        {{ offline.syncing ? 'syncing now.' : 'waiting to sync.' }}
      </p>
      <button v-if="!offline.syncing" class="btn btn-quiet btn-small" type="button" @click="sync()">Sync now</button>
    </div>
    <div
      v-for="note in offline.notes"
      :key="note.id"
      class="bar note"
      :class="note.tone"
      :role="note.tone === 'warning' ? 'alert' : 'status'"
    >
      <p>{{ note.text }}</p>
      <button class="btn btn-icon btn-quiet" type="button" aria-label="Dismiss this note" @click="dismissNote(note.id)">
        <X :size="16" aria-hidden="true" />
      </button>
    </div>
  </div>
</template>

<style scoped>
.offline-bar { display: grid; }
.bar {
  display: flex;
  align-items: center;
  gap: var(--s3);
  padding: var(--s2) max(var(--s4), (100% - 72rem) / 2);
  font-size: var(--text-sm);
  border-bottom: 1px solid var(--line);
}
.bar p { margin: 0; flex: 1; }
.offline { background: var(--ground); color: var(--ink-2); }
.waiting { background: var(--surface); color: var(--ink-2); }
.note.success { background: var(--accent-softer); color: var(--accent-ink); }
.note.warning { background: var(--warn-soft); color: var(--warn); }
.spin { animation: spin 1.2s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) { .spin { animation: none; } }
</style>
