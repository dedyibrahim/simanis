<script setup lang="ts">
import { DocumentTextIcon, CalendarDaysIcon, ArchiveBoxIcon, BuildingOffice2Icon } from '@heroicons/vue/24/outline'
import type { LoginAppearance, LoginCollageImage } from '~/composables/useLoginAppearance'
const props = withDefaults(defineProps<{ appearance: LoginAppearance; photoUrl: string; photos?: LoginCollageImage[]; fullscreen?: boolean; backgroundOnly?: boolean; shuffle?: boolean }>(), { shuffle: true })
const gallery = computed(() => props.photos?.length ? props.photos : [{ id: 'default', url: props.photoUrl, position: props.appearance.position }])
const failed = ref<string[]>([])
const activePhoto = ref(0)
let photoTimer: ReturnType<typeof setInterval> | undefined
let mounted = false
const shuffledIndices = ref<number[]>([])
const shuffleGallery = () => {
  const indices = gallery.value.map((_, index) => index)
  if (props.fullscreen && props.shuffle !== false) {
    for (let index = indices.length - 1; index > 0; index--) {
      const target = Math.floor(Math.random() * (index + 1))
      ;[indices[index], indices[target]] = [indices[target]!, indices[index]!]
    }
  }
  shuffledIndices.value = indices
  activePhoto.value = 0
}
const playbackGallery = computed(() => props.fullscreen && props.shuffle !== false && shuffledIndices.value.length === gallery.value.length
  ? shuffledIndices.value.map(index => gallery.value[index]!) : gallery.value)
const displayGallery = computed(() => playbackGallery.value.slice(0, 6).map((photo, index) => props.fullscreen ? playbackGallery.value[(index + activePhoto.value) % playbackGallery.value.length]! : photo))
const nextPhoto = () => {
  if (activePhoto.value + 1 >= gallery.value.length) shuffleGallery()
  else activePhoto.value++
}
onMounted(() => {
  mounted = true
  shuffleGallery()
  photoTimer = setInterval(() => { if (props.fullscreen && !document.hidden && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) nextPhoto() }, 8000)
})
onBeforeUnmount(() => { if (photoTimer) clearInterval(photoTimer) })
watch(() => gallery.value.map(photo => photo.id).join('|'), () => { if (mounted) shuffleGallery(); else activePhoto.value = 0 })
watch(() => gallery.value.map(photo => photo.url).join('|'), () => { failed.value = [] })
const { people: birthdays, birthdayDate } = props.backgroundOnly ? { people: ref([]), birthdayDate: ref('') } : useLoginBirthdays()
const features = [
  { icon: DocumentTextIcon, title: 'Pekerjaan terarah', detail: 'Akta & transaksi' },
  { icon: CalendarDaysIcon, title: 'Agenda terhubung', detail: 'Jadwal & tanda tangan' },
  { icon: ArchiveBoxIcon, title: 'Arsip tertata', detail: 'Minuta & warkah' },
]
</script>
<template>
  <section class="login-hero" :class="{ 'login-hero--birthday': birthdays.length > 0, 'login-hero--fullscreen': fullscreen }" aria-label="SIMANIS untuk kantor Notaris dan PPAT">
    <div class="login-photo-collage" :class="`login-photo-collage--${Math.min(gallery.length, 6)}`" aria-label="Kolase foto kantor">
      <div v-for="(photo, index) in displayGallery" :key="index" class="login-photo-tile" :style="fullscreen ? { gridArea: `photo${index + 1}` } : undefined"><Transition name="collage-photo"><img :key="photo.id" :src="failed.includes(photo.id) ? '/images/login-simanis-bg.jpeg' : photo.url" :alt="`Foto kebersamaan kantor ${index + 1}`" class="login-hero-photo" :style="{ objectPosition: photo.position }" @error="failed = [...failed, photo.id]"></Transition></div>
    </div>
    <div class="login-hero-shade"></div>
    <div v-if="!backgroundOnly" class="login-hero-content">
      <div class="login-hero-brand"><span class="login-hero-brand-icon"><BuildingOffice2Icon class="h-5 w-5" /></span><span>NOTARIS &amp; PPAT<span class="login-hero-brand-caption">Ruang kerja bersama</span></span><span class="login-hero-tag">SIMANIS</span></div>
      <LoginBirthdayBanner v-if="birthdays.length" :key="birthdayDate + birthdays.map(person => person.name).join('|')" class="login-hero-birthday" :people="birthdays" :date="birthdayDate" />
      <div class="login-hero-story"><p class="login-hero-kicker"><span></span>TERTIB DALAM SETIAP LANGKAH</p><h2>{{ appearance.heading }}</h2><p class="login-hero-description">{{ appearance.description }}</p></div>
      <div v-if="fullscreen && gallery.length > 1 && gallery.length <= 6" class="login-photo-controls" aria-label="Pilih susunan kolase"><button v-for="(photo, index) in gallery" :key="photo.id" type="button" :aria-label="`Tampilkan susunan ${index + 1}`" :aria-pressed="activePhoto === index" @click="activePhoto = index"><span></span></button></div>
      <div v-if="fullscreen && gallery.length > 6" class="login-photo-controls"><button type="button" aria-label="Susunan foto sebelumnya" @click="activePhoto = (activePhoto + gallery.length - 1) % gallery.length">&#8592;</button><span class="self-center text-xs text-white/80">{{ activePhoto + 1 }} / {{ gallery.length }}</span><button type="button" aria-label="Susunan foto berikutnya" @click="nextPhoto">&#8594;</button></div>
      <div class="login-hero-bottom"><div class="login-hero-features"><div v-for="feature in features" :key="feature.title" class="login-hero-feature"><span class="login-hero-feature-icon"><component :is="feature.icon" class="h-5 w-5" /></span><div><h3>{{ feature.title }}</h3><p>{{ feature.detail }}</p></div></div></div><p class="login-hero-caption">{{ appearance.caption }}</p></div>
    </div>
  </section>
