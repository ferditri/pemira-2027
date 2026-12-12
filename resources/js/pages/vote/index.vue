<script lang="ts" setup>
import Flash from "@/components/Flash.vue";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { useEnterMotion } from "@/composables/useMotion";
import { PageProps } from "@/types";
import { Link, usePage } from "@inertiajs/vue3";
import { ArrowLeft, ChevronRight, LogOut } from "lucide-vue-next";
import { computed, ref } from "vue";

const props = defineProps<{
  verification: UserVerification | null;
  organizations: Organization[];
}>();

const page = usePage<PageProps>();
const user = page.props.auth.user;
const rootRef = ref<HTMLElement | null>(null);
useEnterMotion(rootRef, "[data-enter]", { y: 32, duration: 0.8, staggerDelay: 0.14 });

const npm = user.name?.match(/^\d+/)?.[0];
const fullName = user.name?.replace(/^\d+\s*/, "") || user.name;

const isRedo = computed(
  () => props.verification?.status === "retake" || props.verification?.status === "rejected",
);
const needsUpload = computed(
  () =>
    props.verification === null ||
    props.verification.ktm === null ||
    props.verification.verification === null ||
    isRedo.value,
);
const sectionTitle = computed(() => {
  if (!needsUpload.value) return props.organizations.length ? "Organisasi" : "Belum Ada Pemilihan";
  if (props.verification?.status === "retake") return "Ulangi Upload KTM";
  if (props.verification?.status === "rejected") return "Verifikasi Tidak Sah";
  return "Upload KTM";
});
</script>

<template>
  <div ref="rootRef" class="hall">
    <img src="/assets/images/landing/bg-candidates.webp" alt="" class="hall__bg" />
    <img src="/assets/images/landing/knight.webp" alt="" class="knight knight--l" />
    <img src="/assets/images/landing/knight.webp" alt="" class="knight knight--r" />
    <Flash />

    <main class="stage">
      <p data-enter class="eyebrow">GERBANG PEMILIH</p>
      <h1 data-enter class="heading">Selamat Datang</h1>

      <section data-enter class="card gate">
        <Avatar class="crest">
          <AvatarImage v-if="user.avatar" :src="user.avatar" :alt="user.name" referrerpolicy="no-referrer" />
          <AvatarFallback class="crest__fallback">{{ fullName?.slice(0, 2).toUpperCase() }}</AvatarFallback>
        </Avatar>
        <h2 class="name">{{ fullName }}</h2>
        <p v-if="npm" class="npm">{{ npm }}</p>

        <div class="banner">{{ sectionTitle }}</div>

        <template v-if="needsUpload">
          <p class="desc">
            <template v-if="verification?.status === 'retake'">
              Panitia meminta kamu mengunggah ulang foto KTM &amp; selfie agar dapat divalidasi.
            </template>
            <template v-else-if="verification?.status === 'rejected'">
              Foto verifikasi sebelumnya dinyatakan tidak sah. Silakan unggah ulang foto yang benar.
            </template>
            <template v-else>Sebelum pemilihan, upload KTM kamu dulu yaa!</template>
          </p>
          <p v-if="verification?.admin_note && isRedo" class="note">
            Catatan Panitia: {{ verification.admin_note }}
          </p>
          <Link :href="route('verification')" class="action">
            <span class="action__label">{{ isRedo ? "Upload Ulang Foto" : "Selanjutnya" }}</span>
            <ChevronRight class="size-5" />
          </Link>
        </template>

        <template v-else-if="organizations.length > 0">
          <p class="desc">Pilih organisasi yang ingin kamu buka</p>
          <Link
            v-for="organization in organizations"
            :key="organization.id"
            :href="route('vote.organization', { organization: organization.id })"
            class="action"
          >
            <Avatar class="org">
              <AvatarImage v-if="organization.logo" :src="organization.logo" :alt="organization.name" />
              <AvatarFallback class="org__fallback">{{ organization.name?.[0]?.toUpperCase() ?? "O" }}</AvatarFallback>
            </Avatar>
            <span class="action__label">{{ organization.name }}</span>
            <ChevronRight class="size-5" />
          </Link>
        </template>

        <p v-else class="desc">Wah kamu rajin sekali! Tunggu info selanjutnya yaa! 🤩</p>

        <div class="ornament">✦</div>

        <footer class="foot">
          <p>
            Butuh bantuan?
            <a
              :href="`https://wa.me/${page.props.pemira?.support_whatsapp ?? '6283139721860'}`"
              target="_blank"
              rel="noopener noreferrer"
            >Hubungi Kami</a>
          </p>
          <div class="foot__buttons">
            <a :href="route('landing')" class="pill">
              <ArrowLeft class="size-3.5" /> Beranda
            </a>
            <Link :href="route('logout')" method="post" as="button" class="pill">
              <LogOut class="size-3.5" /> Keluar Akun
            </Link>
          </div>
        </footer>
      </section>

      <section v-if="user.type === 'admin'" data-enter class="card admin">
        <h2 class="admin__title">Admin</h2>
        <p class="desc">Kamu punya akses ke Admin</p>
        <Link :href="route('admin.dashboard')" class="action">
          <span class="action__label">Masuk Ke Dashboard</span>
          <ChevronRight class="size-5" />
        </Link>
      </section>
    </main>
  </div>
