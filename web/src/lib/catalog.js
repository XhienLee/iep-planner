import { shallowRef } from 'vue'
import { api } from './api.js'

export const catalog = shallowRef(null)
let pending = null

export function loadCatalog() {
  if (catalog.value) return Promise.resolve(catalog.value)
  pending ??= api.get('/api/catalog').then((data) => {
    catalog.value = data
    return data
  }).finally(() => { pending = null })
  return pending
}

export function labelFor(list, value) {
  return list?.find((item) => item.value === value)?.label ?? value
}
