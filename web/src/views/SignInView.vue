<script setup>
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { FlaskConical, Lock } from '@lucide/vue'
import BrandMark from '../components/BrandMark.vue'
import FormField from '../components/FormField.vue'
import { session, signIn, register, tryDemo } from '../lib/session.js'
import { ApiError } from '../lib/api.js'
import { LEARNER_PARTS } from '../router.js'

const route = useRoute()
const router = useRouter()

const mode = ref('signin')
const form = reactive({ name: '', school: '', email: '', password: '' })
const errors = ref({})
const message = ref(route.query.ended ? 'Your session ended. Sign in again to keep working.' : '')
const busy = ref('')

const partNotes = {
  'learner-info': 'Grade, school year, needs and plan dates',
  'learner-levels': 'Strengths, academic and functional performance',
  'learner-goals': 'Annual goals broken into short-term steps',
  'learner-supports': 'Accommodations, modifications and services',
  'learner-progress': 'Ratings and notes on each goal over the term',
  'learner-team': 'Who wrote the plan, with lines to sign by hand',
}

const isRegister = computed(() => mode.value === 'register')

function switchMode(next) {
  mode.value = next
  errors.value = {}
  message.value = ''
}

function goNext() {
  const next = typeof route.query.next === 'string' && route.query.next.startsWith('/') ? route.query.next : '/learners'
  router.replace(next)
}

async function submit() {
  errors.value = {}
  message.value = ''
  busy.value = 'form'
  try {
    if (isRegister.value) {
      await register({ ...form })
    } else {
      await signIn(form.email, form.password)
    }
    goNext()
  } catch (e) {
    if (e instanceof ApiError) {
      errors.value = e.fields
      if (!Object.keys(e.fields).length) message.value = e.message
    } else {
      message.value = 'Something went wrong. Try again in a moment.'
    }
  } finally {
    busy.value = ''
  }
}

async function demo() {
  message.value = ''
  busy.value = 'demo'
  try {
    await tryDemo()
    router.replace('/learners')
  } catch (e) {
    message.value = e instanceof ApiError ? e.message : 'The demo is not available right now.'
  } finally {
    busy.value = ''
  }
}
</script>

<template>
  <div class="signin">
    <section class="intro" aria-labelledby="intro-title">
      <div class="brand">
        <BrandMark />
        <span>IEP Planner</span>
      </div>
      <h1 id="intro-title">Write the IEP in the order it prints.</h1>
      <p class="lede">
        For class advisers who write plans for learners with special needs, often without a SPED teacher close by.
        Fill in each part, rate progress on every goal through the term, and print a clean copy for the team meeting.
      </p>
      <ol class="parts">
        <li v-for="part in LEARNER_PARTS" :key="part.name">
          <span class="num">{{ part.number }}</span>
          <span>
            <span class="part-name">{{ part.label }}</span>
            <span class="part-note">{{ partNotes[part.name] }}</span>
          </span>
        </li>
      </ol>
    </section>

    <section class="panel" aria-labelledby="form-title">
      <div v-if="session.allowRegistration" class="switch" role="tablist" aria-label="Sign in or create an account">
        <button type="button" role="tab" :aria-selected="!isRegister" @click="switchMode('signin')">Sign in</button>
        <button type="button" role="tab" :aria-selected="isRegister" @click="switchMode('register')">Create account</button>
      </div>
      <h2 id="form-title" class="visually-hidden">{{ isRegister ? 'Create an account' : 'Sign in' }}</h2>

      <form class="form" novalidate @submit.prevent="submit">
        <p v-if="message" class="form-error" role="alert">{{ message }}</p>
        <template v-if="isRegister">
          <FormField v-model="form.name" label="Your name" name="name" autocomplete="name" :error="errors.name" required />
          <FormField v-model="form.school" label="School" name="school" autocomplete="organization" hint="Shown on printed plans. You can leave it blank." :error="errors.school" />
        </template>
        <FormField v-model="form.email" label="Email" name="email" type="email" autocomplete="email" :error="errors.email" required />
        <FormField
          v-model="form.password"
          label="Password"
          name="password"
          type="password"
          :autocomplete="isRegister ? 'new-password' : 'current-password'"
          :hint="isRegister ? 'At least 10 characters.' : ''"
          :error="errors.password"
          required
        />
        <button class="btn btn-primary submit" type="submit" :disabled="!!busy" :aria-busy="busy === 'form'">
          {{ busy === 'form' ? 'Please wait…' : isRegister ? 'Create account' : 'Sign in' }}
        </button>
      </form>

      <div v-if="session.demoLogin" class="demo">
        <p class="or"><span>or</span></p>
        <button class="btn demo-btn" type="button" :disabled="!!busy" :aria-busy="busy === 'demo'" @click="demo">
          <FlaskConical :size="18" aria-hidden="true" />
          {{ busy === 'demo' ? 'Opening the demo…' : 'Try it with sample learners' }}
        </button>
        <p class="hint">Opens a shared demo account with three made-up learners. Don't type real learner details there.</p>
      </div>

      <p class="privacy">
        <Lock :size="16" aria-hidden="true" />
        Each teacher sees only the learners they added.
      </p>
    </section>
  </div>
