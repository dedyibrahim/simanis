<template>
  <div class="login-layout" :class="{ 'login-layout--photo-focus': photoFocus }">
    <div class="login-form-area">
      <div class="mx-auto w-full max-w-md">
        <div class="login-form-card relative overflow-hidden rounded-3xl border border-white/60 bg-white/50 p-7 shadow-2xl shadow-slate-950/20 backdrop-blur-[3px] sm:p-9">
          <div class="absolute right-0 top-0 h-32 w-32 rounded-full bg-gradient-to-br from-blue-400/10 to-indigo-400/10 blur-2xl"></div>
          <div class="absolute bottom-0 left-0 h-24 w-24 rounded-full bg-gradient-to-tr from-blue-400/10 to-indigo-400/10 blur-xl"></div>

          <div class="relative z-10 mb-8 text-center">
            <div class="relative mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-3xl bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 shadow-xl">
              <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-blue-400 to-indigo-600 opacity-50 blur-lg animate-pulse"></div>
              <ClipboardDocumentCheckIcon class="relative z-10 h-12 w-12 text-white" />
            </div>
            <h1 class="mb-2 bg-gradient-to-r from-slate-900 via-blue-900 to-indigo-900 bg-clip-text text-3xl font-bold tracking-tight text-transparent">
              SIMANIS
            </h1>
            <p class="font-medium text-slate-600">Sistem Informasi Administrasi Kantor Notaris &amp; PPAT</p>
          </div>

          <p v-if="previewMode" class="relative z-10 mb-4 rounded-xl bg-amber-50 p-3 text-center text-xs text-amber-800">Preview tampilan login ? <NuxtLink to="/settings-tampilan-login" class="font-semibold underline">Kembali ke pengaturan</NuxtLink></p>
          <NuxtLink
            to="/jadwal-publik"
            class="relative z-10 mb-6 flex items-center justify-center gap-2 rounded-2xl border border-blue-200/70 bg-blue-50/80 px-4 py-3 text-sm font-bold text-blue-700 transition hover:border-blue-300 hover:bg-blue-100"
          >
            <CalendarDaysIcon class="h-5 w-5" />
            Lihat Jadwal Notaris Publik
          </NuxtLink>

          <form @submit.prevent="handleLogin"><fieldset :disabled="previewMode" class="space-y-6">
            <div v-if="!otpStep" class="space-y-2">
              <label for="email" class="block text-sm font-semibold text-slate-700"> Email </label>
              <div class="group relative">
                <input
                  id="email"
                  v-model="form.email"
                  type="email"
                  autocomplete="username"
                  required
                  class="w-full rounded-2xl border border-slate-200/60 bg-white/60 px-4 py-4 pl-12 text-slate-900 placeholder-slate-400 transition-all duration-300 focus:border-blue-500/50 focus:outline-none focus:ring-2 focus:ring-blue-500/50 group-hover:border-slate-300/60 group-hover:bg-white/80"
                  placeholder="Masukkan email anda"
                />
                <div class="absolute left-4 top-1/2 -translate-y-1/2 transform">
                  <svg class="h-5 w-5 text-slate-400 transition-colors group-focus-within:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                </div>
              </div>
            </div>

            <div v-if="!otpStep" class="space-y-2">
              <label for="password" class="block text-sm font-semibold text-slate-700"> Password </label>
              <div class="group relative">
                <input
                  id="password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="current-password"
                  required
                  class="w-full rounded-2xl border border-slate-200/60 bg-white/60 px-4 py-4 pl-12 pr-12 text-slate-900 placeholder-slate-400 transition-all duration-300 focus:border-blue-500/50 focus:outline-none focus:ring-2 focus:ring-blue-500/50 group-hover:border-slate-300/60 group-hover:bg-white/80"
                  placeholder="Masukkan password"
                />
                <div class="absolute left-4 top-1/2 -translate-y-1/2 transform">
                  <svg class="h-5 w-5 text-slate-400 transition-colors group-focus-within:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                  </svg>
                </div>
                <button
                  type="button"
                  class="absolute right-4 top-1/2 -translate-y-1/2 transform text-slate-400 transition-colors hover:text-slate-600"
                  :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                  @click="showPassword = !showPassword"
                >
                  <svg v-if="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                  </svg>
                  <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"></path>
                  </svg>
                </button>
              </div>
            </div>

            <div v-if="!otpStep" class="flex items-center justify-between text-sm">
              <label class="flex items-center">
                <input
                  v-model="form.remember"
                  type="checkbox"
                  class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                />
                <span class="ml-2 font-medium text-slate-700">Ingat saya</span>
              </label>
              <span class="font-semibold text-blue-600">SIMANIS</span>
            </div>

            <div v-if="otpStep" class="space-y-4">
              <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
                Kode OTP telah dikirim ke WhatsApp <strong>{{ otpState.maskedPhone }}</strong>. Kode berlaku selama 5 menit.
              </div>
              <label for="otp" class="block text-sm font-semibold text-slate-700">Kode OTP</label>
              <input
                id="otp"
                v-model="otpState.code"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                pattern="[0-9]{6}"
                required
                autofocus
                class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-4 text-center text-2xl font-bold tracking-[0.4em] text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                placeholder="000000"
                @input="otpState.code = otpState.code.replace(/\D/g, '').slice(0, 6)"
              />
              <div class="flex items-center justify-between gap-3 text-sm">
                <button type="button" class="font-semibold text-slate-600 hover:text-slate-900" @click="cancelOtp">Kembali ke login</button>
                <button type="button" class="font-semibold text-blue-600 hover:text-blue-800 disabled:opacity-50" :disabled="pending || resendCooldown > 0" @click="resendOtp">
                  {{ resendCooldown > 0 ? `Kirim ulang (${resendCooldown}s)` : 'Kirim ulang OTP' }}
                </button>
              </div>
            </div>

            <div v-if="errorMessage" class="rounded-2xl border border-red-200/60 bg-red-50/80 p-4 backdrop-blur-sm">
              <div class="flex items-center space-x-3">
                <div class="flex-shrink-0">
                  <svg class="h-5 w-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                </div>
                <p class="font-medium text-red-700">{{ errorMessage }}</p>
              </div>
            </div>

            <button type="submit" :disabled="pending" class="group relative w-full overflow-hidden rounded-2xl">
              <div class="absolute inset-0 rounded-2xl bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 opacity-90 transition-opacity duration-300 group-hover:opacity-100"></div>
              <div class="absolute inset-0 scale-110 rounded-2xl bg-gradient-to-r from-blue-500 via-blue-600 to-indigo-600 opacity-50 blur-lg transition-opacity duration-300 group-hover:opacity-70"></div>

              <div class="relative rounded-2xl bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 px-8 py-4 text-base font-bold text-white shadow-2xl transition-all duration-300 group-hover:scale-[1.02] disabled:cursor-not-allowed disabled:opacity-60 disabled:transform-none">
                <div v-if="!pending" class="flex items-center justify-center space-x-3">
                  <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m0 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                  </svg>
                  <span>{{ otpStep ? 'Verifikasi OTP' : 'Masuk ke SIMANIS' }}</span>
                </div>
                <div v-else class="flex items-center justify-center space-x-3">
                  <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                  </svg>
                  <span>{{ otpStep ? 'Memverifikasi...' : 'Memproses...' }}</span>
                </div>
              </div>
            </button>
          </fieldset></form>
        </div>
      </div>
    </div>

    <p v-if="photoFocus" class="photo-focus-hint">Gerakkan mouse, sentuh layar, atau tekan tombol untuk kembali</p>
    <div class="login-visual"><LoginHero fullscreen :appearance="appearance" :photo-url="photoUrl" :photos="collagePhotos" /></div>
  </div>
