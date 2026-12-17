import { computed, inject, reactive, ref, watch } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { api, ApiError } from './api.js'
import { applyOutbox, isOffline, queueProfile } from './offline.js'

export const LEARNER_KEY = Symbol('learner')

export const PROFILE_FIELDS = [
  'first_name', 'last_name', 'birth_date', 'grade_level', 'section', 'school_name', 'school_year',
  'needs', 'assessment_status', 'strengths', 'present_academic', 'present_functional', 'family_input',
  'iep_start', 'iep_end', 'review_date',
]

export function emptyProfile() {
  return Object.fromEntries(PROFILE_FIELDS.map((f) => [f, f === 'assessment_status' ? 'observed' : '']))
}

export function useLearner() {
  const ctx = inject(LEARNER_KEY)
  if (!ctx) throw new Error('useLearner() must be used inside the learner page')
  return ctx
}

export function profilePayload(source) {
  const out = {}
  for (const field of PROFILE_FIELDS) {
    const value = source[field] ?? ''
    out[field] = ['birth_date', 'iep_start', 'iep_end', 'review_date'].includes(field) && value === '' ? null : value
  }
  return out
}

export function useProfileForm(fields) {
  const { learner, setLearner } = useLearner()
  const form = reactive({})
  const errors = ref({})
  const message = ref('')
  const saving = ref(false)
  const savedAt = ref(null)
  const savedOffline = ref(false)

  function reset() {
    for (const f of fields) form[f] = learner.value?.[f] ?? ''
  }
  watch(() => learner.value?.id, reset, { immediate: true })

  const dirty = computed(() => fields.some((f) => (form[f] ?? '') !== (learner.value?.[f] ?? '')))

  async function save() {
    saving.value = true
    errors.value = {}
    message.value = ''
    savedOffline.value = false
    const payload = profilePayload({ ...learner.value, ...form })
    try {
      const data = await api.put(`/api/learners/${learner.value.id}`, payload)
      setLearner(applyOutbox(data.learner))
      reset()
      savedAt.value = Date.now()
    } catch (e) {
      if (isOffline(e)) {
        queueProfile(learner.value, payload)
        setLearner(applyOutbox(learner.value))
        reset()
        savedAt.value = Date.now()
        savedOffline.value = true
      } else if (e instanceof ApiError && Object.keys(e.fields).length) {
        errors.value = e.fields
        message.value = 'Some fields need fixing. Look for the notes in red.'
      } else {
        message.value = e.message
      }
    } finally {
      saving.value = false
    }
  }

  useLeaveGuard(dirty)

  return { form, errors, message, saving, savedAt, savedOffline, dirty, save, reset }
}

export function useLeaveGuard(dirty) {
  onBeforeRouteLeave(() => {
    if (!dirty.value) return true
    return window.confirm('You have changes that are not saved. Leave without saving?')
  })
}
