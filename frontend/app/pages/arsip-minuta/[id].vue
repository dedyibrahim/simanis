<script setup lang="ts">
import type { ArchiveBundleDetail, ArchiveMeta, ArchiveRecord, ArchivePage } from '~/types/archive'
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Detail bundel arsip' })
const route = useRoute()
const archive = useArchiveManagement()
const { confirmAction } = useAppDialog()
const detail = ref<ArchiveBundleDetail | null>(null)
const meta = ref<ArchiveMeta | null>(null)
const error = ref('')
const busy = ref(false)
const loading = ref(true)
const printing = ref(false)
const editing = ref(false)
const location = ref('')
const choices = ref<ArchiveRecord[]>([])
const selected = ref<number[]>([])
const allowGaps = ref(false)
const physical = ref(false)
const drawer = reactive({ open: false, bookId: '' })
const bundle = computed(() => detail.value?.bundle)
const members = computed(() => choices.value.filter(r => selected.value.includes(Number(r.record_id || r.id))))
const gaps = computed(() => { const nums = members.value.map(r => Number(r.number)); return nums.length > 0 && Math.max(...nums) - Math.min(...nums) + 1 !== nums.length })
const load = async () => { loading.value = true; error.value = ''; try { meta.value = await archive.loadMeta(); detail.value = (await archive.request<ArchiveBundleDetail>(`/bundles/${encodeURIComponent(String(route.params.id))}`)).data } catch (cause) { error.value = archiveError(cause) } finally { loading.value = false } }
onMounted(load)
const edit = async () => {
  if (!bundle.value || busy.value) return
  busy.value = true; error.value = ''
  try {
    const b = bundle.value
    const available: ArchiveRecord[] = []
    let page = 1, last = 1
    do { const result = await archive.request<ArchivePage<ArchiveRecord>>(`/records?kind=${b.kind}&period=${b.period}&status=unbundled&page=${page}`); available.push(...result.data.data); last = result.data.last_page; page++ } while (page <= last)
    choices.value = [...(detail.value?.records || []).map(r => ({ ...r, record_id: r.id })), ...available]
    selected.value = (detail.value?.records || []).map(r => Number(r.id))
    location.value = b.location; allowGaps.value = false; physical.value = false; editing.value = true
  } catch (cause) { error.value = archiveError(cause) } finally { busy.value = false }
}
const save = async () => { if (!bundle.value || busy.value || !physical.value) return; busy.value = true; error.value = ''; try { await archive.request(`/bundles/${bundle.value.public_id}`, 'PUT', { ids: selected.value, location: location.value, allow_gaps: allowGaps.value }); editing.value = false; await load() } catch (cause) { error.value = archiveError(cause) } finally { busy.value = false } }
const changeState = async (action: 'finalize' | 'dissolve') => {
  if (!bundle.value || busy.value) return
  const message = action === 'finalize' ? 'Saya sudah memeriksa isi fisik dan daftar akta bundel ini. Tetapkan isi agar label dapat dicetak?' : 'Lepaskan seluruh akta dari bundel ini? Riwayat dan nomor punggung tetap disimpan. Nomor ini tidak akan digunakan kembali.'
  if (!await confirmAction(message, { title: action === 'finalize' ? 'Tetapkan isi bundel' : 'Bubarkan bundel' })) return
  busy.value = true; error.value = ''; try { await archive.request(`/bundles/${bundle.value.public_id}/${action}`, 'POST'); await load() } catch (cause) { error.value = archiveError(cause) } finally { busy.value = false }
}
</script>
<template>
  <div class="space-y-5">
    <NuxtLink to="/arsip-minuta" class="inline-flex text-sm font-semibold text-blue-600">← Minuta &amp; Warkah</NuxtLink>
    <p v-if="error && !editing" role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ error }}</p>
    <p v-if="loading" class="p-6 text-slate-500">Memuat detail bundel...</p>
    <template v-if="bundle">
      <SurfaceCard class="p-6"><p class="display-kicker">{{ archiveKindName(bundle.kind) }}</p><div class="mt-2 flex flex-wrap items-center justify-between gap-4"><h1 class="text-3xl font-semibold text-slate-900">Bundel {{ bundle.kind === 'notaris' ? 'M' : 'W' }}-{{ bundle.number }}</h1><span class="rounded-full bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700">{{ archiveStatusName(bundle.state) }}</span></div><p class="mt-3 text-slate-600">{{ bundle.period }} · No. {{ bundle.range }} · {{ bundle.count }} akta</p><p class="mt-2 text-sm text-slate-500">Lokasi: {{ bundle.location || 'Belum ditentukan' }} · Versi isi {{ bundle.revision }}</p><div v-if="meta?.can_manage && bundle.state !== 'retired'" class="mt-5 flex flex-wrap gap-2"><button type="button" :disabled="busy" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold" @click="edit">Ubah isi / lokasi</button><button v-if="bundle.state === 'draft'" type="button" :disabled="busy" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white" @click="changeState('finalize')">Tetapkan isi bundel</button><button v-if="bundle.state === 'final'" type="button" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white" @click="printing = true">Cetak label &amp; QR</button><button type="button" :disabled="busy" class="rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-600" @click="changeState('dissolve')">Bubarkan bundel</button></div><p v-if="bundle.state === 'draft'" class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Periksa isi fisik sebelum menetapkan bundel. Label versi sebelumnya perlu diganti jika isi berubah.</p><div class="mt-4 flex flex-wrap gap-3 text-xs text-slate-500"><span v-for="(label, type) in { content: 'Label isi', spine: 'Label punggung', combined: 'Label gabungan' }" :key="type">{{ label }}: {{ bundle.printed_revisions[type] === bundle.revision ? 'PDF versi ini sudah dibuat' : 'belum dibuat untuk versi ini' }}</span></div></SurfaceCard>
      <SurfaceCard class="overflow-hidden"><div class="border-b border-slate-200 p-5"><h2 class="font-semibold text-slate-900">Daftar minuta / warkah</h2><p class="mt-1 text-sm text-slate-500">Buka detail untuk informasi repertorium, penghadap dan dokumen pendukung.</p></div><div class="overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-4">Nomor akta</th><th class="p-4">Tanggal</th><th class="p-4">Penerimaan fisik</th><th class="p-4">Peminjaman</th><th class="p-4">Aksi</th></tr></thead><tbody class="divide-y divide-slate-200"><tr v-for="record in detail?.records" :key="record.id"><td class="p-4 font-semibold">{{ record.number }}</td><td class="p-4">{{ record.date }}</td><td class="p-4">{{ record.receiver_name || '-' }}<p class="mt-1 text-xs text-slate-500">{{ record.received_at }}</p></td><td class="p-4"><span v-if="record.active_loan" class="text-amber-700">Dipinjam {{ record.active_loan.nama_peminjam }}</span><span v-else class="text-emerald-700">Tersimpan</span></td><td class="p-4"><button type="button" class="rounded-xl border border-slate-300 px-3 py-2 font-semibold" @click="drawer.bookId = record.book_id; drawer.open = true">Detail &amp; dokumen</button></td></tr><tr v-if="!detail?.records.length"><td colspan="5" class="p-8 text-center text-slate-500">Bundel tidak memiliki anggota aktif.</td></tr></tbody></table></div></SurfaceCard>
      <SurfaceCard class="p-5"><h2 class="font-semibold">Riwayat bundel</h2><ol class="mt-4 divide-y divide-slate-200"><li v-for="event in detail?.history" :key="event.id" class="py-3 text-sm"><p class="font-medium">{{ archiveEventName(event.action) }}</p><p class="mt-1 text-xs text-slate-500">{{ event.actor_name || '-' }} · {{ event.created_at }}</p></li></ol></SurfaceCard>
      <ArchiveBookDrawer :open="drawer.open" :kind="bundle.kind" :book-id="drawer.bookId" :can-manage="Boolean(meta?.can_manage)" @close="drawer.open = false" @changed="load" />
      <ArchivePrintDialog :open="printing" :bundles="[bundle]" @close="printing = false" @generated="load" />
    </template>
    <Teleport to="body"><div v-if="editing" class="fixed inset-0 z-[85] flex items-center justify-center bg-slate-950/60 p-4"><section role="dialog" aria-modal="true" aria-labelledby="bundle-edit-title" class="flex max-h-[92vh] w-full max-w-3xl flex-col rounded-2xl bg-white text-slate-900"><div class="space-y-3 border-b border-slate-200 p-5"><h2 id="bundle-edit-title" class="text-xl font-semibold">Ubah isi &amp; lokasi bundel</h2><p class="text-sm text-slate-500">Pilihan hanya dari akta diterima pada bulan dan tahun yang sama. Maksimal 100 akta.</p><p v-if="error" role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ error }}</p><label class="block text-sm">Lokasi<input v-model="location" maxlength="191" class="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3"></label></div><div class="min-h-0 flex-1 overflow-y-auto p-5"><label v-for="record in choices" :key="record.book_id" class="flex items-start gap-3 border-b border-slate-100 py-3 text-sm"><input v-model="selected" type="checkbox" :value="Number(record.record_id || record.id)" class="mt-1"><span><strong>No. {{ record.number }}</strong> · {{ record.date }}<span class="block text-slate-500">{{ record.title || record.note || '-' }}</span><span v-if="record.active_loan" class="block text-amber-700">Sedang dipinjam; tidak dapat dikeluarkan dari bundel.</span></span></label></div><div class="space-y-3 border-t border-slate-200 p-5"><p class="text-sm">{{ selected.length }} akta dipilih</p><label v-if="gaps" class="flex gap-2 text-sm text-amber-800"><input v-model="allowGaps" type="checkbox">Nomor tidak berurutan; gunakan daftar nomor sebenarnya pada label.</label><label class="flex gap-2 text-sm"><input v-model="physical" type="checkbox">Saya sudah memeriksa kesesuaian isi fisik.</label><div class="flex justify-end gap-2"><button type="button" :disabled="busy" class="rounded-xl border border-slate-300 px-4 py-2" @click="editing = false">Batal</button><button type="button" :disabled="busy || !physical || !selected.length || selected.length > 100 || (gaps && !allowGaps)" class="rounded-xl bg-blue-600 px-4 py-2 font-semibold text-white disabled:opacity-40" @click="save">{{ busy ? 'Menyimpan...' : 'Simpan perubahan' }}</button></div></div></section></div></Teleport>
  </div>
</template>