</template>

<script setup lang="ts">
import { CalendarDaysIcon, ClipboardDocumentCheckIcon } from '@heroicons/vue/24/outline'

definePageMeta({
  layout: false,
  middleware: 'guest',
})

useHead({
  title: 'Login',
})

type LoginResponse = {
  status: boolean
  message: string
  data: import('~/composables/useSession').SessionUser & {
    otp_required?: boolean
    challenge_id?: string
    masked_phone?: string
  }
}

const { appearance, photoUrl, collagePhotos, load: loadAppearance } = useLoginAppearance()
onMounted(() => { void loadAppearance().catch(() => { /* Keep default branding if the API is unavailable. */ }) })

const business = useLegacyBusiness()
const { setSession, user, isAuthenticated } = useSession()
const route = useRoute()
const previewMode = computed(() => isAuthenticated.value && route.query.preview === '1' && ['admin', 'super admin', 'superadmin'].includes(String(user.value?.level_user || '').trim().toLowerCase()))

const pending = ref(false)
const errorMessage = ref('')
const showPassword = ref(false)
const otpStep = ref(false)
const { photoFocus } = usePhotoFocus(() => pending.value || otpStep.value || Boolean(errorMessage.value))
const resendCooldown = ref(0)
let resendTimer: ReturnType<typeof setInterval> | undefined

