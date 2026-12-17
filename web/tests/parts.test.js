import { describe, expect, it, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { shallowRef } from 'vue'
import { LEARNER_KEY } from '../src/lib/learner.js'
import { catalog } from '../src/lib/catalog.js'

vi.mock('vue-router', () => ({ onBeforeRouteLeave: () => {}, RouterLink: { template: '<a><slot /></a>' } }))
const put = vi.fn()
const post = vi.fn()
vi.mock('../src/lib/api.js', async (importOriginal) => {
  const real = await importOriginal()
  return { ...real, api: { get: vi.fn(), post: (...a) => post(...a), put: (...a) => put(...a), del: vi.fn() } }
})

const { default: SupportsPart } = await import('../src/views/parts/SupportsPart.vue')
const { default: GoalsPart } = await import('../src/views/parts/GoalsPart.vue')
const { default: ProgressPart } = await import('../src/views/parts/ProgressPart.vue')
const { default: TeamPart } = await import('../src/views/parts/TeamPart.vue')
const { ApiError } = await import('../src/lib/api.js')

function learnerWith(extra = {}) {
  return { id: 7, first_name: 'Sample', last_name: 'Learner', goals: [], supports: [], team: [], ...extra }
}

function mountPart(component, learner) {
  const ref = shallowRef(learner)
  const setLearner = vi.fn((value) => { ref.value = value })
  const wrapper = mount(component, { global: { provide: { [LEARNER_KEY]: { learner: ref, setLearner } } } })
  return { wrapper, setLearner }
}

beforeEach(() => {
  put.mockReset()
  post.mockReset()
  catalog.value = {
    goalAreas: [{ value: 'reading', label: 'Reading and literacy' }],
    goalStarters: { reading: ['The learner will read ___ words.'] },
    supportCategories: [{ value: 'presentation', label: 'How lessons are presented' }],
    supportOptions: { presentation: ['Directions read aloud', 'Visual aids and picture cues'] },
    ratings: [0, 1, 2, 3, 4].map((value) => ({ value, label: `Level ${value}` })),
    teamRoles: ['Class adviser'],
  }
})

describe('SupportsPart', () => {
  it('lists the ready-made options and saves only the ticked ones, with notes', async () => {
    const saved = learnerWith({ supports: [{ id: 1, category: 'presentation', label: 'Directions read aloud', note: 'in tests' }] })
    put.mockResolvedValue({ learner: saved })
    const { wrapper, setLearner } = mountPart(SupportsPart, learnerWith())

    const boxes = wrapper.findAll('input[type=checkbox]')
    expect(boxes).toHaveLength(2)
    await boxes[0].setValue(true)
    await wrapper.find('input.note').setValue('in tests')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(put).toHaveBeenCalledWith('/api/learners/7/supports', {
      supports: [{ category: 'presentation', label: 'Directions read aloud', note: 'in tests' }],
    })
    expect(setLearner).toHaveBeenCalledWith(saved)
  })

  it('adds a support the teacher writes', async () => {
    const { wrapper } = mountPart(SupportsPart, learnerWith())
    await wrapper.find('input[placeholder="Add your own"]').setValue('Seat near the door')
    await wrapper.findAll('button').find((b) => b.text().includes('Add')).trigger('click')
    expect(wrapper.text()).toContain('Seat near the door')
    expect(wrapper.findAll('input[type=checkbox]')).toHaveLength(3)
  })
})

describe('GoalsPart', () => {
  it('teaches what to do when there are no goals', () => {
    const { wrapper } = mountPart(GoalsPart, learnerWith())
    expect(wrapper.text()).toContain('No goals yet')
  })

  it('will not save a goal while a ___ blank is left', async () => {
    const { wrapper } = mountPart(GoalsPart, learnerWith())
    await wrapper.find('.empty button').trigger('click')
    await wrapper.find('.starter').trigger('click')
    const submit = wrapper.find('form button[type=submit]')
    expect(submit.attributes('disabled')).toBeDefined()
    expect(wrapper.text()).toContain('Fill in each ___')
  })

  it('sends the goal with its steps, skipping empty steps', async () => {
    post.mockResolvedValue({ learner: learnerWith() })
    const { wrapper } = mountPart(GoalsPart, learnerWith())
    await wrapper.find('.empty button').trigger('click')
    await wrapper.find('textarea[name=statement]').setValue('The learner will read 20 words.')
    await wrapper.find('#step-0').setValue('Read 5 words')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(post).toHaveBeenCalledWith('/api/learners/7/goals', expect.objectContaining({
      area: 'reading',
      statement: 'The learner will read 20 words.',
      objectives: [{ description: 'Read 5 words', target_date: null, done: false }],
    }))
  })
})

describe('ProgressPart', () => {
  const goal = { id: 3, area: 'reading', statement: 'Reads 40 words.', progress: [], objectives: [] }

  it('logs a check only once a rating is picked', async () => {
    post.mockResolvedValue({ learner: learnerWith({ goals: [goal] }) })
    const { wrapper } = mountPart(ProgressPart, learnerWith({ goals: [goal] }))

    const submit = wrapper.find('form.add button[type=submit]')
    expect(submit.attributes('disabled')).toBeDefined()
    await wrapper.findAll('input[type=radio]')[2].setValue(true)
    await wrapper.find('#pn-3').setValue('read 12 of 20 words')
    expect(submit.attributes('disabled')).toBeUndefined()
    await wrapper.find('form.add').trigger('submit')
    await flushPromises()

    expect(post).toHaveBeenCalledWith('/api/goals/3/progress', expect.objectContaining({ rating: 2, note: 'read 12 of 20 words' }))
  })

  it('shows the server message when a check is refused', async () => {
    post.mockRejectedValue(new ApiError(422, 'Invalid', { entry_date: "Date can't be in the future." }))
    const { wrapper } = mountPart(ProgressPart, learnerWith({ goals: [goal] }))

    await wrapper.findAll('input[type=radio]')[1].setValue(true)
    await wrapper.find('form.add').trigger('submit')
    await flushPromises()

    expect(wrapper.find('[role=alert]').text()).toBe("Date can't be in the future.")
  })

  it('points to the goals page when there are no goals', () => {
    const { wrapper } = mountPart(ProgressPart, learnerWith())
    expect(wrapper.text()).toContain('Add a goal first')
  })
})

describe('TeamPart', () => {
  it('starts with the usual roles and saves only filled rows', async () => {
    put.mockResolvedValue({ learner: learnerWith({ team: [{ role: 'Class adviser', name: 'Ana Cruz' }] }) })
    const { wrapper } = mountPart(TeamPart, learnerWith())

    expect(wrapper.find('#role-0').element.value).toBe('Class adviser')
    await wrapper.find('#name-0').setValue('Ana Cruz')
    for (const i of [3, 2, 1]) await wrapper.find(`button[aria-label="Remove row ${i + 1}"]`).trigger('click')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(put).toHaveBeenCalledWith('/api/learners/7/team', { team: [{ role: 'Class adviser', name: 'Ana Cruz' }] })
  })

  it('marks the row the server refused', async () => {
    put.mockRejectedValue(new ApiError(422, 'Invalid', { 'team.0.role': 'Role is required.' }))
    const { wrapper } = mountPart(TeamPart, learnerWith())

    await wrapper.find('#role-0').setValue('')
    await wrapper.find('#name-0').setValue('Someone')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(wrapper.find('#role-0').attributes('aria-invalid')).toBe('true')
    expect(wrapper.text()).toContain('Role is required.')
  })
})
