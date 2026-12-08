<script setup lang="ts">
import type { ArchiveBundle } from '~/types/archive'
const props = defineProps<{ open: boolean; bundles: ArchiveBundle[] }>()
const emit = defineEmits<{ close: []; generated: [] }>()
const archive = useArchiveManagement()
const form = reactive({ type: 'combined', copies: 1, width: 80, height: 170 })
const busy = ref(false)
const error = ref('')
const previewUrl = ref('')
const resetPreview = () => { if (previewUrl.value) URL.revokeObjectURL(previewUrl.value); previewUrl.value = '' }
watch(() => form.type, (type) => { const size = type === 'content' ? [135, 180] : type === 'spine' ? [60, 80] : [80, 170]; form.width = size[0]!; form.height = size[1]!; resetPreview() })
watch(() => props.open, () => { error.value = ''; if (!props.open) resetPreview() })
onBeforeUnmount(resetPreview)
const generate = async () => {
  if (busy.value || !props.bundles.length) return
  busy.value = true; error.value = ''
  try { const blob = await archive.pdf({ ...form, bundles: props.bundles.map(b => b.public_id) }); resetPreview(); previewUrl.value = URL.createObjectURL(blob); emit('generated') }
  catch (cause) {
    const body = (cause as { data?: Blob })?.data
    if (body instanceof Blob) { try { error.value = JSON.parse(await body.text()).message || 'Gagal membuat PDF label.' } catch { error.value = 'Gagal membuat PDF label.' } }
    else error.value = archiveError(cause)
  } finally { busy.value = false }
}
</script>
<template>
  <Teleport to="body">
    <section v-if="open" role="dialog" aria-modal="true" aria-labelledby="archive-print-title" class="fixed inset-0 z-[95] flex flex-col bg-white text-slate-900">
      <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4"><div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Cetak A4 landscape</p><h2 id="archive-print-title" class="text-xl font-semibold">Label Minuta &amp; Warkah</h2></div><button type="button" :disabled="busy" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold disabled:opacity-50" @click="emit('close')">Tutup</button></header>
      <div class="grid min-h-0 flex-1 overflow-y-auto lg:grid-cols-[340px_1fr]">
        <aside class="space-y-4 border-r border-slate-200 p-5">
          <p class="text-sm">{{ bundles.length }} bundel dipilih. Nomor punggung Notaris dan PPAT tetap memakai urutan masing-masing.</p>
          <ul class="max-h-32 overflow-y-auto text-sm text-slate-600"><li v-for="bundle in bundles" :key="bundle.public_id">{{ archiveKindName(bundle.kind) }} {{ bundle.number }} · {{ bundle.period }}</li></ul>
          <label class="block text-sm font-medium">Jenis label<select v-model="form.type" class="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3"><option value="content">Label isi bundel</option><option value="spine">Nomor punggung &amp; QR</option><option value="combined">Label gabungan &amp; QR</option></select></label>
          <label class="block text-sm font-medium">Salinan per bundel<input v-model.number="form.copies" type="number" min="1" max="20" class="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3"></label>
          <div class="grid grid-cols-2 gap-3"><label class="text-sm font-medium">Lebar (mm)<input v-model.number="form.width" type="number" min="60" max="274" class="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3"></label><label class="text-sm font-medium">Tinggi (mm)<input v-model.number="form.height" type="number" min="80" max="187" class="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3"></label></div>
          <p class="text-xs text-slate-500">Gunakan skala cetak 100% / Actual size. Garis putus-putus membantu pemotongan. PDF hanya memuat bundel yang isinya sudah ditetapkan.</p>
          <p v-if="error" role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ error }}</p>
          <button type="button" :disabled="busy || !bundles.length || form.copies < 1 || form.copies > 20" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white disabled:opacity-50" @click="generate">{{ busy ? 'Membuat PDF...' : 'Buat / perbarui preview PDF' }}</button>
          <a v-if="previewUrl" :href="previewUrl" download="Label-Minuta-Warkah.pdf" class="block rounded-xl border border-blue-200 px-4 py-3 text-center text-sm font-semibold text-blue-700">Unduh PDF</a>
        </aside>
        <div class="min-h-[400px] bg-slate-100 p-3"><iframe v-if="previewUrl" :src="previewUrl" title="Preview label A4" class="h-full min-h-[70vh] w-full rounded-xl border-0 bg-white"></iframe><div v-else class="flex h-full min-h-80 items-center justify-center p-8 text-center text-sm text-slate-500">Pilih jenis dan ukuran label, lalu buat preview. QR mengarah ke halaman bundel SIMANIS dan tetap memerlukan login.</div></div>
      </div>
    </section>
  </Teleport>
</template>
