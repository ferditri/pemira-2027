<script setup lang="ts">
import Flash from "@/components/Flash.vue";
import { useEnterMotion } from "@/composables/useMotion";
import { PageProps } from "@/types";
import { Icon } from "@iconify/vue";
import { usePage } from "@inertiajs/vue3";
import { ref } from "vue";

const page = usePage<PageProps>();
const rootRef = ref<HTMLElement | null>(null);
useEnterMotion(rootRef, "[data-enter]", { y: 40, duration: 0.9, staggerDelay: 0.18 });
</script>

<template>
  <div ref="rootRef" class="vote">
    <img src="/assets/images/landing/bg-candidates.webp" alt="" class="vote__bg" />
    <img src="/assets/images/landing/knight.webp" alt="" class="vote__knight vote__knight--l" />
    <img src="/assets/images/landing/knight.webp" alt="" class="vote__knight vote__knight--r" />

    <a href="/" class="vote__back">
      <Icon icon="lucide:arrow-left" />
      Kembali ke Beranda
    </a>

    <main class="vote__content">
      <p data-enter class="vote__eyebrow">PORTAL PEMILIHAN</p>
      <h1 data-enter class="vote__title">
        Suaramu Menentukan Arah <br />
        FASILKOM 2027/2028
      </h1>
      <p data-enter class="vote__desc">
        PEMIRA FASILKOM adalah pesta demokrasi mahasiswa Fakultas Ilmu Komputer UPN “Veteran”
        Jawa Timur untuk memilih pemimpin dan perwakilan mahasiswa periode 2027/2028. Melalui
        pemungutan suara digital, setiap mahasiswa yang masuk dengan email student dapat
        menyalurkan hak pilihnya pada dua pemilihan berikut.
      </p>

      <section data-enter class="gate">
        <img src="/assets/images/vote/logo-vote.webp" alt="Logo PEMIRA Fasilkom" class="gate__logo" />
        <h2 class="gate__title">PEMIRA</h2>
        <p class="gate__faculty">
          <strong>Fakultas Ilmu Komputer</strong><br />
          UPN “Veteran” Jawa Timur
        </p>

        <a :href="route('auth.redirect')" class="gate__google">
          <Icon icon="fa6-brands:google" />
          Masuk dengan Google
        </a>
        <p class="gate__small">Gunakan email <b>@student.upnjatim.ac.id</b></p>
        <Flash />

        <hr class="gate__line" />
        <p class="gate__small">Pemungutan suara <em>17 – 18 Desember 2026</em></p>
        <p class="gate__small">
          Butuh bantuan?
          <a
            :href="`https://wa.me/${page.props.pemira?.support_whatsapp ?? '6283139721860'}`"
            target="_blank"
            rel="noopener noreferrer"
          >Hubungi kami</a>
        </p>
      </section>
    </main>
  </div>
</template>

