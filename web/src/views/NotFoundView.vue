<script setup>
import { RouterLink } from 'vue-router'
</script>

<template>
  <div class="page">
    <h1>This page doesn't exist</h1>
    <p class="muted" style="margin: var(--s3) 0 var(--s5)">The link may be old, or the learner was removed.</p>
    <RouterLink class="btn btn-primary" :to="{ name: 'learners' }">Go to your learners</RouterLink>
  </div>
</template>
