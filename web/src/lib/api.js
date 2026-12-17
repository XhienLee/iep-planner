export class ApiError extends Error {
  constructor(status, message, fields = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fields = fields
  }
}

let csrfToken = null

export function setCsrfToken(token) {
  csrfToken = token || null
}

export function getCsrfToken() {
  return csrfToken
}

let onUnauthorized = null

export function setUnauthorizedHandler(handler) {
  onUnauthorized = handler
}

export async function request(method, path, body, { fetchImpl = globalThis.fetch } = {}) {
  const headers = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (method !== 'GET' && csrfToken) headers['X-CSRF-Token'] = csrfToken

  let response
  try {
    response = await fetchImpl(path, {
      method,
      headers,
      credentials: 'same-origin',
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    throw new ApiError(0, "Can't reach the server. Check your connection and try again.")
  }

  if (response.status === 204) return null

  let data = null
  const type = response.headers.get('content-type') || ''
  if (type.includes('application/json')) {
    data = await response.json()
  }

  if (!response.ok) {
    if (response.status === 401 && onUnauthorized) onUnauthorized()
    throw new ApiError(
      response.status,
      data?.error || 'Something went wrong. Try again in a moment.',
      data?.fields || {},
    )
  }
  if (data && typeof data.csrf === 'string') setCsrfToken(data.csrf)
  return data
}

export const api = {
  get: (path) => request('GET', path),
  post: (path, body = {}) => request('POST', path, body),
  put: (path, body = {}) => request('PUT', path, body),
  del: (path) => request('DELETE', path),
}
