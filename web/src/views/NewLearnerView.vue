<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { ArrowLeft } from '@lucide/vue'
import ProfileInfoFields from '../components/ProfileInfoFields.vue'
import { api, ApiError } from '../lib/api.js'
import { loadCatalog } from '../lib/catalog.js'
import { emptyProfile, profilePayload } from '../lib/learner.js'

const router = useRouter()
const form = reactive(emptyProfile())
const errors = ref({})
const message = ref('')
const saving = ref(false)

onMounted(loadCatalog)

async function save() {
  saving.value = true
  errors.value = {}
  message.value = ''
  try {
    const data = await api.post('/api/learners', profilePayload(form))
    router.push({ name: 'learner-levels', params: { id: data.learner.id } })
  } catch (e) {
    if (e instanceof ApiError && Object.keys(e.fields).length) {
      errors.value = e.fields
      message.value = 'Some fields need fixing. Look for the notes in red.'
    } else {
      message.value = e.message
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="page narrow">
    <RouterLink class="back" :to="{ name: 'learners' }">
      <ArrowLeft :size="16" aria-hidden="true" /> Your learners
    </RouterLink>
    <h1>Add a learner</h1>
    <p class="muted intro">
      Start with the basics. Present levels, goals, supports and the team come next, one part at a time.
      Write only what the plan needs.
    </p>

    <form class="sheet" novalidate @submit.prevent="save">
      <ProfileInfoFields :form="form" :errors="errors" />
      <p v-if="message" class="form-error" role="alert">{{ message }}</p>
      <div class="form-actions actions">
        <button class="btn btn-primary" type="submit" :disabled="saving" :aria-busy="saving">
          {{ saving ? 'Saving…' : 'Save and continue' }}
        </button>
        <RouterLink class="btn btn-quiet" :to="{ name: 'learners' }">Cancel</RouterLink>
      </div>
    </form>
  </div>
</template>

<style scoped>
.narrow { max-width: 52rem; }
.back {
  display: inline-flex;
  align-items: center;
  gap: var(--s1);
  margin-bottom: var(--s3);
  font-size: var(--text-sm);
  color: var(--ink-2);
  text-decoration: none;
}
.back:hover { color: var(--ink); text-decoration: underline; }
.intro { margin-top: var(--s2); max-width: 60ch; }
.sheet {
  margin-top: var(--s5);
  padding: var(--s5);
  border: 1px solid var(--line);
  border-radius: var(--radius-lg);
  background: var(--surface);
}
.form-error { margin-top: var(--s5); }
.actions { margin-top: var(--s5); }
</style>
