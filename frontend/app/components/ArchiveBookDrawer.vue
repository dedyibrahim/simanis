<script setup lang="ts">
import type { ArchiveBookDetail, ArchiveKind, ArchiveDocument } from '~/types/archive'
const props = defineProps<{ open: boolean; kind: ArchiveKind; bookId: string; canManage: boolean }>()
const emit = defineEmits<{ close: []; changed: [] }>()
const archive = useArchiveManagement()
const business = useLegacyBusiness()
const detail = ref<ArchiveBookDetail | null>(null)
const loading = ref(false)
const busy = ref(false)
const error = ref('')
const message = ref('')
const due = ref(archiveToday())
const reason = ref('')
const preview = reactive({ url: '', name: '', type: '' })
let version = 0
const closePreview = () => { if (preview.url) URL.revokeObjectURL(preview.url); preview.url = ''; preview.name = ''; preview.type = '' }
const load = async () => {
  const current = ++version
  loading.value = true; detail.value = null; error.value = ''; message.value = ''
  try {
    const response = await archive.request<ArchiveBookDetail>(`/books/${props.kind}/${encodeURIComponent(props.bookId)}`)
    if (current === version) detail.value = response.data
  } catch (cause) { if (current === version) error.value = archiveError(cause) }
  finally { if (current === version) loading.value = false }
}
watch(() => [props.open, props.bookId, props.kind], () => { closePreview(); if (props.open && props.bookId) void load(); else { version++; detail.value = null } }, { immediate: true })
onBeforeUnmount(closePreview)
const openDocument = async (document: ArchiveDocument) => {
  if (busy.value) return
  busy.value = true; error.value = ''; message.value = ''
  try {
    const response = await business.documentAccess.requestDownload({ ...document, note: 'Akses dari Manajemen Minuta/Warkah' }) as { message?: string; data?: { approved?: boolean; request_id?: number } }
    if (!response.data?.approved || !response.data.request_id) { message.value = response.message || 'Menunggu persetujuan akses dokumen dari Admin.'; return }
    const blob = await archive.file(business.documentAccess.downloadUrl(response.data.request_id))
    closePreview(); preview.url = URL.createObjectURL(blob); preview.name = document.display_name; preview.type = blob.type
  } catch (cause) { error.value = archiveError(cause) }
  finally { busy.value = false }
}
const loan = async () => {
  if (!detail.value?.archive?.id || busy.value || !reason.value.trim()) return
  busy.value = true; error.value = ''
  try { await archive.request(`/records/${detail.value.archive.id}/loan`, 'POST', { due: due.value, reason: reason.value }); await load(); emit('changed') }
  catch (cause) { error.value = archiveError(cause) }
  finally { busy.value = false }
}
const returnLoan = async () => {
  if (!detail.value?.active_loan || busy.value) return
  busy.value = true
  try { await archive.request(`/loans/${detail.value.active_loan.id}/return`, 'POST'); await load(); emit('changed') }
  catch (cause) { error.value = archiveError(cause) }
  finally { busy.value = false }
}
const money = (value: string | number | null | undefined) => value == null ? '-' : new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value))
</script>
<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-[90] flex justify-end bg-slate-950/60" @click.self="emit('close')">
      <section role="dialog" aria-modal="true" aria-labelledby="archive-book-title" class="flex h-full w-full max-w-4xl flex-col bg-white text-slate-900 shadow-2xl">
        <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
          <div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ archiveKindName(kind) }}</p><h2 id="archive-book-title" class="truncate text-xl font-semibold">Akta {{ detail?.book.number || bookId }} · {{ detail?.book.date || '' }}</h2></div>
          <button type="button" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold" @click="emit('close')">Tutup</button>
        </header>
        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5">
          <p v-if="loading" class="text-sm text-slate-500">Memuat informasi repertorium...</p>
          <p v-if="error" role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ error }}</p>
          <p v-if="message" role="status" class="rounded-xl bg-blue-50 p-3 text-sm text-blue-700">{{ message }}</p>
          <template v-if="detail">
            <div class="rounded-2xl border border-slate-200 p-4"><h3 class="font-semibold">{{ detail.book.title || 'Informasi akta' }}</h3><p class="mt-2 text-sm text-slate-500">Status fisik: {{ archiveStatusName(detail.archive?.status) }}</p><p v-if="detail.archive" class="mt-1 text-sm">Diserahkan: {{ detail.archive.sender_name || '-' }} · {{ detail.archive.submitted_at }}<br>Diperiksa: {{ detail.archive.receiver_name || '-' }} · {{ detail.archive.received_at || '-' }}</p><p v-if="detail.archive?.note" class="mt-2 text-sm text-amber-700">{{ detail.archive.note }}</p></div>
            <div><h3 class="mb-2 font-semibold">Penghadap</h3><ul class="space-y-2"><li v-for="(person, index) in detail.participants" :key="index" class="rounded-xl border border-slate-200 p-3 text-sm"><strong>{{ person.nama_client }}</strong> · {{ person.kedudukan }}<span v-if="person.represented_name"> · Mewakili {{ person.represented_name }}</span></li></ul><p v-if="!detail.participants.length" class="text-sm text-slate-500">Data penghadap belum tersedia pada buku akta.</p></div>
            <div v-if="kind === 'ppat'" class="rounded-2xl border border-slate-200 p-4"><h3 class="mb-3 font-semibold">Objek &amp; transaksi PPAT</h3><dl class="grid gap-3 text-sm sm:grid-cols-2"><div><dt class="text-slate-500">Nomor hak</dt><dd>{{ detail.book.no_hak_milik || '-' }}</dd></div><div><dt class="text-slate-500">Nilai transaksi</dt><dd>Rp {{ money(detail.book.harga_transaksi) }}</dd></div><div><dt class="text-slate-500">Luas tanah / bangunan</dt><dd>{{ detail.book.luas_tanah || '-' }} / {{ detail.book.luas_bangunan || '-' }} m²</dd></div><div><dt class="text-slate-500">NOP</dt><dd>{{ detail.book.nop || '-' }}</dd></div></dl></div>
            <div v-if="detail.job" class="rounded-xl bg-slate-50 p-4 text-sm"><p class="font-semibold">Pekerjaan terkait: {{ detail.job.title }}</p><NuxtLink class="mt-2 inline-block font-semibold text-blue-600" :to="`/buat-kerjaan?work_item=${detail.job.id}`">Buka operasional kantor →</NuxtLink></div>
            <div><h3 class="font-semibold">Dokumen akta &amp; pendukung</h3><p class="mt-1 text-xs text-slate-500">Akses file mengikuti persetujuan dokumen SIMANIS. File yang sama tidak perlu diunggah kembali.</p><ul class="mt-3 space-y-2"><li v-for="(document, index) in detail.documents" :key="index" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3"><div class="min-w-0"><p class="break-words text-sm font-medium">{{ document.display_name }}</p><p class="text-xs text-slate-500">{{ document.source }}</p></div><button type="button" :disabled="busy" class="shrink-0 rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-700 disabled:opacity-50" @click="openDocument(document)">Buka / minta akses</button></li></ul><p v-if="!detail.documents.length" class="mt-3 text-sm text-slate-500">Belum ada dokumen terkait. Unggah melalui modul akta/client yang bersangkutan.</p></div>
            <div v-if="detail.archive?.status === 'received'" class="rounded-2xl border border-slate-200 p-4"><h3 class="font-semibold">Peminjaman fisik</h3><template v-if="detail.active_loan"><p class="mt-2 text-sm">Dipinjam {{ detail.active_loan.nama_peminjam }} · Kembali {{ detail.active_loan.tanggal_kembali }}</p><button v-if="canManage" type="button" :disabled="busy" class="mt-3 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50" @click="returnLoan">Konfirmasi fisik sudah kembali</button></template><div v-else class="mt-3 grid gap-3 sm:grid-cols-2"><label class="text-sm">Tanggal kembali<input v-model="due" type="date" :min="archiveToday()" class="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3"></label><label class="text-sm">Keperluan<input v-model="reason" type="text" maxlength="500" class="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3"></label><button type="button" :disabled="busy || !reason.trim() || !due" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50 sm:col-span-2" @click="loan">Catat peminjaman atas nama saya</button></div></div>
            <div><h3 class="font-semibold">Riwayat fisik dokumen</h3><ol class="mt-3 space-y-2"><li v-for="event in detail.history" :key="event.id" class="border-l-2 border-blue-200 pl-3 text-sm"><p>{{ archiveEventName(event.action) }} · {{ event.actor_name || 'Pengguna lama' }}</p><p class="text-xs text-slate-500">{{ event.created_at }}</p></li></ol><p v-if="!detail.history.length" class="mt-2 text-sm text-slate-500">Belum ada serah terima yang dicatat.</p></div>
          </template>
        </div>
      </section>
    </div>
    <section v-if="preview.url" role="dialog" aria-modal="true" aria-label="Pratinjau dokumen arsip" class="fixed inset-0 z-[100] flex flex-col bg-slate-950 text-white"><header class="flex items-center justify-between gap-3 border-b border-white/20 p-4"><h2 class="truncate font-semibold">{{ preview.name }}</h2><div class="flex shrink-0 gap-2"><a :href="preview.url" :download="preview.name" class="rounded-lg border border-white/30 px-3 py-2 text-sm">Unduh</a><button type="button" class="rounded-lg border border-white/30 px-3 py-2 text-sm" @click="closePreview">Tutup preview</button></div></header><div class="min-h-0 flex-1 p-3"><img v-if="preview.type.startsWith('image/')" :src="preview.url" :alt="preview.name" class="h-full w-full object-contain"><iframe v-else-if="preview.type === 'application/pdf'" :src="preview.url" class="h-full w-full rounded-xl bg-white" title="Dokumen arsip"></iframe><p v-else class="p-4 text-sm">Pratinjau format ini tidak tersedia. Gunakan tombol Unduh.</p></div></section>
  </Teleport>
</template>
