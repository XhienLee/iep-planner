const dateFormat = new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', year: 'numeric' })
const shortFormat = new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric' })

export function parseDate(iso) {
  if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null
  const [y, m, d] = iso.split('-').map(Number)
  return new Date(y, m - 1, d)
}

export function formatDate(iso, fallback = '-') {
  const date = parseDate(iso)
  return date ? dateFormat.format(date) : fallback
}

export function formatShortDate(iso) {
  const date = parseDate(iso)
  return date ? shortFormat.format(date) : ''
}

export function todayIso(now = new Date()) {
  const pad = (n) => String(n).padStart(2, '0')
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`
}

export function daysUntil(iso, now = new Date()) {
  const date = parseDate(iso)
  if (!date) return null
  const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())
  return Math.round((date - today) / 86400000)
}

export function fullName(learner) {
  return `${learner.first_name} ${learner.last_name}`.trim()
}
