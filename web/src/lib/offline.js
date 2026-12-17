import { reactive } from 'vue'
import { api, ApiError } from './api.js'
import { session, loadSession } from './session.js'

const PREFIX = 'iep-outbox:'

export const offline = reactive({
  online: typeof navigator === 'undefined' ? true : navigator.onLine,
  pending: 0,
  syncing: false,
  notes: [],
  syncedAt: 0,
})

let nextNote = 1

function key() {
  return session.teacher ? PREFIX + session.teacher.id : null
}

export function readOutbox() {
  const k = key()
  if (!k) return []
  try {
    const list = JSON.parse(localStorage.getItem(k) || '[]')
    return Array.isArray(list) ? list : []
  } catch {
    return []
  }
}

function writeOutbox(list) {
  const k = key()
  if (!k) return
  if (list.length) localStorage.setItem(k, JSON.stringify(list))
  else localStorage.removeItem(k)
  offline.pending = list.length
}

export function refreshPending() {
  offline.pending = readOutbox().length
}

function addNote(text, tone = 'info') {
  offline.notes.push({ id: nextNote++, text, tone })
}

export function dismissNote(id) {
  offline.notes = offline.notes.filter((n) => n.id !== id)
}

export function isOffline(error) {
  return error instanceof ApiError && error.status === 0
}

export function queueProfile(learner, payload) {
  const list = readOutbox().filter((e) => !(e.kind === 'profile' && e.learnerId === learner.id))
  list.push({
    kind: 'profile',
    learnerId: learner.id,
    name: `${learner.first_name} ${learner.last_name}`.trim(),
    body: payload,
    editedAt: new Date().toISOString(),
  })
  writeOutbox(list)
}

export function queueProgress(learner, goal, body) {
  const list = readOutbox()
  list.push({
    kind: 'progress',
    learnerId: learner.id,
    goalId: goal.id,
    localId: `local-${Date.now()}-${list.length}`,
    name: `${learner.first_name} ${learner.last_name}`.trim(),
    body: { ...body },
    editedAt: new Date().toISOString(),
  })
  writeOutbox(list)
}

export function dropQueuedProgress(localId) {
  writeOutbox(readOutbox().filter((e) => e.localId !== localId))
}

export function applyOutbox(learner) {
  if (!learner) return learner
  const waiting = readOutbox().filter((e) => e.learnerId === learner.id)
  if (!waiting.length) return learner

  const out = { ...learner, goals: learner.goals.map((g) => ({ ...g, progress: [...g.progress] })) }
  for (const entry of waiting) {
    if (entry.kind === 'profile') {
      Object.assign(out, entry.body)
      out.pendingProfile = true
    } else {
      const goal = out.goals.find((g) => g.id === entry.goalId)
      if (goal && !goal.progress.some((p) => p.id === entry.localId)) {
        goal.progress.push({ ...entry.body, id: entry.localId, pending: true })
      }
    }
  }
  return out
}

export async function sync() {
  if (offline.syncing || !session.teacher || !readOutbox().length) return
  offline.syncing = true
  let changed = false
  try {
    const teacherId = session.teacher.id
    await loadSession()
    if (!session.teacher || session.teacher.id !== teacherId) return

    for (const entry of readOutbox()) {
      try {
        if (entry.kind === 'profile') {
          await api.put(`/api/learners/${entry.learnerId}`, { ...entry.body, edited_at: entry.editedAt })
        } else {
          await api.post(`/api/goals/${entry.goalId}/progress`, entry.body)
        }
        changed = true
      } catch (e) {
        if (!(e instanceof ApiError) || e.status === 0 || e.status === 401 || e.status >= 500) break
        changed = true
        if (e.status === 409) {
          addNote(`${entry.name}'s profile was changed after your offline edit, so the newer change was kept. Your offline edit was not saved.`, 'warning')
        } else if (e.status === 404) {
          addNote(`A change you made offline for ${entry.name} could not be saved, because that learner or goal was deleted.`, 'warning')
        } else {
          const detail = Object.values(e.fields || {})[0] || e.message
          addNote(`A change you made offline for ${entry.name} could not be saved: ${detail}`, 'warning')
        }
      }
      writeOutbox(readOutbox().filter((x) => !sameEntry(x, entry)))
    }

    if (changed && !readOutbox().length) addNote('Your offline changes are saved.', 'success')
  } catch {
  } finally {
    offline.syncing = false
    if (changed) offline.syncedAt = Date.now()
  }
}

function sameEntry(a, b) {
  return a.kind === b.kind && a.learnerId === b.learnerId && a.editedAt === b.editedAt && a.localId === b.localId
}

export function clearDeviceData(teacherId) {
  localStorage.removeItem(PREFIX + teacherId)
  offline.pending = 0
  offline.notes = []
  if (typeof navigator !== 'undefined' && navigator.serviceWorker?.controller) {
    navigator.serviceWorker.controller.postMessage('clear-data')
  }
}

export function startOfflineSync() {
  window.addEventListener('online', () => {
    offline.online = true
    sync()
  })
  window.addEventListener('offline', () => {
    offline.online = false
  })
}

export function teacherChanged() {
  offline.notes = []
  refreshPending()
  if (offline.online) sync()
}
