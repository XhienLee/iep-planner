<script setup>
import FormField from '../../components/FormField.vue'
import SaveBar from '../../components/SaveBar.vue'
import { useProfileForm } from '../../lib/learner.js'

const { form, errors, message, saving, savedAt, savedOffline, dirty, save, reset } = useProfileForm([
  'strengths', 'present_academic', 'present_functional', 'family_input',
])
</script>

<template>
  <form novalidate @submit.prevent="save">
    <div class="part-head">
      <h2>Present levels of performance</h2>
      <p>What the learner can do now. Goals start from here, so write what you have seen, with numbers where you can.</p>
    </div>
    <div class="stack">
      <FormField
        v-model="form.strengths"
        as="textarea"
        label="Strengths and interests"
        name="strengths"
        hint="What they do well and enjoy. Teams use these to plan lessons that work."
        :error="errors.strengths"
        :maxlength="2000"
      />
      <FormField
        v-model="form.present_academic"
        as="textarea"
        :rows="5"
        label="Academic performance"
        name="present_academic"
        hint="Reading, writing and math. For example: reads 8 of 20 CVC words; adds numbers up to 10 with counters."
        :error="errors.present_academic"
        :maxlength="3000"
      />
      <FormField
        v-model="form.present_functional"
        as="textarea"
        :rows="5"
        label="Functional performance"
        name="present_functional"
        hint="Communication, behavior, social skills and daily living. For example: stays seated for about 4 minutes."
        :error="errors.present_functional"
        :maxlength="3000"
      />
      <FormField
        v-model="form.family_input"
        as="textarea"
        :rows="3"
        label="Input from the family"
        name="family_input"
        hint="What the parent or guardian hopes for and what they see at home."
        :error="errors.family_input"
        :maxlength="2000"
      />
    </div>
    <SaveBar :saving="saving" :dirty="dirty" :saved-at="savedAt" :offline="savedOffline" :message="message" @reset="reset" />
  </form>
</template>

<style scoped>
.stack { display: grid; gap: var(--s5); max-width: 46rem; }
</style>
