import api from '../api/axios'

export async function getNotes(params = {}) {
  const { data } = await api.get('/notes', { params })
  return data
}

export async function getNote(id) {
  const { data } = await api.get(`/notes/${id}`)
  return data
}

export async function createNote(payload) {
  const { data } = await api.post('/notes', payload)
  return data
}

export async function updateNote(id, payload) {
  const { data } = await api.put(`/notes/${id}`, payload)
  return data
}

export async function deleteNote(id) {
  const { data } = await api.delete(`/notes/${id}`)
  return data
}

export async function generateSummary(id) {
  const { data } = await api.post(`/notes/${id}/summary`)
  return data
}

export async function semanticSearch(query) {
  const { data } = await api.post('/notes/search', { query })
  return data
}
