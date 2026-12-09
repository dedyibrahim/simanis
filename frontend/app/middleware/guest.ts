export default defineNuxtRouteMiddleware((to) => {
  const { isAuthenticated, user } = useSession()
  if (isAuthenticated.value) {
    const role = String(user.value?.level_user || '').trim().toLowerCase()
    const preview = to.path.replace(/\/+$/, '') === '/login' && to.query.preview === '1' && ['admin', 'super admin', 'superadmin'].includes(role)
    if (!preview) return navigateTo('/dashboard')
  }
})
