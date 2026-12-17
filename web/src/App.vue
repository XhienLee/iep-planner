<script setup>
import { watch } from 'vue'
import { RouterView } from 'vue-router'
import AppHeader from './components/AppHeader.vue'
import OfflineBar from './components/OfflineBar.vue'
import { session } from './lib/session.js'
import { teacherChanged } from './lib/offline.js'

watch(() => session.teacher?.id, (id) => { if (id) teacherChanged() }, { immediate: true })
</script>

<template>
  <a class="skip-link" href="#main">Skip to content</a>
  <AppHeader v-if="session.teacher" />
  <OfflineBar v-if="session.teacher" />
  <main id="main" tabindex="-1">
    <RouterView />
  </main>
</template>

<style>
.skip-link {
  position: absolute;
  left: var(--s4);
  top: -3rem;
  z-index: 20;
  padding: var(--s2) var(--s3);
  border-radius: var(--radius);
  background: var(--ink);
  color: var(--on-accent);
}
.skip-link:focus { top: var(--s2); }
main:focus { outline: none; }
</style>
