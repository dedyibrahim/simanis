export default defineNuxtRouteMiddleware((to) => {
  const { isAuthenticated } = useSession()

  if (!isAuthenticated.value) {
    return navigateTo({ path: '/login', query: { redirect: to.fullPath } })
  }
})
