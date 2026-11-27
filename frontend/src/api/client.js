const TOKEN_KEY = 'cahier_token'
const API_BASE = (import.meta.env.VITE_API_URL || '').replace(/\/$/, '')

export class ApiError extends Error {
  constructor(message, errors = {}, status = 0) {
    super(message)
    this.errors = errors
    this.status = status
  }
}

export const getToken = () => localStorage.getItem(TOKEN_KEY)
export const setToken = (token) => localStorage.setItem(TOKEN_KEY, token)
export const clearToken = () => localStorage.removeItem(TOKEN_KEY)

function buildUrl(path, params) {
  const url = new URL(`${API_BASE}/api${path}`, window.location.origin)
  if (params) {
    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        url.searchParams.set(key, value)
      }
    })
  }
  return url.toString()
}

async function parseResponse(response) {
  if (response.status === 204) return null
  const contentType = response.headers.get('content-type') || ''
  const payload = contentType.includes('application/json') ? await response.json() : null

  if (!response.ok) {
    if (response.status === 401) {
      clearToken()
      window.dispatchEvent(new CustomEvent('cahier:unauthorized'))
    }
    const message = payload?.message || 'Une erreur est survenue. Veuillez réessayer.'
    const errors = payload?.errors || {}
    const firstError = Object.values(errors)[0]
    throw new ApiError(Array.isArray(firstError) ? firstError[0] : message, errors, response.status)
  }

  return payload
}

export async function request(path, { method = 'GET', body, params, headers = {}, isForm = false } = {}) {
  const options = {
    method,
    headers: {
      ...(getToken() ? { Authorization: `Bearer ${getToken()}` } : {}),
      ...headers,
    },
  }

  if (body !== undefined) {
    options.body = isForm ? body : JSON.stringify(body)
    if (!isForm) options.headers['Content-Type'] = 'application/json'
  }

  return parseResponse(await fetch(buildUrl(path, params), options))
}

export const api = {
  get: (path, params) => request(path, { params }),
  post: (path, body) => request(path, { method: 'POST', body }),
  put: (path, body) => request(path, { method: 'PUT', body }),
  delete: (path) => request(path, { method: 'DELETE' }),
  upload: (path, formData) => request(path, { method: 'POST', body: formData, isForm: true }),

  async download(path, params, filename = 'rapport.pdf') {
    const response = await fetch(buildUrl(path, params), {
      headers: getToken() ? { Authorization: `Bearer ${getToken()}` } : {},
    })
    if (response.status === 401) {
      clearToken()
      window.dispatchEvent(new CustomEvent('cahier:unauthorized'))
    }
    if (!response.ok) throw new ApiError('Impossible de générer le PDF.')
    const blob = await response.blob()
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.target = '_blank'
    link.rel = 'noopener'
    link.download = filename
    link.click()
    setTimeout(() => URL.revokeObjectURL(url), 30000)
  },
}
