<script setup lang="ts">
import { CakeIcon, SparklesIcon } from '@heroicons/vue/24/outline'
import type { LoginBirthdayPerson } from '~/composables/useLoginBirthdays'
const props = defineProps<{ people: LoginBirthdayPerson[]; date: string }>()
const failed = ref<string[]>([])
watch(() => props.people.map(person => person.photoUrl).join('|'), () => { failed.value = [] })
const initials = (name: string) => name.trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase()
const pieces = Array.from({ length: 36 }, (_, index) => ({ left: `${(index * 37) % 100}%`, background: ['#e3ad58', '#718cdd', '#d77e97', '#65aaa2'][index % 4], animationDelay: `${(index % 9) * 0.12}s`, '--spin': `${index % 2 ? 420 : -420}deg`, '--drift': `${(index % 5 - 2) * 32}px` }))
</script>
<template>
  <section class="birthday-banner" aria-label="Karyawan yang berulang tahun hari ini" aria-live="polite">
    <div class="birthday-confetti" aria-hidden="true"><span v-for="(piece, index) in pieces" :key="index" :style="piece"></span></div>
    <div class="birthday-intro"><span class="birthday-cake"><CakeIcon class="h-5 w-5" /></span><div><p class="birthday-kicker">HARI ISTIMEWA TIM KITA</p><h3>Selamat ulang tahun!</h3></div><SparklesIcon class="birthday-sparkle h-5 w-5" /></div>
    <ul class="birthday-people"><li v-for="(person, index) in people" :key="person.name + index"><img v-if="person.photoUrl && !failed.includes(person.name)" :src="person.photoUrl" :alt="`Foto ${person.name}`" @error="failed = [...failed, person.name]"><span v-else class="birthday-avatar" aria-hidden="true">{{ initials(person.name) }}</span><span class="birthday-person-name">{{ person.name }}</span></li></ul>
    <p class="birthday-wish">Semoga sehat, bahagia, dan sukses selalu. Dari keluarga SIMANIS.</p>
  </section>
</template>
<style scoped>
.birthday-banner{position:relative;isolation:isolate;overflow:hidden;flex-shrink:0;border:1px solid #ffefd1bb;border-radius:22px;padding:20px;background:linear-gradient(125deg,#fff9edee,#ffecdbee);box-shadow:0 14px 45px #10233722;backdrop-filter:blur(16px);color:#503a20;text-shadow:none}
.birthday-intro{position:relative;display:flex;align-items:center;gap:12px}.birthday-cake{display:flex;align-items:center;justify-content:center;height:40px;width:40px;flex-shrink:0;border-radius:14px;background:#eac89060;color:#91652b}.birthday-kicker{margin:0 0 4px;font-size:8px;font-weight:700;letter-spacing:.18em;color:#8b6c40}.birthday-intro h3{margin:0;font-family:Georgia,'Times New Roman',serif;font-size:25px;font-weight:400;line-height:1.1;color:#503a20}.birthday-sparkle{margin-left:auto;flex-shrink:0;color:#ae7d3c}
.birthday-people{position:relative;display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin:18px 0 0;padding:0;list-style:none;max-height:190px;overflow-y:auto}.birthday-people li{display:flex;align-items:center;gap:12px;min-width:0}.birthday-people img,.birthday-avatar{height:64px;width:64px;flex-shrink:0;border-radius:18px;border:3px solid #fff;object-fit:cover;box-shadow:0 4px 12px #503a2012}.birthday-avatar{display:flex;align-items:center;justify-content:center;background:#e3d6bf;color:#80613e;font-size:20px;font-weight:600}.birthday-person-name{font-size:14px;font-weight:700;line-height:1.5;overflow-wrap:anywhere;color:#503a20}.birthday-wish{position:relative;margin:14px 0 0;font-size:11px;line-height:1.6;color:#81694b}
.birthday-confetti{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:0}.birthday-confetti span{position:absolute;top:-15px;width:5px;height:10px;border-radius:1px;opacity:0;animation:birthday-fall 4s linear infinite both}@keyframes birthday-fall{0%{opacity:0;transform:translateY(0) rotate(0)}10%{opacity:.85}85%{opacity:.55}100%{opacity:0;transform:translate(var(--drift),320px) rotate(var(--spin))}}
@media(max-width:1023px){.birthday-banner{padding:16px}.birthday-intro h3{font-size:23px}.birthday-people{max-height:132px;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));margin-top:14px}.birthday-people img,.birthday-avatar{height:54px;width:54px}.birthday-person-name{font-size:12px}.birthday-wish{font-size:10px}.birthday-sparkle{display:none}}
@media(prefers-reduced-motion:reduce){.birthday-confetti{display:none}}
</style>