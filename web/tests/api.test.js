import { describe, expect, it, beforeEach, vi } from 'vitest'
import { ApiError, getCsrfToken, request, setCsrfToken, setUnauthorizedHandler } from '../src/lib/api.js'

function fakeFetch(status, body, headers = { 'content-type': 'application/json' }) {
  return vi.fn(async () => ({
    status,
    ok: status >= 200 && status < 300,
    headers: { get: (name) => headers[name.toLowerCase()] ?? null },
    json: async () => body,
  }))
}

describe('api client', () => {
  beforeEach(() => {
    setCsrfToken(null)
    setUnauthorizedHandler(null)
  })

  it('sends the CSRF token on changes but not on reads', async () => {
    setCsrfToken('abc')
    const fetchImpl = fakeFetch(200, { ok: true })
    await request('GET', '/api/learners', undefined, { fetchImpl })
    await request('POST', '/api/learners', { first_name: 'A' }, { fetchImpl })
    expect(fetchImpl.mock.calls[0][1].headers['X-CSRF-Token']).toBeUndefined()
    expect(fetchImpl.mock.calls[1][1].headers['X-CSRF-Token']).toBe('abc')
    expect(fetchImpl.mock.calls[1][1].body).toBe('{"first_name":"A"}')
  })

  it('keeps the newest CSRF token the server sends', async () => {
    await request('GET', '/api/auth/me', undefined, { fetchImpl: fakeFetch(200, { csrf: 'new-token' }) })
    expect(getCsrfToken()).toBe('new-token')
  })

  it('turns an error answer into ApiError with field messages', async () => {
    const fetchImpl = fakeFetch(422, { error: 'Check the form.', fields: { first_name: 'Required.' } })
    const error = await request('POST', '/api/learners', {}, { fetchImpl }).catch((e) => e)
    expect(error).toBeInstanceOf(ApiError)
    expect(error.status).toBe(422)
    expect(error.fields).toEqual({ first_name: 'Required.' })
  })

  it('calls the sign-in handler when the session has ended', async () => {
    const handler = vi.fn()
    setUnauthorizedHandler(handler)
    await request('GET', '/api/learners', undefined, { fetchImpl: fakeFetch(401, { error: 'Please sign in first.' }) }).catch(() => {})
    expect(handler).toHaveBeenCalledOnce()
  })

  it('gives a plain message when the server cannot be reached', async () => {
    const fetchImpl = vi.fn(async () => { throw new TypeError('Failed to fetch') })
    const error = await request('GET', '/api/learners', undefined, { fetchImpl }).catch((e) => e)
    expect(error.status).toBe(0)
    expect(error.message).toMatch(/reach the server/)
  })

  it('returns null for an empty answer', async () => {
    expect(await request('POST', '/api/auth/logout', {}, { fetchImpl: fakeFetch(204, null, {}) })).toBeNull()
  })
})
