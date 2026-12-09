<script setup lang="ts">
import { DocumentTextIcon, CalendarDaysIcon, ArchiveBoxIcon, BuildingOffice2Icon } from '@heroicons/vue/24/outline'
import type { LoginAppearance } from '~/composables/useLoginAppearance'
const props = defineProps<{ appearance: LoginAppearance; photoUrl: string }>()
const failed = ref(false)
watch(() => props.photoUrl, () => { failed.value = false })
const features = [
  { icon: DocumentTextIcon, title: 'Pekerjaan terarah', detail: 'Akta & transaksi' },
  { icon: CalendarDaysIcon, title: 'Agenda terhubung', detail: 'Jadwal & tanda tangan' },
  { icon: ArchiveBoxIcon, title: 'Arsip tertata', detail: 'Minuta & warkah' },
]
</script>
<template>
  <section class="login-hero" aria-label="SIMANIS untuk kantor Notaris dan PPAT">
    <img :src="failed ? '/images/login-simanis-bg.jpeg' : photoUrl" alt="Kebersamaan tim kantor Notaris dan PPAT" class="login-hero-photo" :style="{ objectPosition: appearance.position }" @error="failed = true">
    <div class="login-hero-shade"></div>
    <div class="login-hero-content">
      <div class="login-hero-brand"><span class="login-hero-brand-icon"><BuildingOffice2Icon class="h-5 w-5" /></span><span>NOTARIS &amp; PPAT<span class="login-hero-brand-caption">Ruang kerja bersama</span></span><span class="login-hero-tag">SIMANIS</span></div>
      <div class="login-hero-story"><p class="login-hero-kicker"><span></span>TERTIB DALAM SETIAP LANGKAH</p><h2>{{ appearance.heading }}</h2><p class="login-hero-description">{{ appearance.description }}</p></div>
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
</style>