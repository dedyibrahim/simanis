<script setup lang="ts">
import { PhotoIcon, ArrowUpTrayIcon, ArrowPathIcon, CheckIcon } from '@heroicons/vue/24/outline'
import type { LoginAppearance } from '~/composables/useLoginAppearance'
definePageMeta({ middleware: ['auth', 'admin-only'] })
useHead({ title: 'Tampilan Login' })
const api = useApi()
const { appearance, photoUrl, load } = useLoginAppearance()
const form = reactive(defaultLoginAppearance())
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const message = ref('')
const file = ref<File | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)
const previewUrl = ref('')
const removePhoto = ref(false)
const clearFile = () => { if (previewUrl.value) URL.revokeObjectURL(previewUrl.value); previewUrl.value = ''; file.value = null; if (fileInput.value) fileInput.value.value = '' }
onBeforeUnmount(clearFile)
const previewAppearance = computed<LoginAppearance>(() => ({ ...form }))
const previewPhoto = computed(() => previewUrl.value || (removePhoto.value ? '/images/login-simanis-bg.jpeg' : photoUrl.value))
const hydrate = () => { Object.assign(form, appearance.value); removePhoto.value = false; clearFile() }
onMounted(async () => { try { await load(); hydrate() } catch { error.value = 'Pengaturan belum berhasil dimuat. Coba muat ulang halaman.' } finally { loading.value = false } })
const choose = (event: Event) => {
  const selected = (event.target as HTMLInputElement).files?.[0]
  if (!selected) return
  error.value = ''; message.value = ''
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(selected.type) || selected.size > 2 * 1024 * 1024) { error.value = 'Gunakan JPG, PNG, atau WebP maksimal 2 MB.'; (event.target as HTMLInputElement).value = ''; return }
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  file.value = selected; previewUrl.value = URL.createObjectURL(selected); removePhoto.value = false
}
const resetPhoto = () => { clearFile(); removePhoto.value = true; message.value = '' }
const undo = () => { hydrate(); error.value = ''; message.value = '' }
const save = async () => {
  if (saving.value || loading.value) return
  saving.value = true; error.value = ''; message.value = ''
  const body = new FormData()
  for (const key of ['heading', 'description', 'caption', 'position'] as const) body.append(key, form[key])
  body.append('remove_photo', removePhoto.value ? '1' : '0')
  if (file.value) body.append('photo', file.value)
  try { const response = await api.request<{ data: LoginAppearance; message: string }>('/auth/login-appearance', { method: 'POST', body }); appearance.value = response.data; hydrate(); message.value = response.message }
  catch (cause) { error.value = (cause as { data?: { message?: string } })?.data?.message || 'Pengaturan belum berhasil disimpan.' }
  finally { saving.value = false }
}
</script>
<template>
  <div class="space-y-5">
    <SurfaceCard class="p-6"><p class="display-kicker">Identitas kantor</p><div class="mt-2 flex flex-wrap items-center justify-between gap-3"><div><h1 class="text-2xl font-semibold text-slate-900">Tampilan Login</h1><p class="mt-2 text-sm text-slate-500">Sambut tim dengan foto kantor dan pesan yang mencerminkan SIMANIS.</p></div><a href="/login?preview=1" target="_blank" rel="noopener" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Buka halaman login ↗</a></div></SurfaceCard>
    <p v-if="message" role="status" class="flex items-center gap-2 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700"><CheckIcon class="h-5 w-5" />{{ message }}</p>
    <p v-if="error" role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ error }}</p>
    <div class="grid items-start gap-6 xl:grid-cols-[minmax(320px,.85fr)_minmax(0,1.15fr)]">
      <SurfaceCard class="p-6"><form class="space-y-6" @submit.prevent="save"><fieldset :disabled="loading || saving" class="space-y-6 disabled:opacity-60"><div><h2 class="font-semibold text-slate-900">Foto utama</h2><p class="mt-1 text-sm leading-relaxed text-slate-500">Gunakan foto tim atau suasana kantor. Foto landscape memberi ruang lebih untuk typography.</p><label class="mt-4 flex cursor-pointer flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 p-6 text-center transition hover:border-blue-400 hover:bg-blue-50 focus-within:ring-2 focus-within:ring-blue-500"><span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-blue-600 shadow-sm"><PhotoIcon class="h-6 w-6" /></span><span class="text-sm font-semibold text-slate-700">{{ file ? file.name : 'Pilih foto kantor' }}</span><span class="text-xs text-slate-500">JPG, PNG, WebP · Maks. 2 MB · Maks. 6000 × 6000 px</span><input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" aria-label="Pilih foto kantor" @change="choose"><span class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700"><ArrowUpTrayIcon class="h-4 w-4" />{{ file ? 'Ganti pilihan foto' : 'Pilih file' }}</span></label><button type="button" class="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-slate-800" @click="resetPhoto"><ArrowPathIcon class="h-4 w-4" />Gunakan foto bawaan</button><p v-if="removePhoto" class="mt-2 text-xs text-amber-700">Foto bawaan akan digunakan setelah disimpan.</p></div><label class="block text-sm font-medium text-slate-700">Posisi foto<select v-model="form.position" class="mt-2 h-11 w-full rounded-xl border border-slate-300 bg-white px-3"><option value="top">Fokus bagian atas</option><option value="center">Fokus bagian tengah</option><option value="bottom">Fokus bagian bawah</option></select><span class="mt-2 block text-xs font-normal text-slate-500">Pilih posisi agar wajah tim tetap terlihat saat foto dipotong.</span></label><div class="border-t border-slate-200 pt-5"><h2 class="font-semibold text-slate-900">Typography &amp; pesan</h2><label class="mt-4 block text-sm font-medium text-slate-700">Judul utama<textarea v-model="form.heading" rows="3" maxlength="120" required class="mt-2 w-full rounded-xl border border-slate-300 p-3"></textarea><span class="text-xs font-normal text-slate-500">Gunakan Enter untuk mengatur baris judul.</span></label><label class="mt-4 block text-sm font-medium text-slate-700">Deskripsi<textarea v-model="form.description" rows="3" maxlength="300" required class="mt-2 w-full rounded-xl border border-slate-300 p-3"></textarea></label><label class="mt-4 block text-sm font-medium text-slate-700">Pesan penutup<input v-model="form.caption" maxlength="160" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label></div></fieldset><div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 pt-5"><button type="button" :disabled="loading || saving" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold disabled:opacity-50" @click="undo">Batalkan perubahan</button><button type="submit" :disabled="loading || saving" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">{{ saving ? 'Menyimpan...' : 'Simpan tampilan' }}</button></div></form></SurfaceCard>
      <div class="space-y-3"><div class="flex items-center justify-between px-1"><p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Preview langsung</p><span class="text-xs text-slate-500">{{ loading ? 'Memuat...' : 'Perubahan belum diterapkan sebelum disimpan' }}</span></div><LoginHero :appearance="previewAppearance" :photo-url="previewPhoto" /><p class="px-1 text-xs leading-relaxed text-slate-500">Pengaturan berlaku untuk halaman login seluruh pengguna. Hanya Admin dan Super Admin yang dapat mengubahnya.</p></div>
    </div>
  </div>
</template>