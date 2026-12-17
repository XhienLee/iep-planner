<script setup>
import ProfileInfoFields from '../../components/ProfileInfoFields.vue'
import SaveBar from '../../components/SaveBar.vue'
import { useProfileForm } from '../../lib/learner.js'

const { form, errors, message, saving, savedAt, savedOffline, dirty, save, reset } = useProfileForm([
  'first_name', 'last_name', 'birth_date', 'grade_level', 'section', 'school_name',
  'needs', 'assessment_status', 'school_year', 'iep_start', 'iep_end', 'review_date',
])
</script>

<template>
  <form novalidate @submit.prevent="save">
    <div class="part-head">
      <h2>Learner information</h2>
      <p>Who the plan is for and when it runs. This is the first box on the printed IEP.</p>
    </div>
    <ProfileInfoFields :form="form" :errors="errors" />
    <SaveBar :saving="saving" :dirty="dirty" :saved-at="savedAt" :offline="savedOffline" :message="message" @reset="reset" />
  </form>
</template>
