<script setup>
import FormField from './FormField.vue'
import { catalog } from '../lib/catalog.js'

defineProps({
  form: { type: Object, required: true },
  errors: { type: Object, default: () => ({}) },
})
</script>

<template>
  <fieldset class="group">
    <legend>The learner</legend>
    <div class="form-grid">
      <FormField v-model="form.first_name" label="First name" name="first_name" :error="errors.first_name" required :maxlength="80" />
      <FormField v-model="form.last_name" label="Last name" name="last_name" :error="errors.last_name" required :maxlength="80" />
      <FormField v-model="form.birth_date" label="Birth date" name="birth_date" type="date" :error="errors.birth_date" />
      <FormField v-model="form.grade_level" label="Grade level" name="grade_level" placeholder="Grade 3" :error="errors.grade_level" required :maxlength="40" />
      <FormField v-model="form.section" label="Section" name="section" :error="errors.section" :maxlength="60" />
      <FormField v-model="form.school_name" label="School" name="school_name" hint="Leave blank to use the school on your account." :error="errors.school_name" :maxlength="160" />
    </div>
  </fieldset>

  <fieldset class="group">
    <legend>Needs</legend>
    <div class="form-grid">
      <FormField
        v-model="form.needs"
        class="span-all"
        as="textarea"
        :rows="3"
        label="Disability or learning needs"
        name="needs"
        hint="Describe what you see in class. A diagnosis isn't needed to write a plan."
        :error="errors.needs"
        required
        :maxlength="600"
      />
      <FormField
        v-model="form.assessment_status"
        as="select"
        label="Assessment"
        name="assessment_status"
        :options="catalog?.assessmentStatuses ?? []"
        :error="errors.assessment_status"
      />
    </div>
  </fieldset>

  <fieldset class="group">
    <legend>Plan dates</legend>
    <div class="form-grid">
      <FormField v-model="form.school_year" label="School year" name="school_year" placeholder="2026-2027" :error="errors.school_year" :maxlength="20" />
      <FormField v-model="form.iep_start" label="Plan starts" name="iep_start" type="date" :error="errors.iep_start" />
      <FormField v-model="form.iep_end" label="Plan ends" name="iep_end" type="date" :error="errors.iep_end" />
      <FormField v-model="form.review_date" label="Next review" name="review_date" type="date" hint="When the team meets to look at progress." :error="errors.review_date" />
    </div>
  </fieldset>
</template>

<style scoped>
.group {
  margin: 0;
  padding: 0;
  border: 0;
  min-width: 0;
}
.group + .group {
  margin-top: var(--s6);
  padding-top: var(--s5);
  border-top: 1px solid var(--line);
}
legend {
  padding: 0;
  margin-bottom: var(--s4);
  font-size: var(--text-lg);
  font-weight: 700;
}
</style>
