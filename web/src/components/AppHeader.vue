<script setup>
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { Download, LogOut } from '@lucide/vue'
import BrandMark from './BrandMark.vue'
import { session, signOut } from '../lib/session.js'
import { offline, clearDeviceData, isOffline } from '../lib/offline.js'
import { install, promptInstall } from '../lib/install.js'

const router = useRouter()
const busy = ref(false)
const problem = ref('')

async function onSignOut() {
  problem.value = ''
  if (offline.pending) {
    const n = offline.pending === 1 ? '1 change' : `${offline.pending} changes`
    if (!window.confirm(`${n} you made offline haven't synced yet. Signing out removes them from this device. Sign out anyway?`)) return
  }
  busy.value = true
  const teacherId = session.teacher.id
  try {
    await signOut()
    clearDeviceData(teacherId)
    router.push({ name: 'signin' })
  } catch (e) {
    problem.value = isOffline(e) ? 'You need a connection to sign out.' : e.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <header class="app-header">
    <div class="bar">
      <RouterLink :to="{ name: 'learners' }" class="brand">
        <BrandMark />
        <span>IEP Planner</span>
      </RouterLink>
      <div class="who">
        <span class="who-text">
          <span class="who-name">{{ session.teacher.name }}</span>
          <span v-if="session.teacher.school" class="who-school">{{ session.teacher.school }}</span>
        </span>
        <button v-if="install.canInstall" class="btn btn-quiet btn-small" type="button" @click="promptInstall">
          <Download :size="16" aria-hidden="true" />
          Install app
        </button>
        <button class="btn btn-quiet btn-small" type="button" :aria-busy="busy" :disabled="busy" @click="onSignOut">
          <LogOut :size="16" aria-hidden="true" />
          Sign out
        </button>
      </div>
    </div>
    <p v-if="problem" class="problem form-error" role="alert">{{ problem }}</p>
  </header>
</template>

<style scoped>
.app-header {
  background: var(--surface);
  border-bottom: 1px solid var(--line);
}
.bar {
  width: min(100% - 2 * var(--s4), 72rem);
  margin: 0 auto;
  min-height: 3.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--s4);
}
.brand {
  display: inline-flex;
  align-items: center;
  gap: var(--s2);
  color: var(--ink);
  font-weight: 700;
  text-decoration: none;
}
.who {
  display: flex;
  align-items: center;
  gap: var(--s3);
  min-width: 0;
}
.who-text {
  display: grid;
  text-align: right;
  line-height: 1.25;
  min-width: 0;
}
.who-name {
  font-size: var(--text-sm);
  font-weight: 600;
}
.who-school {
  font-size: var(--text-xs);
  color: var(--ink-3);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.problem {
  width: min(100% - 2 * var(--s4), 72rem);
  margin: 0 auto var(--s2);
  text-align: right;
}
@media (max-width: 30rem) {
  .who-text { display: none; }
}
</style>