const form = reactive({
  email: '',
  password: '',
  remember: false,
})
const otpState = reactive({ challengeId: '', maskedPhone: '', code: '' })

const startResendCooldown = () => {
  resendCooldown.value = 60
  if (resendTimer) clearInterval(resendTimer)
  resendTimer = setInterval(() => {
    resendCooldown.value -= 1
    if (resendCooldown.value <= 0 && resendTimer) clearInterval(resendTimer)
  }, 1000)
}

const finishLogin = async (session: import('~/composables/useSession').SessionUser) => {
  setSession(session)
  if (import.meta.client) window.localStorage.setItem('simanis.windows-mode', '0')
  await nextTick()
  await navigateTo(redirectTarget.value, { replace: true })
}

const redirectTarget = computed(() => {
  const redirect = route.query.redirect
  if (typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')) {
    return redirect
  }

  return '/dashboard'
})

const handleLogin = async () => {
  if (previewMode.value || pending.value) {
    return
  }

  pending.value = true
  errorMessage.value = ''

  try {
    if (otpStep.value) {
      if (otpState.code.length !== 6) {
        errorMessage.value = 'Masukkan 6 digit kode OTP.'
        return
      }
      const response = await business.auth.VerifyLoginOtp({ challenge_id: otpState.challengeId, otp: otpState.code }) as LoginResponse
      await finishLogin(response.data)
      return
    }

    const response = await business.auth.login({
      email: form.email,
      password: form.password,
    }) as LoginResponse

    if (response.data.otp_required && response.data.challenge_id) {
      otpState.challengeId = response.data.challenge_id
      otpState.maskedPhone = response.data.masked_phone || ''
      otpState.code = ''
      otpStep.value = true
      startResendCooldown()
      return
    }
    await finishLogin(response.data)
  } catch (error) {
    errorMessage.value = (error as { data?: { message?: string } })?.data?.message || 'Login gagal. Periksa email dan password.'
  } finally {
    pending.value = false
  }
}

const cancelOtp = () => {
  otpStep.value = false
  otpState.challengeId = ''
  otpState.code = ''
  errorMessage.value = ''
}

const resendOtp = async () => {
  if (pending.value || resendCooldown.value > 0) return
  pending.value = true
  errorMessage.value = ''
  try {
    const response = await business.auth.ResendLoginOtp({ challenge_id: otpState.challengeId }) as LoginResponse
    otpState.challengeId = response.data.challenge_id || otpState.challengeId
    otpState.maskedPhone = response.data.masked_phone || otpState.maskedPhone
    otpState.code = ''
    startResendCooldown()
  } catch (error) {
    errorMessage.value = (error as { data?: { message?: string } })?.data?.message || 'Gagal mengirim ulang OTP.'
  } finally {
    pending.value = false
  }
}

onBeforeUnmount(() => {
  if (resendTimer) clearInterval(resendTimer)
})
</script>

