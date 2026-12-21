const API = import.meta.env.VITE_API_URL || '/api'

export function ambilToken() {
  return localStorage.getItem('gridpos_token')
}

export function ambilUser() {
  const raw = localStorage.getItem('gridpos_user')
  if (!raw) return null

  try {
    return JSON.parse(raw)
  } catch {
    return null
  }
}

export function simpanSesi(token, user) {
  localStorage.setItem('gridpos_token', token)
  localStorage.setItem('gridpos_user', JSON.stringify(user))
}

export function hapusSesi() {
  localStorage.removeItem('gridpos_token')
  localStorage.removeItem('gridpos_user')
}

function ambilPesan(data) {
  const pertama = data?.errors && Object.values(data.errors)[0]
  if (Array.isArray(pertama) && pertama[0]) return pertama[0]
  return data?.message || 'Ada yang kurang pas, coba lagi ya.'
}

async function kirim(path, options = {}) {
  const headers = {
    Accept: 'application/json',
    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(options.headers || {}),
  }

  const token = ambilToken()
  if (token) headers.Authorization = `Bearer ${token}`

  try {
    return await fetch(`${API}${path}`, {
      ...options,
      headers,
    })
  } catch {
    throw new Error('Nggak bisa nyambung ke server. Pastikan backend Laravel-nya sudah jalan, ya.')
  }
}

function tanganiSesiHabis(response) {
  if (response.status !== 401) return

  hapusSesi()
  if (!window.location.pathname.startsWith('/masuk')) {
    window.location.href = '/masuk'
  }
}

export async function minta(path, options = {}) {
  const response = await kirim(path, options)
  tanganiSesiHabis(response)

  if (response.status === 204) return null

  const text = await response.text()
  let data = null

  if (text) {
    try {
      data = JSON.parse(text)
    } catch {
      data = null
    }
  }

  if (!response.ok) {
    const error = new Error(ambilPesan(data))
    error.status = response.status
    throw error
  }

  return data
}

export async function unduhBerkas(path, namaFile) {
  const response = await kirim(path, { headers: { Accept: 'text/csv, application/json' } })
  tanganiSesiHabis(response)

  if (!response.ok) {
    let data = null
    try {
      data = await response.json()
    } catch {
      data = null
    }

    const error = new Error(ambilPesan(data))
    error.status = response.status
    throw error
  }

  const blob = await response.blob()
  const url = URL.createObjectURL(blob)
  const tautan = document.createElement('a')
  tautan.href = url
  tautan.download = namaFile
  document.body.appendChild(tautan)
  tautan.click()
  tautan.remove()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}
