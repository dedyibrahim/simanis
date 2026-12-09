export type LoginBirthdayPerson = { name: string; photoUrl: string | null }
type BirthdayData = { date: string; expires_at: string; people: Array<{ name: string; photo_path: string | null }> }
export function useLoginBirthdays() {
  const api = useApi()
  const data = ref<BirthdayData | null>(null)
  let poll: ReturnType<typeof setInterval> | undefined
  let expiry: ReturnType<typeof setTimeout> | undefined
  let pending = false
  let disposed = false
  const load = async () => {
    if (data.value && Date.parse(data.value.expires_at) <= Date.now()) data.value = null
    if (pending || disposed) return
    pending = true
    try {
      const response = await api.request<{ data: BirthdayData }>('/public/birthdays', { auth: false })
      if (disposed) return
      data.value = response.data
      if (expiry) clearTimeout(expiry)
      const remaining = Date.parse(response.data.expires_at) - Date.now()
      if (remaining > 0) expiry = setTimeout(() => { data.value = null; void load() }, Math.min(remaining + 50, 86400000))
      else data.value = null
    } catch { /* Login remains available when birthday data cannot be loaded. */ }
    finally { pending = false }
  }
  const onVisible = () => { if (document.visibilityState === 'visible') void load() }
  onMounted(() => { void load(); poll = setInterval(onVisible, 60000); document.addEventListener('visibilitychange', onVisible); window.addEventListener('focus', onVisible) })
  onBeforeUnmount(() => { disposed = true; if (poll) clearInterval(poll); if (expiry) clearTimeout(expiry); document.removeEventListener('visibilitychange', onVisible); window.removeEventListener('focus', onVisible) })
  const people = computed<LoginBirthdayPerson[]>(() => (data.value?.people || []).map(person => ({ name: person.name, photoUrl: person.photo_path ? api.withBase(person.photo_path) : null })))
  return { people, birthdayDate: computed(() => data.value?.date || '') }
}