<style scoped>
.login-layout{position:relative;isolation:isolate;min-height:100svh;width:100%;background:#132c3d;padding:48px clamp(24px,5vw,88px);display:flex;align-items:center;gap:clamp(48px,6vw,100px);overflow:hidden}
.login-form-area{position:relative;z-index:2;width:420px;flex-shrink:0;min-width:0}
.login-visual{position:static;flex:1;min-width:0}
.login-visual :deep(.login-hero){position:static;isolation:auto;overflow:visible;min-height:0;height:auto;border-radius:0;background:transparent}
.login-visual :deep(.login-photo-collage),.login-visual :deep(.login-hero-shade){position:absolute;inset:0;z-index:-1}
.login-visual :deep(.login-hero-shade){background:linear-gradient(90deg,#08182588 0%,#08182520 45%,#08182580 100%),linear-gradient(0deg,#081825c9 0%,#08182522 65%)}
.login-visual :deep(.login-hero-content){padding:0;min-height:680px;height:auto;justify-content:flex-end}
.login-visual :deep(.login-hero-brand){margin-bottom:auto}
.login-visual :deep(.login-hero-story){padding-top:36px;max-width:720px}
.login-visual :deep(.login-hero-story h2){font-size:clamp(34px,3.4vw,54px);line-height:1.12}
.login-visual :deep(.login-hero-description){max-width:560px;font-size:14px}
.login-visual :deep(.login-hero-features){grid-template-columns:repeat(3,minmax(0,1fr))}
.login-visual :deep(.login-hero-feature){flex-direction:row;align-items:center}
.login-visual :deep(.login-hero-birthday){margin-top:20px;padding:20px}
.login-visual :deep(.birthday-people){max-height:140px}
@media(max-width:1100px){.login-layout{padding:36px 28px}.login-form-area{width:390px}.login-visual :deep(.login-hero-content){padding:0;min-height:680px}.login-visual :deep(.login-hero-features){display:none}.login-visual :deep(.login-hero-story h2){font-size:36px}.login-visual :deep(.login-hero-story){display:block}.login-visual :deep(.login-hero-description){display:block}.login-visual :deep(.login-hero-bottom){display:block}}
@media(max-width:767px){.login-layout{display:flex;flex-direction:column;gap:0;padding:28px 18px;overflow:visible}.login-form-area{width:100%;max-width:420px;order:2}.login-visual{position:static;display:contents}.login-visual :deep(.login-hero){position:static;min-height:0;height:auto;overflow:visible;width:100%;max-width:420px;margin-bottom:24px}.login-visual :deep(.login-photo-collage),.login-visual :deep(.login-hero-shade){position:fixed;inset:0;z-index:-1}.login-visual :deep(.login-hero-shade){background:linear-gradient(180deg,#08182560,#081825ac)}.login-visual :deep(.login-hero-content){padding:0;height:auto;min-height:0}.login-visual :deep(.login-hero-brand){margin-bottom:0}.login-visual :deep(.login-hero-story),.login-visual :deep(.login-hero-bottom){display:none}.login-visual :deep(.login-photo-controls){margin-top:12px}.login-visual :deep(.login-hero-birthday){margin-top:20px;padding:18px}.login-visual :deep(.birthday-people){max-height:180px}}
@media(max-width:380px){.login-layout{padding:20px 12px}.login-form-card{padding:24px 20px}}
.login-form-area,.login-visual :deep(.login-hero-content),.login-visual :deep(.login-hero-shade){transition:opacity .25s ease}
.login-layout--photo-focus .login-form-area,.login-layout--photo-focus .login-visual :deep(.login-hero-content){opacity:0;pointer-events:none;transition-duration:.8s}
.login-layout--photo-focus .login-visual :deep(.login-hero-shade){opacity:.15}
.photo-focus-hint{position:fixed;z-index:5;bottom:20px;left:50%;transform:translateX(-50%);width:max-content;max-width:calc(100% - 32px);border:1px solid #ffffff30;border-radius:999px;background:#08182599;padding:10px 18px;text-align:center;color:white;font-size:12px;pointer-events:none}
@media(prefers-reduced-motion:reduce){.login-form-area,.login-visual :deep(.login-hero-content),.login-visual :deep(.login-hero-shade){transition:none}}
</style>
