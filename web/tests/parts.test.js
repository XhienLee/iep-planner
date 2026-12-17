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
const { session } = await import('../src/lib/session.js')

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
    goalAreas: [
      { value: 'reading', label: 'Reading and literacy' },
      { value: 'math', label: 'Mathematics' },
    ],
    goalBank: [
      {
        id: 'reading-1', area: 'reading', skill: 'Sight words',
        statement: 'The learner will read ___ sight words.', baseline: 'Reads ___ sight words.',
        criteria: '___ words on 3 checks.', method: 'Flash cards',
        steps: ['Reads 10 words.', 'Reads 25 words.', 'Finds the words in a story.'],
      },
      {
        id: 'math-1', area: 'math', skill: 'Money',
        statement: 'The learner will pay for an item with the right coins in ___ of 5 trials.', baseline: 'Names 3 coins.',
        criteria: 'Right amount in 4 of 5 role plays.', method: 'Play store',
        steps: ['Names the coins.', 'Names the bills.', 'Pays the price.'],
      },
    ],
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
    await wrapper.find('button[aria-label="Use the goal: Sight words"]').trigger('click')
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

describe('Goal bank', () => {
  async function openNewGoal() {
    const { wrapper } = mountPart(GoalsPart, learnerWith())
    await wrapper.find('.empty button').trigger('click')
    return wrapper
  }

  it('shows the goals for the picked area and searches every area', async () => {
    const wrapper = await openNewGoal()
    const bank = wrapper.find('.bank')
    expect(bank.text()).toContain('1 goals for Reading and literacy')
    expect(bank.findAll('.item')).toHaveLength(1)

    await bank.find('input[type=search]').setValue('coins')
    expect(bank.findAll('.item')).toHaveLength(1)
    expect(bank.find('.item').text()).toContain('Money')
    expect(bank.find('.item').text()).toContain('Mathematics')

    await bank.find('input[type=search]').setValue('astronomy')
    expect(bank.text()).toContain('No goal in the bank matches')
  })

  it('fills the whole goal and its steps, then saves once each blank is filled', async () => {
    post.mockResolvedValue({ learner: learnerWith() })
    const wrapper = await openNewGoal()
    await wrapper.find('.bank input[type=search]').setValue('coins')
    await wrapper.find('button[aria-label="Use the goal: Money"]').trigger('click')

    expect(wrapper.find('select[name=area]').element.value).toBe('math')
    expect(wrapper.find('textarea[name=baseline]').element.value).toBe('Names 3 coins.')
    expect(wrapper.find('input[name=method]').element.value).toBe('Play store')
    expect(wrapper.find('#step-2').element.value).toBe('Pays the price.')
    expect(wrapper.find('form button[type=submit]').attributes('disabled')).toBeDefined()

    await wrapper.find('textarea[name=statement]').setValue('The learner will pay for an item with the right coins in 4 of 5 trials.')
    await wrapper.find('#step-1').setValue('Names the 20 and 50 peso bills.')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(post).toHaveBeenCalledWith('/api/learners/7/goals', expect.objectContaining({
      area: 'math',
      criteria: 'Right amount in 4 of 5 role plays.',
      objectives: [
        { description: 'Names the coins.', target_date: null, done: false },
        { description: 'Names the 20 and 50 peso bills.', target_date: null, done: false },
        { description: 'Pays the price.', target_date: null, done: false },
      ],
    }))
  })

  it('asks before replacing words the teacher already wrote', async () => {
    const wrapper = await openNewGoal()
    await wrapper.find('textarea[name=statement]').setValue('My own goal.')
    const confirm = vi.spyOn(window, 'confirm').mockReturnValue(false)

    await wrapper.find('button[aria-label="Use the goal: Sight words"]').trigger('click')

    expect(confirm).toHaveBeenCalled()
    expect(wrapper.find('textarea[name=statement]').element.value).toBe('My own goal.')
    confirm.mockRestore()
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

  it('keeps a check on the device when there is no connection', async () => {
    session.teacher = { id: 1 }
    localStorage.clear()
    post.mockRejectedValue(new ApiError(0, "Can't reach the server."))
    const { wrapper, setLearner } = mountPart(ProgressPart, learnerWith({ goals: [goal] }))

    await wrapper.findAll('input[type=radio]')[3].setValue(true)
    await wrapper.find('form.add').trigger('submit')
    await flushPromises()

    expect(wrapper.find('form.add .form-error').exists()).toBe(false)
    const shown = setLearner.mock.calls.at(-1)[0].goals[0].progress
    expect(shown).toHaveLength(1)
    expect(shown[0]).toMatchObject({ rating: 3, pending: true })
    expect(wrapper.text()).toContain('Waiting to sync')
    session.teacher = null
    localStorage.clear()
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

describe('QuarterReport', () => {
  it('prefills the quarter dates and builds the print link', async () => {
    const { api } = await import('../src/lib/api.js')
    api.get.mockResolvedValue({ quarters: [
      { quarter: 1, from: '2026-07-01', to: '2026-09-07' },
      { quarter: 2, from: '2026-09-08', to: '2026-11-14' },
      { quarter: 3, from: '2026-11-15', to: '2027-01-21' },
      { quarter: 4, from: '2027-01-22', to: '2027-03-31' },
    ] })
    const { default: QuarterReport } = await import('../src/components/progress/QuarterReport.vue')
    const wrapper = mount(QuarterReport, { props: { learnerId: 7 } })
    await flushPromises()

    await wrapper.findAll('input[name=quarter]')[1].trigger('change')
    expect(wrapper.find('#report-from').element.value).toBe('2026-09-08')
    await wrapper.find('#report-remarks').setValue('Reads at home & school')
    const link = wrapper.find('a.btn-primary')
    expect(link.attributes('href')).toBe('/api/learners/7/report?quarter=2&from=2026-09-08&to=2026-11-14&remarks=Reads+at+home+%26+school')

    await wrapper.find('#report-to').setValue('2026-09-01')
    expect(wrapper.find('a.btn-primary').attributes('href')).toBeUndefined()
    expect(wrapper.text()).toContain('The end date must be on or after the start date.')
  })
})
