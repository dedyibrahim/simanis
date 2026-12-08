import type { ArchiveEnvelope, ArchiveMeta } from '~/types/archive'
export const archiveToday = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date())
export const archiveError = (error: unknown) => (error as { data?: { message?: string } })?.data?.message || (error instanceof Error ? error.message : 'Data belum berhasil diproses.')
export const archiveKindName = (kind: string) => kind === 'notaris' ? 'Minuta Notaris' : 'Warkah PPAT'
export const archiveStatusName = (status?: string | null) => ({ unregistered: 'Belum diserahkan', pending: 'Menunggu Arsip', incomplete: 'Perlu dilengkapi', received: 'Diterima', draft: 'Draft bundel', final: 'Isi ditetapkan', retired: 'Dibubarkan' } as Record<string, string>)[status || 'unregistered'] || status || '-'
export function useArchiveManagement() {
  const api = useApi()
  const { session, setSession, token } = useSession()
  const request = <T>(path: string, method: 'GET' | 'POST' | 'PUT' | 'DELETE' = 'GET', body?: Record<string, unknown>) => api.request<ArchiveEnvelope<T>>(`/auth/archive${path}`, { method, ...(body ? { body } : {}) })
  const loadMeta = async () => {
    const result = await request<ArchiveMeta>('/meta')
    if (session.value) setSession({ ...session.value, roles: result.data.roles, level_user: result.data.level_user })
    return result.data
  }
  const pdf = (body: Record<string, unknown>) => $fetch<Blob>(api.withBase('/auth/archive/labels'), { method: 'POST', body, headers: { Authorization: `Bearer ${token.value}` }, responseType: 'blob', timeout: 60000, retry: 0 })
  const file = (url: string) => $fetch<Blob>(url, { headers: { Authorization: `Bearer ${token.value}` }, responseType: 'blob', timeout: 60000, retry: 0 })
  return { request, loadMeta, pdf, file }
}

export const archiveEventName = (action: string) => ({ handover: 'Diserahkan', received: 'Diterima Arsip', incomplete: 'Perlu dilengkapi', initial_inventory: 'Pencatatan arsip awal', handover_cancelled: 'Pengajuan dibatalkan', bundle_created: 'Bundel dibuat', bundle_updated: 'Isi/lokasi diperbarui', bundle_finalized: 'Isi bundel ditetapkan', bundle_retired: 'Bundel dibubarkan', label_pdf_generated: 'PDF label dibuat', loan_created: 'Dipinjam', loan_returned: 'Dikembalikan', sequence_set: 'Urutan punggung ditetapkan' } as Record<string, string>)[action] || action