</template>

<style scoped>
.signin {
  width: min(100% - 2 * var(--s4), 66rem);
  margin: 0 auto;
  padding: var(--s7) 0;
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 26rem);
  gap: var(--s7);
  align-items: start;
  min-height: 100dvh;
  align-content: center;
}
.brand {
  display: inline-flex;
  align-items: center;
  gap: var(--s2);
  font-weight: 700;
  margin-bottom: var(--s6);
}
.intro h1 {
  font-size: 2.25rem;
  letter-spacing: -0.02em;
  max-width: 16ch;
}
.lede {
  margin-top: var(--s4);
  max-width: 54ch;
  color: var(--ink-2);
  font-size: var(--text-lg);
  line-height: 1.55;
}
.parts {
  list-style: none;
  margin: var(--s6) 0 0;
  padding: 0;
  display: grid;
  gap: 0;
  max-width: 34rem;
  border-top: 1px solid var(--line);
}
.parts li {
  display: grid;
  grid-template-columns: 2rem 1fr;
  gap: var(--s3);
  padding: var(--s3) 0;
  border-bottom: 1px solid var(--line);
}
.num {
  font-weight: 700;
  color: var(--accent);
}
.part-name {
  display: block;
  font-weight: 600;
}
.part-note {
  display: block;
  font-size: var(--text-sm);
  color: var(--ink-3);
}

.panel {
  padding: var(--s5);
  border: 1px solid var(--line);
  border-radius: var(--radius-lg);
  background: var(--surface);
}
.switch {
  display: grid;
  grid-template-columns: 1fr 1fr;
  padding: 3px;
  margin-bottom: var(--s5);
  border-radius: var(--radius);
  background: var(--panel);
}
.switch button {
  min-height: 2.25rem;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--ink-2);
  font: inherit;
  font-size: var(--text-sm);
  font-weight: 600;
  cursor: pointer;
  transition: background-color var(--fast) var(--ease), color var(--fast) var(--ease);
}
.switch button:hover { color: var(--ink); }
.switch button[aria-selected='true'] {
  background: var(--surface);
  color: var(--ink);
  box-shadow: 0 1px 2px rgb(20 32 27 / 0.12);
}
.form {
  display: grid;
  gap: var(--s4);
}
.submit { width: 100%; min-height: 2.75rem; font-size: var(--text-md); }

.or {
  display: flex;
  align-items: center;
  gap: var(--s3);
  margin: var(--s5) 0 var(--s4);
  color: var(--ink-3);
  font-size: var(--text-sm);
}
.or::before,
.or::after {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--line);
}
.demo-btn { width: 100%; min-height: 2.75rem; font-size: var(--text-md); }
.hint {
  margin-top: var(--s2);
  font-size: var(--text-xs);
  color: var(--ink-3);
}
.privacy {
  display: flex;
  align-items: center;
  gap: var(--s2);
  margin-top: var(--s5);
  padding-top: var(--s4);
  border-top: 1px solid var(--line);
  font-size: var(--text-sm);
  color: var(--ink-2);
}

@media (max-width: 52rem) {
  .signin {
    grid-template-columns: 1fr;
    gap: var(--s6);
    padding: var(--s5) 0 var(--s7);
    align-content: start;
  }
  .brand { margin-bottom: var(--s4); }
  .intro h1 { font-size: var(--text-2xl); }
  .lede { font-size: var(--text-md); }
  .parts { display: none; }
}
</style>