<style scoped>
.vote {
  position: relative; isolation: isolate; overflow: hidden;
  box-sizing: border-box;
  height: 100vh; height: 100dvh;                     /* kunci setinggi layar, tidak scroll */
  padding: clamp(56px, 9vh, 100px) 20px 16px;
  display: flex; flex-direction: column;
  text-align: center;
  background: linear-gradient(180deg, #0f1a52 0%, #1a2a6b 25%, #4b5694 49%, #e8d3a4 79%, #8f8fb8 100%);
  font-family: 'Plus Jakarta Sans', sans-serif;
}
.vote__bg {
  position: absolute; inset: 0; z-index: -2;
  width: 100%; height: 100%; object-fit: cover; opacity: .45;
}
.vote__knight {
  position: absolute; top: 225px; z-index: -1; width: 445px; max-width: none; pointer-events: none;
}
.vote__knight--l { left: -162px; }
.vote__knight--r { right: -162px; transform: scaleX(-1); }

.vote__back {
  position: absolute; top: clamp(16px, 5vh, 60px); left: 150px; z-index: 5;
  display: inline-flex; align-items: center; gap: 8px;
  padding: 10px 18px; border-radius: 999px;
  border: 1px solid rgba(240, 206, 128, .5);
  background: rgba(14, 13, 56, .6); backdrop-filter: blur(6px);
  color: #f8f1dc; font-size: 13px; font-weight: 600;
  transition: background-color .2s, transform .2s;
}
.vote__back:hover { background: rgba(14, 13, 56, .9); transform: translateX(-3px); }

.vote__content {
  flex: 1; min-height: 0;
  display: flex; flex-direction: column; align-items: center; justify-content: center;
}
.vote__eyebrow { margin: 0; font: 600 clamp(13px, 2.2vh, 18px)/1.2 'Inter', sans-serif; letter-spacing: .16em; color: #f0ce80; }
.vote__title {
  margin: clamp(4px, 1vh, 9px) 0 0; color: #f8f1dc;
  font: 700 clamp(24px, min(4.6vw, 5.5vh), 55px)/1.2 'Cinzel', serif;
}
.vote__desc {
  margin: clamp(8px, 1.5vh, 13px) 0 0; max-width: 760px; color: #d9d3ee;
  font: 400 clamp(12.5px, 1.9vh, 16px)/1.6 'Inter', sans-serif;
}

/* ---------- Card ---------- */
.gate {
  position: relative;
  box-sizing: border-box; width: min(342px, 100%);
  margin-top: clamp(12px, 2.5vh, 32px);
  padding: clamp(36px, 6vh, 54px) 40px clamp(20px, 3vh, 32px);
  display: flex; flex-direction: column; align-items: center; gap: clamp(6px, 1.1vh, 10px);
  background: linear-gradient(180deg, #fbeab5 0%, #f7de98 45%, #ecd088 100%);
  border: 3px solid #c9a24b;
  border-radius: 171px 171px 32px 32px;
  box-shadow: 0 24px 48px rgba(0, 0, 0, .45);
}
.gate::before {
  content: ""; position: absolute; inset: 6px; pointer-events: none;
  border: 1.5px solid rgba(160, 112, 20, .45);
  border-radius: 162px 162px 26px 26px;
}
.gate__logo { width: auto; height: clamp(48px, 8vh, 78px); object-fit: contain; }
.gate__title { margin: 0; color: #1b1740; font: 700 clamp(24px, 4vh, 32px)/1.4 'Cinzel', serif; }
.gate__faculty { margin: 0 0 clamp(2px, .8vh, 8px); color: #3a3560; font-size: 14px; line-height: 1.5; }
.gate__google {
  position: relative; overflow: hidden;
  width: 100%; min-height: clamp(38px, 5.2vh, 44px); border-radius: 14px;
  display: flex; align-items: center; justify-content: center; gap: 12px;
  background: #1b1740; color: #f8f1dc;
  border: 1px solid rgba(248, 241, 220, .25);
  font-size: 15px; font-weight: 600; transition: transform .2s, filter .2s;
}
.gate__google:hover { transform: translateY(-2px); filter: brightness(1.15); }
.gate__small { margin: 0; color: #3a3560; font-size: 12.5px; }
.gate__small b { color: #1b1740; }
.gate__small em, .gate__small a { color: #8a5a00; font-style: normal; font-weight: 700; }
.gate__line { width: 100%; margin: 0; border: 0; border-top: 1px solid rgba(27, 23, 64, .15); }

/* ---------- Animasi ---------- */
.vote__knight { animation: knight-in 1s ease-out both, float 7s ease-in-out 1s infinite; }
.vote__knight--l { --from: -120px; }
.vote__knight--r { --from: 120px; }
@keyframes knight-in { from { opacity: 0; translate: var(--from) 0; } }
@keyframes float { 50% { translate: 0 -14px; } }

.vote__bg { animation: bg-zoom 20s ease-in-out infinite alternate; }
@keyframes bg-zoom { to { scale: 1.08; } }

.gate { animation: glow 4s ease-in-out infinite; }
@keyframes glow {
  50% { box-shadow: 0 24px 48px rgba(0, 0, 0, .45), 0 0 34px rgba(247, 222, 152, .55); }
}

.gate__logo { animation: logo-float 4s ease-in-out infinite; }
@keyframes logo-float { 50% { translate: 0 -6px; } }

.gate__google::after {
  content: ""; position: absolute; inset: 0; pointer-events: none;
  background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, .35) 50%, transparent 70%);
  transform: translateX(-120%);
  animation: shine 4s ease-in-out 1.5s infinite;
}
@keyframes shine { 40%, 100% { transform: translateX(120%); } }

/* ---------- Responsive ---------- */
@media (max-width: 1100px) {
  .vote__knight { display: none; }
}
@media (max-height: 640px) {
  .vote__desc { display: none; }                     /* layar sangat pendek: sembunyikan deskripsi */
}
@media (max-width: 600px) {
  .vote { padding: clamp(52px, 9vh, 76px) 16px 16px; }
  .vote__back { top: 12px; left: 16px; padding: 8px 14px; font-size: 12px; }
  .vote__title { font-size: clamp(20px, min(6.5vw, 4.5vh), 26px); }
  .gate { padding-left: 24px; padding-right: 24px; }
}
@media (prefers-reduced-motion: reduce) {
  .vote__knight, .vote__bg, .gate, .gate__logo, .gate__google::after { animation: none; }
}
</style>