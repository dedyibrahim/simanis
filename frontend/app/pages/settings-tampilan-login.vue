<script setup lang="ts">
import { PhotoIcon, ArrowUpTrayIcon, ArrowPathIcon, CheckIcon, XMarkIcon, ArrowLeftIcon, ArrowRightIcon } from '@heroicons/vue/24/outline'
import type { LoginAppearance, LoginCollageImage } from '~/composables/useLoginAppearance'
definePageMeta({ middleware: ['auth', 'admin-only'] })
useHead({ title: 'Tampilan Login' })
const api = useApi()
const { appearance, photoUrl, load } = useLoginAppearance()
const form = reactive(defaultLoginAppearance())
const loading = ref(true), saving = ref(false), error = ref(''), message = ref('')
type GalleryItem = { key: string; id?: string; file?: File; url: string; position: 'top' | 'center' | 'bottom' }
const gallery = ref<GalleryItem[]>([])
const fileInput = ref<HTMLInputElement | null>(null)
const revoke = (item: GalleryItem) => { if (item.file) URL.revokeObjectURL(item.url) }
const clearGallery = () => { gallery.value.forEach(revoke); gallery.value = []; if (fileInput.value) fileInput.value.value = '' }
onBeforeUnmount(clearGallery)
const previewAppearance = computed<LoginAppearance>(() => ({ ...form }))
const previewPhotos = computed<LoginCollageImage[]>(() => gallery.value.map(item => ({ id: item.key, url: item.url, position: item.position })))
const uploadProgress = ref('')
const uploadId = () => 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => { const n = Math.floor(Math.random() * 16); return (c === 'x' ? n : (n & 3) | 8).toString(16) })
const hydrate = () => {
  clearGallery(); Object.assign(form, appearance.value)
  gallery.value = (appearance.value.photos || []).map(photo => ({ key: photo.id, id: photo.id, url: api.withBase(photo.path), position: photo.position }))
}
onMounted(async () => { try { await load(); hydrate() } catch { error.value = 'Pengaturan belum berhasil dimuat. Coba muat ulang halaman.' } finally { loading.value = false } })
const choose = (event: Event) => {
  const files = Array.from((event.target as HTMLInputElement).files || [])
  if (!files.length) return
  error.value = ''; message.value = ''; (event.target as HTMLInputElement).value = ''
  if (files.some(file => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024)) { error.value = 'Setiap foto harus JPG, PNG, atau WebP maksimal 2 MB.'; return }
  for (const file of files) gallery.value.push({ key: uploadId(), file, url: URL.createObjectURL(file), position: 'center' })
}
const remove = (index: number) => { const item = gallery.value[index]; if (item) revoke(item); gallery.value.splice(index, 1); message.value = '' }
const move = (index: number, direction: number) => { const target = index + direction; if (target < 0 || target >= gallery.value.length) return; const [item] = gallery.value.splice(index, 1); if (item) gallery.value.splice(target, 0, item); message.value = '' }
const resetPhoto = () => { clearGallery(); message.value = '' }
const undo = () => { hydrate(); error.value = ''; message.value = '' }
const save = async () => {
  if (saving.value || loading.value) return
  saving.value = true; error.value = ''; message.value = ''
  try {
    const pending = gallery.value.filter(item => item.file && !item.id)
    for (const [index, item] of pending.entries()) {
      uploadProgress.value = `Mengunggah foto ${index + 1} dari ${pending.length}...`
      const body = new FormData()
      for (const key of ['heading', 'description', 'caption', 'position'] as const) body.append(key, form[key])
      body.append('append_mode', '1'); body.append('upload_id', item.key)
      body.append('photos[]', item.file!); body.append('new_positions[0]', item.position)
      const response = await api.request<{ data: LoginAppearance }>('/auth/login-appearance', { method: 'POST', body })
      const saved = response.data.photos?.find(photo => photo.id === item.key)
      if (!saved) throw new Error('Foto belum terkonfirmasi tersimpan. Coba simpan kembali.')
      revoke(item); item.id = saved.id; item.url = api.withBase(saved.path); item.file = undefined
      appearance.value = response.data
    }
    uploadProgress.value = 'Menyimpan urutan dan tampilan...'
    const body = { ...form, gallery_mode: true, keep_photos: gallery.value.map(item => item.id!),
      photo_order: gallery.value.map(item => item.id!), photo_positions: Object.fromEntries(gallery.value.map(item => [item.id!, item.position])) }
    const response = await api.request<{ data: LoginAppearance; message: string }>('/auth/login-appearance', { method: 'POST', body })
    appearance.value = response.data; hydrate(); message.value = response.message
  } catch (cause) {
    error.value = (cause as { data?: { message?: string } })?.data?.message || (cause as Error)?.message || 'Penyimpanan belum selesai. Foto yang sudah diunggah tetap tersimpan; klik Simpan untuk melanjutkan.'
  } finally { saving.value = false; uploadProgress.value = '' }
}
</script><template>
  <div class="space-y-5">
    <SurfaceCard class="p-6"><p class="display-kicker">Identitas kantor</p><div class="mt-2 flex flex-wrap items-center justify-between gap-3"><div><h1 class="text-2xl font-semibold text-slate-900">Tampilan Login</h1><p class="mt-2 text-sm text-slate-500">Sambut tim dengan foto kantor dan pesan yang mencerminkan SIMANIS.</p></div><a href="/login?preview=1" target="_blank" rel="noopener" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Buka halaman login ↗</a></div></SurfaceCard>
    <p v-if="message" role="status" class="flex items-center gap-2 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700"><CheckIcon class="h-5 w-5" />{{ message }}</p>
    <p v-if="error" role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ error }}</p>
    <div class="grid items-start gap-6 xl:grid-cols-[minmax(320px,.85fr)_minmax(0,1.15fr)]">
      <SurfaceCard class="p-6"><form class="space-y-6" @submit.prevent="save"><fieldset :disabled="loading || saving" class="space-y-6 disabled:opacity-60"><div><h2 class="font-semibold text-slate-900">Foto latar login</h2><p class="mt-1 text-sm leading-relaxed text-slate-500">Kolase foto menjadi latar fullscreen. Susunan fotonya berganti otomatis setiap 8 detik. Atur urutan serta fokus setiap foto sambil melihat preview.</p>
