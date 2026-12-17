import { describe, expect, it, vi, beforeEach } from 'vitest'

const put = vi.fn()
const post = vi.fn()
const get = vi.fn()
vi.mock('../src/lib/api.js', async (importOriginal) => {
  const real = await importOriginal()
  return { ...real, api: { get: (...a) => get(...a), post: (...a) => post(...a), put: (...a) => put(...a), del: vi.fn() } }
})

const { ApiError } = await import('../src/lib/api.js')
const { session } = await import('../src/lib/session.js')
const off = await import('../src/lib/offline.js')

const learner = {
  id: 7, first_name: 'Paolo', last_name: 'Reyes', strengths: 'Old',
  goals: [{ id: 3, progress: [{ id: 1, entry_date: '2026-09-01', rating: 1, note: '' }] }],
}

beforeEach(() => {
  localStorage.clear()
  put.mockReset()
  post.mockReset()
  get.mockReset()
  get.mockResolvedValue({ teacher: { id: 1 }, csrf: 't', allowRegistration: true, demoLogin: true })
  session.teacher = { id: 1 }
  off.offline.notes = []
  off.refreshPending()
})

describe('the offline outbox', () => {
  it('keeps one profile edit per learner and lays it over the server copy', () => {
    off.queueProfile(learner, { strengths: 'First try' })
    off.queueProfile(learner, { strengths: 'Second try' })

    expect(off.readOutbox()).toHaveLength(1)
    expect(off.offline.pending).toBe(1)
    const shown = off.applyOutbox(learner)
    expect(shown.strengths).toBe('Second try')
    expect(learner.strengths).toBe('Old')
  })

  it('shows a waiting check once, marked pending, and can drop it', () => {
    off.queueProgress(learner, learner.goals[0], { entry_date: '2026-09-08', rating: 2, note: 'Read 8 words' })

    const once = off.applyOutbox(learner)
    const twice = off.applyOutbox(once)
    expect(twice.goals[0].progress).toHaveLength(2)
    const waiting = twice.goals[0].progress[1]
    expect(waiting.pending).toBe(true)

    off.dropQueuedProgress(waiting.id)
    expect(off.readOutbox()).toHaveLength(0)
  })

  it('is kept per teacher', () => {
    off.queueProfile(learner, { strengths: 'Ana' })
    session.teacher = { id: 2 }
    expect(off.readOutbox()).toHaveLength(0)
    off.clearDeviceData(1)
    session.teacher = { id: 1 }
    expect(off.readOutbox()).toHaveLength(0)
  })

  it('knows a lost connection from other errors', () => {
    expect(off.isOffline(new ApiError(0, 'x'))).toBe(true)
    expect(off.isOffline(new ApiError(422, 'x'))).toBe(false)
  })
})

describe('syncing', () => {
  it('sends the profile with the time of the edit, then the checks', async () => {
    off.queueProfile(learner, { strengths: 'New' })
    off.queueProgress(learner, learner.goals[0], { entry_date: '2026-09-08', rating: 2, note: '' })
    put.mockResolvedValue({})
    post.mockResolvedValue({})

    await off.sync()

    expect(put).toHaveBeenCalledWith('/api/learners/7', expect.objectContaining({ strengths: 'New', edited_at: expect.any(String) }))
    expect(post).toHaveBeenCalledWith('/api/goals/3/progress', { entry_date: '2026-09-08', rating: 2, note: '' })
    expect(off.readOutbox()).toHaveLength(0)
    expect(off.offline.notes.at(-1).text).toBe('Your offline changes are saved.')
    expect(off.offline.syncedAt).toBeGreaterThan(0)
  })

  it('says so when a newer change on the server wins', async () => {
    off.queueProfile(learner, { strengths: 'Older' })
    put.mockRejectedValue(new ApiError(409, 'newer kept'))

    await off.sync()

    expect(off.readOutbox()).toHaveLength(0)
    expect(off.offline.notes[0].tone).toBe('warning')
    expect(off.offline.notes[0].text).toContain("Paolo Reyes's profile was changed after your offline edit")
  })

  it('stops and keeps the rest when the connection drops again', async () => {
    off.queueProgress(learner, learner.goals[0], { entry_date: '2026-09-08', rating: 2, note: '' })
    off.queueProgress(learner, learner.goals[0], { entry_date: '2026-09-09', rating: 3, note: '' })
    post.mockResolvedValueOnce({}).mockRejectedValueOnce(new ApiError(0, 'offline'))

    await off.sync()

    expect(off.readOutbox()).toHaveLength(1)
    expect(off.readOutbox()[0].body.entry_date).toBe('2026-09-09')
  })

  it('drops a check whose goal was deleted, with a note', async () => {
    off.queueProgress(learner, learner.goals[0], { entry_date: '2026-09-08', rating: 2, note: '' })
    post.mockRejectedValue(new ApiError(404, 'Goal not found.'))

    await off.sync()

    expect(off.readOutbox()).toHaveLength(0)
    expect(off.offline.notes[0].text).toContain('was deleted')
  })

  it('sends nothing if a different teacher is now signed in', async () => {
    off.queueProfile(learner, { strengths: 'Mine' })
    get.mockResolvedValue({ teacher: { id: 9 }, csrf: 't' })

    await off.sync()

    expect(put).not.toHaveBeenCalled()
  })
})