</template>
<style scoped>
.login-hero{position:relative;isolation:isolate;overflow:hidden;height:100%;min-height:740px;border-radius:30px;background:#132c3d;color:white}
.login-hero-photo,.login-hero-shade{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.login-hero-shade{background:linear-gradient(180deg,rgba(8,24,37,.22) 0%,rgba(8,24,37,.1) 20%,rgba(8,24,37,.73) 55%,rgba(8,24,37,.97) 100%)}
.login-hero-content{position:relative;z-index:1;display:flex;flex-direction:column;min-height:inherit;height:100%;padding:36px}
.login-hero-brand{display:flex;align-items:center;gap:12px;font-size:11px;font-weight:700;letter-spacing:.13em;text-shadow:0 1px 8px #102432}
.login-hero-brand-icon{display:flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid #ffffff40;border-radius:14px;background:#ffffff15;backdrop-filter:blur(12px)}
.login-hero-brand-caption{display:block;margin-top:4px;font-size:10px;font-weight:400;letter-spacing:.04em;color:#ffffffbb}
.login-hero-tag{margin-left:auto;border:1px solid #ffffff50;border-radius:30px;padding:8px 12px;font-size:10px;letter-spacing:.1em;background:#122a3b30}
.login-hero-story{margin-top:auto;padding-top:140px;max-width:570px}
.login-hero-kicker{display:flex;align-items:center;gap:9px;margin-bottom:18px;font-size:9px;font-weight:700;letter-spacing:.22em;color:#cce6e8}
.login-hero-kicker span{width:24px;height:1px;background:#afd2ce}
.login-hero-story h2{white-space:pre-line;font-family:Georgia,'Times New Roman',serif;font-size:clamp(38px,3.7vw,60px);font-weight:400;line-height:1.08;letter-spacing:-.035em;text-wrap:balance;color:#fff9ed;margin:0}
.login-hero-description{max-width:400px;margin:20px 0 0;font-size:14px;line-height:1.8;color:#e0e9ee}
.login-hero-bottom{margin-top:32px}.login-hero-features{display:grid;grid-template-columns:1fr;gap:12px;padding-top:24px;border-top:1px solid #ffffff26}
.login-hero-feature{display:flex;align-items:center;gap:10px}.login-hero-feature-icon{display:flex;flex-shrink:0;align-items:center;justify-content:center;width:38px;height:38px;border:1px solid #b5d5d340;border-radius:12px;background:#c7e5e514;color:#bde4dc}
.login-hero-feature h3{font-size:11px;font-weight:600;margin:0;line-height:1.5;color:#f5f8fa}.login-hero-feature p{font-size:10px;color:#acbcc9;margin:3px 0 0;line-height:1.5}
.login-hero-caption{margin:22px 0 0;font-size:10px;letter-spacing:.02em;color:#a9bdc8}
@media(min-width:1280px){.login-hero-features{grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.login-hero-feature{align-items:flex-start;flex-direction:column;gap:10px}}
@media(max-width:1023px){.login-hero{min-height:290px;border-radius:24px}.login-hero-content{padding:24px}.login-hero-story{padding-top:40px}.login-hero-story h2{font-size:36px}.login-hero-description,.login-hero-bottom,.login-hero-kicker{display:none}.login-hero-brand{font-size:10px}.login-hero-brand-icon{width:34px;height:34px}.login-hero-shade{background:linear-gradient(180deg,#08182533,#081825aa)}.login-hero-story{margin-top:auto}.login-hero-story h2{max-width:450px}}
@media(prefers-reduced-motion:no-preference){.login-hero-photo{animation:photo-in .8s ease-out}.login-hero-story{animation:story-in .6s ease-out}@keyframes photo-in{from{transform:scale(1.025)}to{transform:scale(1)}}@keyframes story-in{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}}
.login-hero--fullscreen .login-photo-collage{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));grid-template-rows:repeat(2,minmax(0,1fr));gap:8px;background:#132c3d}
.login-hero--fullscreen .login-photo-collage--1{grid-template-columns:1fr;grid-template-rows:1fr;grid-template-areas:"photo1"}
.login-hero--fullscreen .login-photo-collage--2{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:1fr;grid-template-areas:"photo1 photo2"}
.login-hero--fullscreen .login-photo-collage--3{grid-template-columns:repeat(3,minmax(0,1fr));grid-template-areas:"photo1 photo2 photo3" "photo1 photo2 photo3"}
.login-hero--fullscreen .login-photo-collage--4{grid-template-areas:"photo1 photo2 photo4 photo4" "photo1 photo3 photo4 photo4"}
.login-hero--fullscreen .login-photo-collage--5{grid-template-areas:"photo1 photo2 photo4 photo5" "photo1 photo3 photo4 photo5"}
.login-hero--fullscreen .login-photo-collage--6{grid-template-areas:"photo1 photo2 photo4 photo5" "photo1 photo3 photo4 photo6"}
@media(max-width:767px){
.login-hero--fullscreen .login-photo-collage{gap:5px}
.login-hero--fullscreen .login-photo-collage--3{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-areas:"photo1 photo2" "photo1 photo3"}
.login-hero--fullscreen .login-photo-collage--4{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-areas:"photo1 photo2" "photo3 photo4"}
.login-hero--fullscreen .login-photo-collage--5{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:repeat(4,minmax(0,1fr));grid-template-areas:"photo1 photo2" "photo1 photo3" "photo5 photo4" "photo5 photo4"}
.login-hero--fullscreen .login-photo-collage--6{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:repeat(4,minmax(0,1fr));grid-template-areas:"photo1 photo2" "photo1 photo3" "photo5 photo4" "photo6 photo4"}
}
.collage-photo-enter-active,.collage-photo-leave-active{transition:opacity 1s ease}
.collage-photo-enter-from,.collage-photo-leave-to{opacity:0}
.login-photo-controls{display:flex;gap:4px;margin-top:22px}
.login-photo-controls button{display:flex;align-items:center;justify-content:center;width:40px;height:32px;border-radius:8px}
.login-photo-controls button span{width:24px;height:3px;border-radius:3px;background:#ffffff60;transition:background .2s}
.login-photo-controls button[aria-pressed="true"] span{background:#fff}
.login-photo-controls button:focus-visible{outline:2px solid white;outline-offset:2px}
@media(prefers-reduced-motion:reduce){.collage-photo-enter-active,.collage-photo-leave-active{transition:none}}
</style>
<style scoped>
.login-photo-collage{position:absolute;inset:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:repeat(2,minmax(0,1fr));gap:6px;background:#0b2633}
.login-photo-tile{position:relative;min-width:0;min-height:0;overflow:hidden}
.login-photo-collage--1,.login-photo-collage--2{grid-template-rows:minmax(0,1fr)}
.login-photo-collage--1{grid-template-columns:minmax(0,1fr)}
.login-photo-collage--3 .login-photo-tile:first-child,.login-photo-collage--5 .login-photo-tile:first-child{grid-row:span 2}
.login-photo-collage--5,.login-photo-collage--6{grid-template-columns:repeat(3,minmax(0,1fr))}
.login-hero-birthday{margin-top:24px}.login-hero--birthday .login-hero-story{padding-top:28px}
.login-hero-story h2,.login-hero-description,.login-hero-caption{overflow-wrap:anywhere}
@media(max-width:1023px){.login-photo-collage{gap:4px}.login-hero--birthday{min-height:340px}.login-hero--birthday .login-hero-story{display:none}.login-hero-birthday{margin-top:24px}}
</style>
