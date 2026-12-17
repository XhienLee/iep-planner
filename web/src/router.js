import { createRouter, createWebHistory } from 'vue-router'
import { session, loadSession } from './lib/session.js'

export const LEARNER_PARTS = [
  { name: 'learner-info', path: 'info', number: 1, label: 'Learner information' },
  { name: 'learner-levels', path: 'levels', number: 2, label: 'Present levels' },
  { name: 'learner-goals', path: 'goals', number: 3, label: 'Goals and steps' },
  { name: 'learner-supports', path: 'supports', number: 4, label: 'Supports' },
  { name: 'learner-progress', path: 'progress', number: 5, label: 'Progress' },
  { name: 'learner-team', path: 'team', number: 6, label: 'Team' },
]

const partComponents = {
  'learner-info': () => import('./views/parts/InfoPart.vue'),
  'learner-levels': () => import('./views/parts/LevelsPart.vue'),
  'learner-goals': () => import('./views/parts/GoalsPart.vue'),
  'learner-supports': () => import('./views/parts/SupportsPart.vue'),
  'learner-progress': () => import('./views/parts/ProgressPart.vue'),
  'learner-team': () => import('./views/parts/TeamPart.vue'),
}

export const pageLoaders = [
  ...Object.values(partComponents),
  () => import('./views/SignInView.vue'),
  () => import('./views/LearnersView.vue'),
  () => import('./views/NewLearnerView.vue'),
  () => import('./views/LearnerView.vue'),
]

export const routes = [
  { path: '/', redirect: { name: 'learners' } },
  { path: '/signin', name: 'signin', component: () => import('./views/SignInView.vue'), meta: { guest: true, title: 'Sign in' } },
  { path: '/learners', name: 'learners', component: () => import('./views/LearnersView.vue'), meta: { title: 'Your learners' } },
  { path: '/learners/new', name: 'learner-new', component: () => import('./views/NewLearnerView.vue'), meta: { title: 'Add a learner' } },
  {
    path: '/learners/:id(\\d+)',
    component: () => import('./views/LearnerView.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    children: [
      { path: '', redirect: { name: 'learner-info' } },
      ...LEARNER_PARTS.map((part) => ({
        path: part.path,
        name: part.name,
        component: partComponents[part.name],
        meta: { part },
      })),
    ],
  },
  { path: '/:rest(.*)*', name: 'not-found', component: () => import('./views/NotFoundView.vue'), meta: { title: 'Page not found', public: true } },
]

export const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from) {
    if (to.params.id && to.params.id === from.params.id) return false
    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  if (!session.ready) {
    try {
      await loadSession()
    } catch {
      session.ready = true
    }
  }
  if (to.meta.public) return true
  if (to.meta.guest) return session.teacher ? { name: 'learners' } : true
  if (!session.teacher) return { name: 'signin', query: to.fullPath !== '/learners' ? { next: to.fullPath } : {} }
  return true
})

router.afterEach((to) => {
  const title = to.meta.title || to.meta.part?.label
  document.title = title ? `${title} · IEP Planner` : 'IEP Planner'
})
