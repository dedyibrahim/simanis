export type LoginCollageImage = { id: string; url: string; position: 'top' | 'center' | 'bottom' }
export type LoginAppearance = {
  heading: string
  description: string
  caption: string
  position: 'top' | 'center' | 'bottom'
  photo_path?: string | null
  photos?: Array<{ id: string; path: string; position: 'top' | 'center' | 'bottom' }>
}
export const defaultLoginAppearance = (): LoginAppearance => ({
  heading: 'Setiap akta,\ntertata dengan baik.',
  description: 'Satu ruang kerja untuk mengelola pekerjaan Notaris dan PPAT, dari penghadap hingga arsip.',
  caption: 'Bekerja bersama. Melayani dengan sepenuh hati.',
  position: 'center',
  photo_path: null,
  photos: [],
})
export function useLoginAppearance() {
  const api = useApi()
  const appearance = ref<LoginAppearance>(defaultLoginAppearance())
  const load = async () => {
    const response = await api.request<{ data: LoginAppearance }>('/public/login-appearance', { auth: false })
    appearance.value = response.data
  }
  const photoUrl = computed(() => appearance.value.photo_path ? api.withBase(appearance.value.photo_path) : '/images/login-simanis-bg.jpeg')
  const collagePhotos = computed<LoginCollageImage[]>(() => (appearance.value.photos || []).map(photo => ({ id: photo.id, url: api.withBase(photo.path), position: photo.position })))
  return { appearance, photoUrl, collagePhotos, load }
}