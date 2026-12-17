import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import ProgressChart from '../src/components/progress/ProgressChart.vue'
import RatingPicker from '../src/components/progress/RatingPicker.vue'
import ReviewDue from '../src/components/ReviewDue.vue'
import SaveBar from '../src/components/SaveBar.vue'

const ratings = ['Not yet', 'Beginning', 'Developing', 'Nearly there', 'Achieved'].map((label, value) => ({ value, label }))

describe('ProgressChart', () => {
  const entries = [
    { id: 2, entry_date: '2026-09-02', rating: 2, note: 'Read 12 of 20.' },
    { id: 1, entry_date: '2026-08-19', rating: 0, note: '' },
    { id: 3, entry_date: '2026-10-01', rating: 3, note: '' },
  ]

  it('draws one point per check, in date order, with a line through them', () => {
    const wrapper = mount(ProgressChart, { props: { entries, ratings, title: 'Goal 1' } })
    const circles = wrapper.findAll('.points circle')
    expect(circles).toHaveLength(3)
    const xs = circles.map((c) => Number(c.attributes('cx')))
    expect(xs[0]).toBeLessThan(xs[1])
    expect(xs[1]).toBeLessThan(xs[2])
    const ys = circles.map((c) => Number(c.attributes('cy')))
    expect(ys[0]).toBeGreaterThan(ys[2])
    expect(wrapper.find('path.line').exists()).toBe(true)
  })

  it('names the rating levels and sums the line up for screen readers', () => {
    const wrapper = mount(ProgressChart, { props: { entries, ratings, title: 'Goal 1' } })
    expect(wrapper.text()).toContain('Nearly there')
    expect(wrapper.find('svg').attributes('aria-label')).toMatch(/3 checks, from Not yet .* to Nearly there/)
  })

  it('shows a tooltip with the note on focus', async () => {
    const wrapper = mount(ProgressChart, { props: { entries, ratings, title: 'Goal 1' } })
    await wrapper.findAll('.hits rect')[1].trigger('focus')
    expect(wrapper.find('.tip').text()).toContain('Read 12 of 20.')
  })

  it('handles a single check without a line', () => {
    const wrapper = mount(ProgressChart, { props: { entries: [entries[0]], ratings, title: 'Goal 1' } })
    expect(wrapper.findAll('.points circle')).toHaveLength(1)
    expect(wrapper.find('path.line').exists()).toBe(false)
  })
})

describe('RatingPicker', () => {
  it('sets the rating the teacher picks', async () => {
    const wrapper = mount(RatingPicker, { props: { ratings, modelValue: null } })
    await wrapper.findAll('input')[3].setValue()
    expect(wrapper.emitted('update:modelValue')[0]).toEqual([3])
  })
})

describe('SaveBar', () => {
  it('only lets the teacher save when something changed', () => {
    const clean = mount(SaveBar, { props: { dirty: false } })
    expect(clean.find('button[type=submit]').attributes('disabled')).toBeDefined()
    const changed = mount(SaveBar, { props: { dirty: true } })
    expect(changed.find('button[type=submit]').attributes('disabled')).toBeUndefined()
    expect(changed.text()).toContain('Not saved yet')
  })
})

describe('ReviewDue', () => {
  it('flags a review that has passed', () => {
    const wrapper = mount(ReviewDue, { props: { date: '2020-01-01' } })
    expect(wrapper.text()).toContain('Past due')
  })
  it('says when no review date is set', () => {
    expect(mount(ReviewDue, { props: { date: null } }).text()).toContain('Not set')
  })
})
