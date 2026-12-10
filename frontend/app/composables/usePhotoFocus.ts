// Ambient photo mode for public screens. Activity always restores the UI.
export function usePhotoFocus(blocked: () => boolean = () => false, delay = 10000) {
  const photoFocus = ref(false)
  let timer: ReturnType<typeof setTimeout> | undefined
  const clear = () => { if (timer) clearTimeout(timer); timer = undefined }
  const editing = () => document.activeElement instanceof Element && Boolean(document.activeElement.closest('input,textarea,select,[contenteditable="true"],[role="dialog"]'))
  const arm = () => {
    clear()
    if (document.hidden) return
    timer = setTimeout(() => {
      if (!blocked() && !editing() && !document.hidden) photoFocus.value = true
      else arm()
    }, delay)
  }
  const wake = (event?: Event) => {
    if (photoFocus.value && event instanceof KeyboardEvent && ['Enter', ' '].includes(event.key)) event.preventDefault()
    photoFocus.value = false
    arm()
  }
  const events = ['pointermove', 'pointerdown', 'touchstart', 'keydown', 'wheel', 'focusin', 'focusout']
  watch(blocked, () => { if (import.meta.client) wake() })
  onMounted(() => {
    events.forEach(name => window.addEventListener(name, wake, { capture: true, passive: name !== 'keydown' }))
    document.addEventListener('visibilitychange', wake)
    window.addEventListener('focus', wake)
    arm()
  })
  onBeforeUnmount(() => {
    clear()
    events.forEach(name => window.removeEventListener(name, wake, true))
    document.removeEventListener('visibilitychange', wake)
    window.removeEventListener('focus', wake)
  })
  return { photoFocus }
}