</template>

<style scoped>
.hall {
  position: relative; isolation: isolate; overflow: hidden;
  box-sizing: border-box;
  min-height: 100vh; min-height: 100dvh;
  padding: clamp(16px, 4vh, 40px) 16px clamp(20px, 4vh, 48px); text-align: center;
  background: linear-gradient(180deg, #0f1a52 0%, #1a2a6b 25%, #4b5694 49%, #e8d3a4 79%, #8f8fb8 100%);
  font-family: 'Plus Jakarta Sans', sans-serif;
}
.hall__bg { position: absolute; inset: 0; z-index: -2; width: 100%; height: 100%; object-fit: cover; opacity: .45; }

.knight { position: absolute; bottom: -200px; z-index: -1; width: 445px; max-width: none; pointer-events: none; }
.knight--l { left: -210px; --from: -120px; }
.knight--r { right: -210px; transform: scaleX(-1); --from: 120px; }
.knight { animation: knight-in 1s ease-out both, float 7s ease-in-out 1s infinite; }

.stage { display: flex; flex-direction: column; align-items: center; }
.eyebrow { margin: 0; color: #fce7ba; font-size: clamp(11px, 1.7vh, 13px); font-weight: 700; letter-spacing: .28em; }
.heading {
  margin: 4px 0 clamp(10px, 2.5vh, 24px); color: #fff8e6;
  font: 700 clamp(26px, min(4vw, 5vh), 46px)/1.2 'Cinzel', serif;
  text-shadow: 0 0 24px rgba(200, 163, 90, .5);
}

/* kartu perkamen */
.card {
  position: relative; box-sizing: border-box; width: min(420px, 100%); color: #2f3d59;
  background: linear-gradient(180deg, #f8efd8, #ecdcb4);
  border: 2px solid #c8a35a;
  box-shadow: 0 0 34px rgba(200, 163, 90, .45), 0 30px 60px rgba(0, 0, 0, .5);
}
.card::before { content: ""; position: absolute; inset: 7px; pointer-events: none; border: 1px solid rgba(156, 130, 86, .55); }

.gate {
  display: flex; flex-direction: column; align-items: center; gap: clamp(5px, 1.1vh, 10px);
  padding: clamp(30px, 5vh, 48px) 36px clamp(16px, 2.6vh, 28px); border-radius: 110px 110px 28px 28px;
}
.gate::before { border-radius: 102px 102px 21px 21px; }

.crest {
  width: clamp(64px, 10vh, 96px); height: clamp(64px, 10vh, 96px);
  border: 3px solid #c8a35a; box-shadow: 0 0 0 5px #f4e8ca, 0 0 0 6px #9c8256, 0 0 26px rgba(200, 163, 90, .8);
}
.crest__fallback { background: #0c1d44; color: #fce7ba; font: 700 clamp(18px, 3vh, 26px) 'Cinzel', serif; }
.name { margin: clamp(6px, 1.6vh, 14px) 0 0; color: #0c1d44; font: 800 clamp(17px, 2.6vh, 22px)/1.35 'Cinzel', serif; }
.npm { margin: 0; color: #3d4a66; font-size: 12.5px; letter-spacing: .18em; }

.banner {
  position: relative; align-self: stretch; margin: clamp(6px, 1.5vh, 14px) -4px 2px; padding: clamp(7px, 1.2vh, 11px) 26px;
  background: linear-gradient(180deg, #16295c, #0c1d44); color: #fce7ba;
  border-block: 2px solid #c8a35a; font: 700 clamp(14px, 2.1vh, 17px) 'Cinzel', serif; letter-spacing: .08em;
  clip-path: polygon(0 0, 100% 0, calc(100% - 16px) 50%, 100% 100%, 0 100%, 16px 50%);
}
.desc { position: relative; margin: 0 0 2px; color: #3d4a66; font-size: clamp(12.5px, 1.8vh, 13.5px); line-height: 1.5; }
.note { margin: 0; width: 100%; box-sizing: border-box; padding: 6px 12px; border-radius: 10px; background: #fef3c7; border: 1px solid #f59e0b; color: #451a03; font-size: 12px; }

.action {
  position: relative; z-index: 1; width: 100%; min-height: clamp(44px, 6.5vh, 56px); box-sizing: border-box; padding: 8px 18px;
  display: flex; align-items: center; gap: 12px; border-radius: 14px;
  background: linear-gradient(180deg, #16295c, #0c1d44); color: #fff; border: 1px solid #c8a35a;
  box-shadow: 0 8px 16px rgba(12, 29, 68, .35);
  font: 700 15px 'Cinzel', serif; letter-spacing: .06em; transition: transform .2s, box-shadow .2s;
}
.action__label { flex: 1; }
.action:hover { transform: translateY(-2px); box-shadow: 0 0 22px rgba(200, 163, 90, .85); }

.org { width: 34px; height: 34px; flex: none; }
.org__fallback { background: #3a3550; color: #fce7ba; font: 700 14px 'Cinzel', serif; }

.ornament { width: 100%; margin-top: clamp(0px, .6vh, 6px); display: flex; align-items: center; gap: 12px; color: #9c8256; line-height: 1; }
.ornament::before, .ornament::after { content: ""; flex: 1; height: 1px; background: rgba(156, 130, 86, .45); }

.foot { position: relative; z-index: 1; width: 100%; display: flex; flex-direction: column; gap: clamp(6px, 1.4vh, 14px); }
.foot p { margin: 0; font-size: 13px; }
.foot a:not(.pill) { color: #c6831c; font-weight: 700; text-decoration: underline; }
.foot__buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

.pill {
  cursor: pointer; white-space: nowrap;
  display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: clamp(34px, 5vh, 42px); padding: 0 14px;
  border-radius: 999px; border: 1px solid #9c8256; background: rgba(255, 255, 255, .6);
  color: #0c1d44; font-size: 12.5px; font-weight: 600; transition: background-color .2s, box-shadow .2s;
}
.pill:hover { background: #fff; box-shadow: 0 0 14px rgba(200, 163, 90, .7); }

.admin { margin-top: clamp(10px, 2vh, 20px); padding: clamp(14px, 2.4vh, 24px) 36px clamp(16px, 2.6vh, 28px); border-radius: 24px; }
.admin::before { border-radius: 17px; }
.admin__title { margin: 0 0 2px; color: #0c1d44; font: 700 clamp(16px, 2.4vh, 19px) 'Cinzel', serif; letter-spacing: .1em; text-transform: uppercase; }
.admin .action { margin-top: 8px; min-height: clamp(40px, 5.8vh, 50px); }

@keyframes knight-in { from { opacity: 0; translate: var(--from) 0; } }
@keyframes float { 50% { translate: 0 -12px; } }

@media (max-width: 1100px) {
  .knight { display: none; }
}
@media (max-width: 600px) {
  .hall { padding: 16px 14px 24px; }
  .eyebrow { font-size: 11px; }
  .gate { padding: clamp(28px, 5vh, 40px) 22px 18px; border-radius: 80px 80px 24px 24px; }
  .gate::before { border-radius: 72px 72px 17px 17px; }
  .name { font-size: clamp(16px, 2.6vh, 18px); }
  .admin { padding: 18px 22px 22px; }
}
@media (prefers-reduced-motion: reduce) {
  .knight { animation: none; }
}
</style>