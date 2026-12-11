<script lang="ts" setup>
import Flash from "@/components/Flash.vue";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { useEnterMotion } from "@/composables/useMotion";
import { PageProps } from "@/types";
import { Link, usePage } from "@inertiajs/vue3";
import {
  ArrowLeft,
  ArrowRight,
  CalendarClock,
  CheckCircle2,
  Clock,
  IdCard,
  LayoutDashboard,
  LogOut,
  MessageCircle,
  ShieldCheck,
  Vote,
  XCircle,
} from "lucide-vue-next";
import { computed, ref } from "vue";

const props = withDefaults(
  defineProps<{
    verification: UserVerification | null;
    organizations: Organization[];
    votedBallots?: VotedBallotSummary[];
    allOpenVoted?: boolean;
  }>(),
  {
    votedBallots: () => [],
    allOpenVoted: false,
  },
);

const page = usePage<PageProps>();
const user = page.props.auth.user;
const rootRef = ref<HTMLElement | null>(null);
useEnterMotion(rootRef, "[data-enter]", { y: 12, duration: 0.45, staggerDelay: 0.05 });

const isRejected = computed(() => props.verification?.status === "rejected");

const needsVerification = computed(
  () =>
    !isRejected.value &&
    (props.verification === null ||
      props.verification.ktm === null ||
      props.verification.verification === null ||
      props.verification.status === "retake"),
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

const verificationStatusText = computed(() => {
  switch (props.verification?.status) {
    case "approved":
      return "Identitas Disetujui";
    case "retake":
      return "Perlu Upload Ulang";
    case "rejected":
      return "Verifikasi Tidak Sah";
    default:
      return "Menunggu Validasi Panitia";
  }
});
</script>

<template>
  <div class="vote-royal-bg flex items-center justify-center p-4 sm:p-6">
    <Flash />
    <div ref="rootRef" class="max-w-xl w-full space-y-4 relative z-10">
      <Card data-enter class="vote-parchment-card border-0">
        <CardHeader class="space-y-3 border-b border-[#A87E3E]/30 text-center pt-5 pb-6 px-5 sm:px-8">
          <div class="flex items-center justify-between gap-2">
            <a :href="route('landing')" class="vote-back-link">
              <ArrowLeft class="size-3.5" />
              <span>Kembali ke Beranda</span>
            </a>

            <span
              class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold border"
              :class="
                verification?.status === 'approved'
                  ? 'bg-emerald-100/90 text-emerald-900 border-emerald-300'
                  : isRejected
                    ? 'bg-red-100/95 text-red-900 border-red-300'
                    : verification?.status === 'retake'
                      ? 'bg-amber-100/90 text-amber-900 border-amber-300'
                      : 'bg-white/75 text-[#243456] border-[#A87E3E]/35'
              "
            >
              <CheckCircle2 v-if="verification?.status === 'approved'" class="size-3.5" />
              <XCircle v-else-if="isRejected" class="size-3.5" />
              <Clock v-else class="size-3.5" />
              <span>{{ verification === null ? "Belum Verifikasi" : verificationStatusText }}</span>
            </span>
          </div>

          <Avatar
            class="size-20 sm:size-24 mx-auto border-2 border-[#c8a35a] bg-[#0D1D3E] shadow-md"
          >
            <AvatarImage
              v-if="user.avatar"
              :alt="user.name"
              :src="user.avatar"
              referrerpolicy="no-referrer"
            />
            <AvatarFallback
              class="bg-[#0D1D3E] text-[#fce7ba] font-sans text-xl font-bold"
            >
              {{ user.name?.slice(0, 2).toUpperCase() }}
            </AvatarFallback>
          </Avatar>

          <div class="space-y-0.5">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#6e5225]">
              Selamat Datang, Pemilih
            </p>
            <CardTitle
              class="font-sans text-xl sm:text-2xl font-bold text-[#0D1D3E] tracking-tight leading-snug"
            >
              {{ user.name }}
            </CardTitle>
            <p class="text-xs font-mono text-[#3d4a66] tabular-nums">
              NPM {{ user.npm }}
            </p>
          </div>

          <!-- Progress Stepper -->
          <div class="grid grid-cols-3 gap-2 pt-2 text-xs">
            <div
              class="rounded-lg px-2.5 py-2 border text-center font-semibold"
              :class="
                isRejected
                  ? 'bg-red-50/90 border-red-300 text-red-900'
                  : !needsVerification
                    ? 'bg-emerald-50/90 border-emerald-300 text-emerald-900'
                    : 'bg-[#0D1D3E] border-[#0D1D3E] text-[#fdf6e7]'
              "
            >
              {{ isRejected ? "1. Tidak Sah" : "1. Verifikasi KTM" }}
            </div>
            <div
              class="rounded-lg px-2.5 py-2 border text-center font-semibold"
              :class="
                allOpenVoted
                  ? 'bg-emerald-50/90 border-emerald-300 text-emerald-900'
                  : !isRejected && !needsVerification && pendingOrganizations.length > 0
                    ? 'bg-[#0D1D3E] border-[#0D1D3E] text-[#fdf6e7]'
                    : 'bg-white/55 border-[#A87E3E]/30 text-[#5c472d]'
              "
            >
              2. Pilih Kandidat
            </div>
            <div
              class="rounded-lg px-2.5 py-2 border text-center font-semibold"
              :class="
                !isRejected && (allOpenVoted || (hasVotedAny && pendingOrganizations.length === 0))
                  ? 'bg-emerald-100/90 border-emerald-400 text-emerald-950'
                  : 'bg-white/55 border-[#A87E3E]/30 text-[#5c472d]'
              "
            >
              3. Selesai
            </div>
          </div>
        </CardHeader>

        <!-- STATUS TIDAK SAH (DITOLAK PANITIA - TIDAK PERLU UPLOAD ULANG) -->
        <CardContent
          v-if="isRejected"
          class="p-6 sm:px-8 space-y-4 border-b border-[#A87E3E]/30"
        >
          <div class="text-center space-y-2.5">
            <div class="size-12 mx-auto rounded-full bg-red-100 text-red-700 border border-red-300 flex items-center justify-center">
              <XCircle class="size-6" />
            </div>
            <CardTitle class="font-display text-[#0D1D3E] text-lg sm:text-xl font-bold">
              Verifikasi Dinyatakan Tidak Sah
            </CardTitle>
            <CardDescription class="text-[#364156] text-sm leading-relaxed max-w-md mx-auto">
              Foto verifikasi kamu telah diperiksa dan dinyatakan tidak sah oleh panitia, sehingga suaramu tidak dihitung dalam rekapitulasi. Unggah ulang foto hanya tersedia apabila panitia meminta foto ulang (re-take).
            </CardDescription>
            <div
              v-if="verification?.admin_note"
              class="mt-2 rounded-xl bg-red-50/95 border border-red-300 px-4 py-2.5 text-xs text-red-900 font-medium text-left"
            >
              Catatan Panitia: {{ verification.admin_note }}
            </div>
            <p
              v-if="hasVotedAny"
              class="text-xs text-[#6e5225] bg-white/70 border border-[#A87E3E]/30 rounded-lg px-3 py-2"
            >
              Surat suara yang sebelumnya masuk otomatis berstatus tidak sah.
            </p>
          </div>

          <a
            :href="`https://wa.me/${page.props.pemira?.support_whatsapp ?? '62859183994546'}`"
            target="_blank"
            rel="noopener noreferrer"
            class="block"
          >
            <Button
              variant="outline"
              class="w-full gap-2 vote-btn-outline taste-press rounded-xl py-5 text-xs sm:text-sm uppercase"
            >
              <MessageCircle class="size-4" />
              <span>Hubungi Panitia untuk Klarifikasi</span>
            </Button>
          </a>
        </CardContent>

        <!-- TAHAP 1: PERLU VERIFIKASI / RETAKE KTM -->
        <CardContent
          v-else-if="needsVerification"
          class="p-6 sm:px-8 space-y-4 border-b border-[#A87E3E]/30"
        >
          <div class="text-center space-y-2">
            <div class="size-12 mx-auto rounded-full bg-[#0D1D3E]/10 text-[#0D1D3E] flex items-center justify-center">
              <IdCard class="size-6" />
            </div>
            <CardTitle class="font-display text-[#0D1D3E] text-lg sm:text-xl font-bold">
              {{
                verification?.status === "retake"
                  ? "Ulangi Upload Foto KTM"
                  : "Verifikasi Kartu Tanda Mahasiswa"
              }}
            </CardTitle>
            <CardDescription class="text-[#364156] text-sm leading-relaxed max-w-md mx-auto">
              <template v-if="verification?.status === 'retake'">
                Panitia meminta kamu mengunggah ulang foto KTM dan swafoto sesuai panduan agar keabsahan suara dapat diverifikasi.
              </template>
              <template v-else>
                Unggah foto KTM serta foto wajah memegang KTM sebelum masuk ke bilik pemilihan.
              </template>
            </CardDescription>
            <div
              v-if="verification?.admin_note && verification?.status === 'retake'"
              class="mt-2 rounded-xl bg-amber-100/95 border border-amber-400 px-4 py-2.5 text-xs text-amber-950 font-medium text-left"
            >
              Catatan Panitia: {{ verification.admin_note }}
            </div>
          </div>

          <Link :href="route('verification')" class="block">
            <Button class="w-full gap-2 vote-btn-navy taste-press rounded-xl py-6 text-sm uppercase">
              <span>
                {{
                  verification?.status === "retake"
                    ? "Upload Ulang Foto"
                    : "Mulai Verifikasi KTM"
                }}
              </span>
              <ArrowRight class="size-4" />
            </Button>
          </Link>
        </CardContent>

        <!-- TAHAP 2 / 3: SUDAH VERIFIKASI & ADA ORGANISASI TERBUKA ATAU SUDAH VOTING -->
        <CardContent
          v-else-if="organizations.length > 0 || hasVotedAny"
          class="p-6 sm:px-8 space-y-5 border-b border-[#A87E3E]/30"
        >
          <!-- Banner Terima Kasih Jika Sudah Selesai Memilih Semua -->
          <div
            v-if="allOpenVoted || (hasVotedAny && pendingOrganizations.length === 0)"
            class="rounded-2xl border border-emerald-300 bg-emerald-50/90 p-5 text-center space-y-2.5"
          >
            <div class="size-12 mx-auto rounded-full bg-emerald-600 text-white flex items-center justify-center shadow-sm">
              <CheckCircle2 class="size-6" />
            </div>
            <h3 class="font-display text-lg sm:text-xl font-bold text-emerald-950">
              Terima Kasih Telah Menggunakan Hak Suara
            </h3>
            <p class="text-xs sm:text-sm text-emerald-900 leading-relaxed max-w-md mx-auto">
              Partisipasi kamu dalam PEMIRA Fasilkom 2027 telah tercatat dengan aman dan rahasia.
              {{
                verification?.status === "approved"
                  ? "Identitas KTM kamu telah disetujui dan suara dinyatakan sah."
                  : "Panitia sedang memvalidasi foto KTM untuk pengesahan suaramu."
              }}
            </p>
          </div>

          <!-- Organisasi yang Belum Dipilih -->
          <div v-if="pendingOrganizations.length > 0" class="space-y-3">
            <div class="text-center space-y-1">
              <CardTitle class="font-display text-[#0D1D3E] text-lg font-bold">
                Pilih Surat Suara
              </CardTitle>
              <CardDescription class="text-[#364156] text-xs sm:text-sm">
                Pilih organisasi berikut untuk memberikan hak suaramu.
              </CardDescription>
            </div>

            <div
              :class="[
                pendingOrganizations.length === 1
                  ? 'grid grid-cols-1 max-w-sm mx-auto'
                  : 'grid grid-cols-1 sm:grid-cols-2',
                'gap-3',
              ]"
            >
              <Link
                v-for="organization in pendingOrganizations"
                :key="organization.id"
                :href="route('vote.organization', { organization: organization.id })"
                class="block"
              >
                <Button
                  class="w-full vote-btn-navy taste-press rounded-xl py-4 sm:py-5 px-4 text-sm uppercase flex items-center justify-between gap-3 h-auto"
                >
                  <div class="flex items-center gap-2.5 min-w-0">
                    <Avatar class="size-8 border border-amber-200/40 bg-amber-500/20 shrink-0">
                      <AvatarImage
                        v-if="organization.logo"
                        :src="organization.logo"
                        :alt="organization.name"
                      />
                      <AvatarFallback class="bg-amber-400/20 text-[#fce7ba] font-display text-xs font-bold">
                        {{ organization.name?.[0]?.toUpperCase() ?? "O" }}
                      </AvatarFallback>
                    </Avatar>
                    <span class="truncate font-semibold">{{ organization.name }}</span>
                  </div>
                  <ArrowRight class="size-4 shrink-0" />
                </Button>
              </Link>
            </div>
          </div>

          <!-- Riwayat Partisipasi Organisasi yang Sudah Dipilih -->
          <div v-if="hasVotedAny" class="space-y-2.5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5c472d]">
              Bukti Partisipasi Tercatat
            </p>
            <div class="space-y-2">
              <div
                v-for="item in votedBallots"
                :key="item.id"
                class="flex items-center justify-between gap-3 rounded-xl border border-[#A87E3E]/35 bg-white/80 px-4 py-3"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <Avatar class="size-8 border border-[#A87E3E]/40 bg-[#0D1D3E] shrink-0">
                    <AvatarImage
                      v-if="item.organization_logo"
                      :src="item.organization_logo"
                      :alt="item.organization_name"
                    />
                    <AvatarFallback class="bg-[#0D1D3E] text-[#fce7ba] text-xs font-bold">
                      {{ item.organization_name?.[0]?.toUpperCase() ?? "O" }}
                    </AvatarFallback>
                  </Avatar>
                  <div class="min-w-0">
                    <p class="text-sm font-bold text-[#0D1D3E] truncate">
                      {{ item.organization_name }}
                    </p>
                    <p class="text-[11px] text-[#4b556b] tabular-nums">
                      Tercatat: {{ formatWaktu(item.confirmed_at) }}
                    </p>
                  </div>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 border border-emerald-300 px-2.5 py-1 text-[11px] font-semibold text-emerald-900 shrink-0">
                  <CheckCircle2 class="size-3.5" />
                  <span>Sudah Memilih</span>
                </span>
              </div>
            </div>
          </div>
        </CardContent>

        <!-- BELUM ADA PEMILIHAN DIBUKA -->
        <CardContent v-else class="p-6 sm:px-8 border-b border-[#A87E3E]/30">
          <div class="text-center space-y-2 py-2">
            <div class="size-12 mx-auto rounded-full bg-[#0D1D3E]/10 text-[#0D1D3E] flex items-center justify-center">
              <CalendarClock class="size-6" />
            </div>
            <CardTitle class="font-display text-[#0D1D3E] text-lg font-bold">
              Belum Ada Sesi Pemilihan
            </CardTitle>
            <CardDescription class="text-[#364156] text-sm max-w-md mx-auto">
              Saat ini belum ada sesi pemungutan suara yang dibuka. Pantau jadwal pelaksanaan di halaman beranda atau tunggu pengumuman resmi panitia.
            </CardDescription>
          </div>
        </CardContent>

        <CardFooter
          class="px-6 py-5 flex flex-col sm:flex-row items-center justify-between gap-3"
        >
          <p class="text-xs sm:text-sm text-[#364156] text-center sm:text-left">
            Butuh bantuan?
            <a
              :href="`https://wa.me/${page.props.pemira?.support_whatsapp ?? '62859183994546'}`"
              target="_blank"
              rel="noopener noreferrer"
              class="text-[#8a570c] hover:text-[#6e1324] underline font-semibold ml-1 transition-colors"
            >
              Hubungi Panitia
            </a>
          </p>
          <Link :href="route('logout')" method="post" as="button" class="w-full sm:w-fit">
            <Button
              variant="outline"
              class="w-full gap-2 vote-btn-outline taste-press rounded-full px-5 text-xs uppercase min-h-[42px]"
            >
              <LogOut class="size-3.5" />
              <span>Keluar Akun</span>
            </Button>
          </Link>
        </CardFooter>
      </Card>

      <!-- AKSES ADMIN / PANITIA -->
      <Card v-if="user.type === 'admin' || user.type === 'committee'" class="vote-parchment-card border-0">
        <CardContent class="p-5 sm:px-8 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <div class="size-10 rounded-xl bg-[#0D1D3E] text-[#fce7ba] flex items-center justify-center shrink-0">
              <ShieldCheck v-if="user.type === 'admin'" class="size-5" />
              <Vote v-else class="size-5" />
            </div>
            <div>
              <p class="font-bold text-sm text-[#0D1D3E]">
                {{ user.type === "admin" ? "Akses Administrator" : "Akses Panitia" }}
              </p>
              <p class="text-xs text-[#4b556b]">
                {{ user.type === "admin" ? "Kelola verifikasi, kandidat, dan jalannya pemilihan." : "Pantau sesi pemilihan dan verifikasi suara." }}
              </p>
            </div>
          </div>
          <Link v-if="user.type === 'admin'" :href="route('admin.dashboard')" class="sm:shrink-0">
            <Button class="w-full sm:w-auto gap-2 vote-btn-navy rounded-xl px-5 py-2.5 text-xs uppercase">
              <LayoutDashboard class="size-4" />
              <span>Dashboard Admin</span>
            </Button>
          </Link>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
