<script lang="ts" setup>
import Flash from "@/components/Flash.vue";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { useEnterMotion } from "@/composables/useMotion";
import { PageProps } from "@/types";
import { Link, usePage } from "@inertiajs/vue3";
import {
  ArrowLeft,
  CalendarClock,
  CheckCircle2,
  ChevronRight,
  Clock,
  LogOut,
  MessageCircle,
  XCircle,
} from "lucide-vue-next";
import { computed, ref } from "vue";

const props = withDefaults(
  defineProps<{
    verification: UserVerification | null;
    organizations: Organization[];
    votedBallots?: VotedBallotSummary[];
    allOpenVoted?: boolean;
    schedule?: {
      is_open: boolean;
      not_open_yet: boolean;
      is_ended: boolean;
      starts_label: string | null;
      ends_label: string | null;
    };
  }>(),
  {
    votedBallots: () => [],
    allOpenVoted: false,
    schedule: () => ({
      is_open: true,
      not_open_yet: false,
      is_ended: false,
      starts_label: null,
      ends_label: null,
    }),
  },
);

const page = usePage<PageProps>();
const user = page.props.auth.user;
const rootRef = ref<HTMLElement | null>(null);
useEnterMotion(rootRef, "[data-enter]", { y: 32, duration: 0.8, staggerDelay: 0.14 });

const extractedNpm = user.name?.match(/^\d+/)?.[0];
const displayNpm = user.npm || extractedNpm;
const fullName = user.name?.replace(/^\d+\s*/, "") || user.name;

const isRejected = computed(() => props.verification?.status === "rejected");
const isRetake = computed(() => props.verification?.status === "retake");

const needsUpload = computed(
  () =>
    !isRejected.value &&
    (props.verification === null ||
      props.verification.ktm === null ||
      props.verification.verification === null ||
      isRetake.value),
);

const pendingOrganizations = computed(() =>
  props.organizations.filter((org) => !org.has_voted),
);

const hasVotedAny = computed(() => props.votedBallots.length > 0);

const formatWaktu = (dateStr?: string | null) => {
  if (!dateStr) return "-";
  const date = new Date(dateStr);
  if (Number.isNaN(date.getTime())) return dateStr;
  return `${new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
    timeZone: "Asia/Jakarta",
  }).format(date)} WIB`;
};