<label class="mt-4 flex cursor-pointer flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 p-5 text-center transition hover:border-blue-400 focus-within:ring-2 focus-within:ring-blue-500"><PhotoIcon class="h-8 w-8 text-blue-600" /><span class="text-sm font-semibold text-slate-700">Tambah foto latar ({{ gallery.length }} foto)</span><span class="text-xs text-slate-500">Jumlah foto tidak dibatasi. JPG / PNG / WebP, maksimal 2 MB per foto. Unggahan diproses bertahap.</span><input ref="fileInput" type="file" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" aria-label="Tambah foto latar" @change="choose"><span class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold"><ArrowUpTrayIcon class="h-4 w-4" />Pilih beberapa foto</span></label>
<div v-if="gallery.length" class="mt-4 max-h-[600px] space-y-3 overflow-y-auto pr-1"><div v-for="(item, index) in gallery" :key="item.key" class="flex gap-3 rounded-xl border border-slate-200 p-3"><img :src="item.url" :alt="`Preview foto ${index + 1}`" loading="lazy" class="h-24 w-20 shrink-0 rounded-lg object-cover" :style="{ objectPosition: item.position }"><div class="min-w-0 flex-1"><div class="flex items-center justify-between gap-2"><p class="truncate text-sm font-semibold">Foto {{ index + 1 }}<span v-if="item.file" class="ml-1 text-xs font-normal text-blue-600">Baru</span></p><button type="button" :aria-label="`Hapus foto ${index + 1}`" class="rounded-lg p-1.5 text-red-600 hover:bg-red-50" @click="remove(index)"><XMarkIcon class="h-4 w-4" /></button></div><label class="mt-2 block text-xs text-slate-500">Fokus foto {{ index + 1 }}<select v-model="item.position" class="mt-1 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-700"><option value="top">Bagian atas</option><option value="center">Bagian tengah</option><option value="bottom">Bagian bawah</option></select></label><div class="mt-2 flex gap-2"><button type="button" :disabled="index === 0" :aria-label="`Majukan foto ${index + 1}`" class="rounded border border-slate-300 p-1 disabled:opacity-30" @click="move(index, -1)"><ArrowLeftIcon class="h-3 w-3" /></button><button type="button" :disabled="index === gallery.length - 1" :aria-label="`Mundurkan foto ${index + 1}`" class="rounded border border-slate-300 p-1 disabled:opacity-30" @click="move(index, 1)"><ArrowRightIcon class="h-3 w-3" /></button></div></div></div></div>
<p v-if="gallery.length === 1" class="mt-3 text-xs text-amber-700">Satu foto menjadi latar tetap. Tambahkan foto lain untuk pergantian otomatis.</p><p v-if="!gallery.length" class="mt-3 text-xs text-slate-500">Foto bawaan digunakan jika kolase kosong.</p><button type="button" class="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-slate-800" @click="resetPhoto"><ArrowPathIcon class="h-4 w-4" />Gunakan foto bawaan</button>
</div>
<div class="border-t border-slate-200 pt-5"><h2 class="font-semibold text-slate-900">Typography &amp; pesan</h2><label class="mt-4 block text-sm font-medium text-slate-700">Judul utama<textarea v-model="form.heading" rows="3" maxlength="120" required class="mt-2 w-full rounded-xl border border-slate-300 p-3"></textarea><span class="text-xs font-normal text-slate-500">Gunakan Enter untuk mengatur baris judul.</span></label><label class="mt-4 block text-sm font-medium text-slate-700">Deskripsi<textarea v-model="form.description" rows="3" maxlength="300" required class="mt-2 w-full rounded-xl border border-slate-300 p-3"></textarea></label><label class="mt-4 block text-sm font-medium text-slate-700">Pesan penutup<input v-model="form.caption" maxlength="160" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label></div></fieldset><div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 pt-5"><button type="button" :disabled="loading || saving" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold disabled:opacity-50" @click="undo">Batalkan perubahan</button><button type="submit" :disabled="loading || saving" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">{{ saving ? uploadProgress || 'Menyimpan...' : 'Simpan tampilan' }}</button></div></form></SurfaceCard>
      <div class="space-y-3"><div class="flex items-center justify-between px-1"><p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Preview langsung</p><span class="text-xs text-slate-500">{{ loading ? 'Memuat...' : 'Perubahan belum diterapkan sebelum disimpan' }}</span></div><LoginHero fullscreen :shuffle="false" :appearance="previewAppearance" :photo-url="gallery.length ? photoUrl : '/images/login-simanis-bg.jpeg'" :photos="previewPhotos" /><p class="px-1 text-xs leading-relaxed text-slate-500">Ucapan ulang tahun otomatis mengikuti tanggal lahir dan foto profil di Data User. Pengaturan foto latar berlaku untuk halaman login seluruh pengguna. Hanya Admin dan Super Admin yang dapat mengubahnya.</p></div>
    </div>
  </div>
</template>