const sectionTitle = computed(() => {
  if (isRejected.value) return "Verifikasi Tidak Sah";
  if (isRetake.value) return "Ulangi Upload KTM";
  if (needsUpload.value) return "Upload KTM";
  if (props.allOpenVoted || (hasVotedAny.value && pendingOrganizations.value.length === 0)) {
    return "Suara Tercatat";
  }
  if (pendingOrganizations.value.length > 0) {
    if (!props.schedule.is_open) {
      return props.schedule.is_ended ? "Pemungutan Suara Ditutup" : "Menunggu Jadwal Voting";
    }
    return "Pilih Organisasi";
  }
  if (!props.schedule.is_open && props.schedule.is_ended) {
    return "Pemungutan Suara Ditutup";
  }
  return "Belum Ada Pemilihan";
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
          <AvatarImage v-if="user.avatar" :src="user.avatar" :alt="fullName" referrerpolicy="no-referrer" />
          <AvatarFallback class="crest__fallback">{{ fullName?.slice(0, 2).toUpperCase() }}</AvatarFallback>
        </Avatar>
        <h2 class="name">{{ fullName }}</h2>
        <p v-if="displayNpm" class="npm">{{ displayNpm }}</p>

        <div class="banner">{{ sectionTitle }}</div>

        <!-- STATUS TIDAK SAH: TIDAK PERLU UPLOAD ULANG -->
        <template v-if="isRejected">
          <div class="rejected-box">
            <XCircle class="size-5 shrink-0 text-red-700" />
            <p>
              Foto verifikasi kamu dinyatakan tidak sah oleh panitia sehingga suaramu tidak dihitung dalam rekapitulasi. Unggah ulang hanya tersedia bila panitia meminta re-take.
            </p>
          </div>
          <p v-if="verification?.admin_note" class="note note--danger">
            Catatan Panitia: {{ verification.admin_note }}
          </p>
          <p v-if="hasVotedAny" class="muted-hint">
            Surat suara yang sebelumnya masuk otomatis berstatus tidak sah.
          </p>
          <a
            :href="`https://wa.me/${page.props.pemira?.support_whatsapp ?? '6283139721860'}`"
            target="_blank"
            rel="noopener noreferrer"
            class="action"
          >
            <MessageCircle class="size-4 shrink-0" />
            <span class="action__label">Hubungi Panitia</span>
            <ChevronRight class="size-5 shrink-0" />
          </a>
        </template>

        <!-- TAHAP 1: UPLOAD KTM / RETAKE -->
        <template v-else-if="needsUpload">
          <p class="desc">
            <template v-if="isRetake">
              Panitia meminta kamu mengunggah ulang foto KTM &amp; swafoto agar keabsahan suara dapat diverifikasi.
            </template>
            <template v-else>
              Unggah foto KTM asli dan swafoto memegang KTM sebelum masuk ke bilik pemilihan.
            </template>
          </p>
          <p v-if="verification?.admin_note && isRetake" class="note">
            Catatan Panitia: {{ verification.admin_note }}
          </p>
          <Link :href="route('verification')" class="action">
            <span class="action__label">{{ isRetake ? "Upload Ulang Foto" : "Mulai Verifikasi KTM" }}</span>
            <ChevronRight class="size-5 shrink-0" />
          </Link>
        </template>

        <!-- TAHAP 2 / 3: ORGANISASI TERBUKA ATAU SUDAH MEMILIH -->
        <template v-else-if="organizations.length > 0 || hasVotedAny">
          <div
            v-if="allOpenVoted || (hasVotedAny && pendingOrganizations.length === 0)"
            class="thanks-box"
          >
            <CheckCircle2 class="size-6 text-emerald-700 mx-auto" />
            <p class="thanks-box__title">Terima Kasih Telah Menggunakan Hak Suara</p>
            <p class="thanks-box__desc">
              Partisipasi kamu telah tercatat secara aman dan rahasia.
              {{
                verification?.status === "approved"
                  ? "Identitas KTM disetujui dan suara dinyatakan sah."
                  : "Panitia sedang memvalidasi foto KTM untuk pengesahan suaramu."
              }}
            </p>
          </div>

          <template v-if="pendingOrganizations.length > 0">
            <template v-if="schedule.is_open">
              <p class="desc">Pilih organisasi berikut untuk memberikan hak suaramu.</p>
              <Link
                v-for="organization in pendingOrganizations"
                :key="organization.id"
                :href="route('vote.organization', { organization: organization.id })"
                class="ticket"
              >
                <Avatar class="org org--lg">
                  <AvatarImage v-if="organization.logo" :src="organization.logo" :alt="organization.name" />
                  <AvatarFallback class="org__fallback">{{ organization.name?.[0]?.toUpperCase() ?? "O" }}</AvatarFallback>
                </Avatar>
                <span class="ticket__name">{{ organization.name }}</span>
                <span class="ticket__hint">Kamu belum memberikan suara</span>
                <span class="ticket__cta">
                  Mulai Memilih
                  <ChevronRight class="size-4 shrink-0" />
                </span>
              </Link>
            </template>
            <div v-else class="empty-box">
              <CalendarClock class="size-6 text-[#0c1d44]/75 mx-auto" />
              <p class="desc">
                <template v-if="schedule.not_open_yet && schedule.starts_label">
                  Pemungutan suara dibuka mulai {{ schedule.starts_label }}. Identitas KTM kamu sudah siap.
                </template>
                <template v-else-if="schedule.is_ended && schedule.ends_label">
                  Masa pemungutan suara telah berakhir pada {{ schedule.ends_label }}.
                </template>
                <template v-else>
                  Pemungutan suara hanya dapat dilakukan sesuai jadwal resmi.
                </template>
              </p>
            </div>
          </template>

          <div v-if="hasVotedAny" class="voted-list">
            <p class="voted-list__heading">Bukti Partisipasi Tercatat</p>
            <div v-for="item in votedBallots" :key="item.id" class="voted-item">
              <div class="voted-item__info">
                <Avatar class="org org--sm">
                  <AvatarImage
                    v-if="item.organization_logo"
                    :src="item.organization_logo"
                    :alt="item.organization_name"
                  />
                  <AvatarFallback class="org__fallback">{{ item.organization_name?.[0]?.toUpperCase() ?? "O" }}</AvatarFallback>
                </Avatar>
                <div class="voted-item__text">
                  <p class="voted-item__name">{{ item.organization_name }}</p>
                  <p class="voted-item__time">{{ formatWaktu(item.confirmed_at) }}</p>
                </div>
              </div>
              <span class="voted-item__badge">
                <CheckCircle2 v-if="verification?.status === 'approved'" class="size-3.5 shrink-0" />
                <Clock v-else class="size-3.5 shrink-0" />
                <span>Sudah Memilih</span>
              </span>
            </div>
          </div>
        </template>

        <!-- BELUM ADA PEMILIHAN -->
        <div v-else class="empty-box">
          <CalendarClock class="size-6 text-[#0c1d44]/75 mx-auto" />
          <p class="desc">
            Saat ini belum ada sesi pemungutan suara yang dibuka. Silakan pantau jadwal pelaksanaan di halaman beranda.
          </p>
        </div>

        <hr class="divider" />

        <footer class="foot">
          <p v-if="!isRejected">
            Butuh bantuan?
            <a
              :href="`https://wa.me/${page.props.pemira?.support_whatsapp ?? '6283139721860'}`"
              target="_blank"
              rel="noopener noreferrer"
            >Hubungi Panitia</a>
          </p>
          <div class="foot__buttons">
            <a :href="route('landing')" class="pill">
              <ArrowLeft class="size-3.5 shrink-0" /> Beranda
            </a>
            <Link :href="route('logout')" method="post" as="button" class="pill">
              <LogOut class="size-3.5 shrink-0" /> Keluar Akun
            </Link>
          </div>
        </footer>
      </section>

      <section v-if="user.type === 'admin' || user.type === 'committee'" data-enter class="card admin">
        <h2 class="admin__title">{{ user.type === "admin" ? "Administrator" : "Panitia" }}</h2>
        <p class="desc">
          {{
            user.type === "admin"
              ? "Kamu memiliki akses penuh ke panel admin PEMIRA."
              : "Akses panel pemantauan sesi pemilihan tersedia."
          }}
        </p>
        <Link v-if="user.type === 'admin'" :href="route('admin.dashboard')" class="action">
          <span class="action__label">Masuk Ke Dashboard Admin</span>
          <ChevronRight class="size-5 shrink-0" />
        </Link>
      </section>
    </main>
  </div>
</template>

<style scoped>
.hall {
  position: relative; isolation: isolate; overflow: clip;
  box-sizing: border-box;
  min-height: 100vh; min-height: 100dvh;
  padding: clamp(16px, 4vh, 40px) 16px clamp(20px, 4vh, 48px); text-align: center;
  background: linear-gradient(180deg, #0f1a52 0%, #1a2a6b 25%, #4b5694 49%, #e8d3a4 79%, #8f8fb8 100%);
  font-family: 'Switzer', system-ui, -apple-system, sans-serif;
}
.hall__bg { position: fixed; inset: 0; z-index: -2; width: 100%; height: 100%; object-fit: cover; opacity: .45; pointer-events: none; }

.knight { position: absolute; bottom: -200px; z-index: -1; width: 445px; max-width: none; pointer-events: none; }
.knight--l { left: -210px; --from: -120px; }
.knight--r { right: -210px; transform: scaleX(-1); --from: 120px; }
.knight { animation: knight-in 1s ease-out both, float 7s ease-in-out 1s infinite; }

.stage { display: flex; flex-direction: column; align-items: center; }
.eyebrow { margin: 0; color: #fce7ba; font-size: clamp(11px, 1.7vh, 13px); font-weight: 700; letter-spacing: .28em; }
.heading {
  margin: 4px 0 clamp(10px, 2.5vh, 24px); color: #fff8e6;
  font: 700 clamp(26px, min(4vw, 5vh), 46px)/1.2 'Cinzel Decorative', Georgia, serif;
  text-shadow: 0 0 24px rgba(200, 163, 90, .5);
}

/* Kartu perkamen */
.card {
  position: relative; box-sizing: border-box; width: min(440px, 100%); color: #2f3d59;
  background: linear-gradient(180deg, #f8efd8, #ecdcb4);
  border: 2px solid #c8a35a;
  box-shadow: 0 0 34px rgba(200, 163, 90, .45), 0 30px 60px rgba(0, 0, 0, .5);
}
.card::before { content: ""; position: absolute; inset: 7px; pointer-events: none; border: 1px solid rgba(156, 130, 86, .55); }

.gate {
  display: flex; flex-direction: column; align-items: center; gap: clamp(6px, 1.2vh, 11px);
  padding: clamp(30px, 5vh, 46px) 34px clamp(18px, 2.8vh, 28px); border-radius: 110px 110px 28px 28px;
}
.gate::before { border-radius: 102px 102px 21px 21px; }

.crest {
  width: clamp(64px, 10vh, 92px); height: clamp(64px, 10vh, 92px);
  border: 3px solid #c8a35a; box-shadow: 0 0 0 5px #f4e8ca, 0 0 0 6px #9c8256, 0 0 26px rgba(200, 163, 90, .8);
}
.crest__fallback { background: #0c1d44; color: #fce7ba; font: 700 clamp(18px, 3vh, 24px) 'Switzer', system-ui, sans-serif; }
.name { margin: clamp(6px, 1.5vh, 12px) 0 0; color: #0c1d44; font: 700 clamp(17px, 2.4vh, 21px)/1.35 'Switzer', system-ui, sans-serif; }
.npm { margin: 0; color: #3d4a66; font-size: 12.5px; letter-spacing: .16em; font-variant-numeric: tabular-nums; }

.banner {
  position: relative; align-self: stretch; margin: clamp(6px, 1.4vh, 12px) -4px 2px; padding: clamp(8px, 1.3vh, 11px) 26px;
  background: linear-gradient(180deg, #16295c, #0c1d44); color: #fce7ba;
  border-block: 2px solid #c8a35a; font: 700 clamp(13px, 2vh, 16px) 'Cinzel Decorative', Georgia, serif; letter-spacing: .06em;
  clip-path: polygon(0 0, 100% 0, calc(100% - 16px) 50%, 100% 100%, 0 100%, 16px 50%);
}
.desc { position: relative; margin: 0 0 2px; color: #3d4a66; font-size: 13px; line-height: 1.5; }
.note { margin: 0; width: 100%; box-sizing: border-box; padding: 8px 12px; border-radius: 10px; background: #fef3c7; border: 1px solid #f59e0b; color: #451a03; font-size: 12px; text-align: left; }
.note--danger { background: #fef2f2; border-color: #fca5a5; color: #7f1d1d; }
.muted-hint { margin: 0; font-size: 11.5px; color: #6e5225; }

.rejected-box {
  width: 100%; box-sizing: border-box; padding: 10px 12px; border-radius: 12px;
  background: rgba(254, 242, 242, .92); border: 1px solid #fca5a5; color: #7f1d1d;
  display: flex; align-items: flex-start; gap: 10px; text-align: left; font-size: 12.5px; line-height: 1.5;
}

.thanks-box {
  width: 100%; box-sizing: border-box; padding: 14px; border-radius: 14px;
  background: rgba(236, 253, 245, .9); border: 1px solid #86efac; color: #064e3b;
  display: flex; flex-direction: column; gap: 4px;
}
.thanks-box__title { margin: 2px 0 0; font-size: 13.5px; font-weight: 700; color: #064e3b; }
.thanks-box__desc { margin: 0; font-size: 12px; line-height: 1.5; color: #065f46; }

.voted-list { width: 100%; display: flex; flex-direction: column; gap: 8px; margin-top: 2px; text-align: left; }
.voted-list__heading { margin: 0; font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #5c472d; }
.voted-item {
  display: flex; align-items: center; justify-content: space-between; gap: 8px;
  padding: 9px 11px; border-radius: 12px;
  background: rgba(255, 255, 255, .75); border: 1px solid rgba(168, 126, 62, .35);
}
.voted-item__info { display: flex; align-items: center; gap: 9px; min-width: 0; }
.voted-item__text { min-width: 0; }
.voted-item__name { margin: 0; font-size: 12.5px; font-weight: 700; color: #0c1d44; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.voted-item__time { margin: 0; font-size: 11px; color: #4b556b; font-variant-numeric: tabular-nums; }
.voted-item__badge {
  display: inline-flex; align-items: center; gap: 4px; flex: none;
  padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 600;
  background: #dcfce7; color: #14532d; border: 1px solid #86efac;
}

.empty-box { padding: 8px 0; display: flex; flex-direction: column; gap: 8px; }

.action {
  position: relative; z-index: 1; width: 100%; min-height: 48px; box-sizing: border-box; padding: 10px 16px;
  display: flex; align-items: center; gap: 12px; border-radius: 14px;
  background: linear-gradient(180deg, #16295c, #0c1d44); color: #fff; border: 1px solid #c8a35a;
  box-shadow: 0 8px 16px rgba(12, 29, 68, .35);
  font: 600 14px 'Switzer', system-ui, sans-serif; letter-spacing: .03em; transition: transform .2s, box-shadow .2s;
}
.action__label { flex: 1; text-align: left; }
.action:hover { transform: translateY(-2px); box-shadow: 0 0 22px rgba(200, 163, 90, .85); }

.org {
  width: 40px; height: 40px; flex: none; box-sizing: border-box;
  border: 2px solid #c8a35a; background: #fff8e6;
  box-shadow: 0 0 10px rgba(200, 163, 90, .65);
}
.org--sm { width: 30px; height: 30px; }
.org__fallback {
  width: 100%; height: 100%; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  background: linear-gradient(180deg, #fbeab5, #e0bd6a);
  color: #0c1d44; font: 700 17px 'Cinzel Decorative', Georgia, serif;
}
.org :deep(img) { object-fit: contain; }

/* Kartu organisasi */
.ticket {
  position: relative; z-index: 1; width: 100%; box-sizing: border-box; padding: 18px 18px 16px;
  display: flex; flex-direction: column; align-items: center; gap: 6px;
  border-radius: 20px; border: 2px solid #c8a35a; color: #fff8e6;
  background: radial-gradient(circle at 50% 0, #2a4790, #16295c 45%, #0c1d44);
  box-shadow: 0 10px 20px rgba(12, 29, 68, .35); transition: transform .2s, box-shadow .2s;
}
.ticket::before {
  content: ""; position: absolute; inset: 5px; pointer-events: none;
  border: 1px solid rgba(252, 231, 186, .35); border-radius: 14px;
}
.ticket:hover { transform: translateY(-3px); box-shadow: 0 0 24px rgba(200, 163, 90, .85); }
.org--lg { width: 64px; height: 64px; }
.org--lg .org__fallback { font-size: 28px; }
.ticket__name { margin-top: 2px; font: 700 18px/1.3 'Cinzel Decorative', Georgia, serif; letter-spacing: .04em; color: #fce7ba; }
.ticket__hint { font-size: 12px; color: #cfd6ee; }
.ticket__cta {
  margin-top: 6px; display: inline-flex; align-items: center; gap: 6px; padding: 8px 20px;
  border-radius: 999px; background: linear-gradient(180deg, #fbeab5, #e0bd6a);
  color: #0c1d44; font-size: 13px; font-weight: 700;
}
@media (max-height: 800px) {
  .ticket { gap: 3px; padding: 10px 16px; }
  .org--lg { width: 44px; height: 44px; }
  .org--lg .org__fallback { font-size: 20px; }
  .ticket__name { font-size: 15px; }
  .ticket__cta { margin-top: 2px; padding: 5px 16px; }
}

.divider { width: 100%; margin: 4px 0; border: 0; border-top: 1px solid rgba(156, 130, 86, .4); }

.foot { position: relative; z-index: 1; width: 100%; display: flex; flex-direction: column; gap: clamp(8px, 1.4vh, 14px); }
.foot p { margin: 0; font-size: 13px; }
.foot a:not(.pill) { color: #8a570c; font-weight: 700; text-decoration: underline; }
.foot__buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

.pill {
  cursor: pointer; white-space: nowrap;
  display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 40px; padding: 0 14px;
  border-radius: 999px; border: 1px solid #9c8256; background: rgba(255, 255, 255, .68);
  color: #0c1d44; font-size: 12.5px; font-weight: 600; transition: background-color .2s, box-shadow .2s;
}
.pill:hover { background: #fff; box-shadow: 0 0 14px rgba(200, 163, 90, .7); }

.admin { margin-top: clamp(10px, 2vh, 20px); padding: clamp(16px, 2.4vh, 24px) 34px; border-radius: 24px; display: flex; flex-direction: column; gap: 8px; }
.admin::before { border-radius: 17px; }
.admin__title { margin: 0; color: #0c1d44; font: 700 clamp(15px, 2.2vh, 18px) 'Cinzel Decorative', Georgia, serif; letter-spacing: .08em; text-transform: uppercase; }
.admin .action { margin-top: 4px; }

@keyframes knight-in { from { opacity: 0; translate: var(--from) 0; } }
@keyframes float { 50% { translate: 0 -12px; } }

@media (max-width: 1100px) {
  .knight { display: none; }
}
@media (max-width: 600px) {
  .hall { padding: 16px 14px 24px; }
  .eyebrow { font-size: 11px; }
  .gate { padding: clamp(28px, 5vh, 40px) 22px 20px; border-radius: 80px 80px 24px 24px; }
  .gate::before { border-radius: 72px 72px 17px 17px; }
  .name { font-size: clamp(16px, 2.4vh, 18px); }
  .admin { padding: 18px 22px 22px; }
}
/* ---------- Muat satu layar ---------- */
/* Layar pendek: rapatkan jarak dan ukuran */
@media (max-height: 800px) {
  .hall { padding-top: 12px; padding-bottom: 12px; }
  .heading { margin-bottom: 8px; font-size: clamp(22px, 4.5vh, 34px); }
  .gate { gap: 5px; padding-top: 18px; padding-bottom: 14px; }
  .crest { width: 56px; height: 56px; }
  .name { margin-top: 4px; font-size: 16px; }
  .banner { margin-top: 4px; padding-top: 6px; padding-bottom: 6px; }
  .action { min-height: 42px; padding-top: 6px; padding-bottom: 6px; }
  .thanks-box, .rejected-box { padding: 8px 12px; }
  .foot { gap: 6px; }
  .pill { min-height: 34px; }
}
@media (max-height: 640px) {
  .eyebrow { display: none; }
  .crest { display: none; }
  .gate { padding-top: 22px; }
}

/* HP: ringkas kartu admin */
@media (max-width: 600px) and (max-height: 850px) {
  .admin { margin-top: 8px; padding-top: 14px; padding-bottom: 14px; gap: 4px; }
  .admin .desc { display: none; }
}
/* Kartu utama dipanjangkan; garis dan tombol menempel di bawah */
.gate { min-height: 60vh; }
.divider { margin-top: auto; }

@media (prefers-reduced-motion: reduce) {
  .knight { animation: none; }
}
</style>