<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";

export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbList,
  BreadcrumbPage,
} from "@/components/ui/breadcrumb";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { formatMajor } from "@/lib/majors";
import { Link } from "@inertiajs/vue3";
import {
  ArrowRight,
  BarChart3,
  CheckCircle2,
  IdCard,
  ListChecks,
  ShieldCheck,
  UserCheck,
  Vote,
} from "lucide-vue-next";
import { computed } from "vue";

interface DashboardOrg extends Organization {
  groups_count?: number;
  candidates_count?: number;
  confirmed_ballots_count?: number;
  verified_ballots_count?: number;
}

interface DashboardStats {
  confirmed_ballots: number;
  total_ballots: number;
  verified_ballots: number;
  pending_verifications: number;
  approved_verifications: number;
  retake_verifications: number;
  rejected_verifications: number;
  open_organizations: number;
}

const props = withDefaults(
  defineProps<{
    whitelists: number;
    voters: number;
    committees: number;
    admins: number;
    organizations: DashboardOrg[];
    stats?: DashboardStats;
    allowRetake?: boolean;
  }>(),
  {
    allowRetake: false,
    stats: () => ({
      confirmed_ballots: 0,
      total_ballots: 0,
      verified_ballots: 0,
      pending_verifications: 0,
      approved_verifications: 0,
      retake_verifications: 0,
      rejected_verifications: 0,
      open_organizations: 0,
    }),
  },
);

const turnoutPercent = computed(() => {
  if (!props.whitelists) return 0;
  return Math.min(100, Math.round((props.stats.confirmed_ballots / props.whitelists) * 100));
});
</script>

<template>
  <Teleport defer to="#header">
    <Breadcrumb>
      <BreadcrumbList>
        <BreadcrumbItem>
          <BreadcrumbPage>Dashboard</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 min-w-0 space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground">
          Pusat Kendali PEMIRA
        </h1>
        <p class="text-sm text-muted-foreground mt-0.5">
          Pantau partisipasi pemilih, antrean verifikasi KTM, dan status pemilihan tiap organisasi.
        </p>
      </div>
      <div class="flex flex-wrap gap-2">
        <Link :href="route('admin.verifications.index', { status: 'pending' })">
          <Button variant="outline" class="gap-2">
            <IdCard class="size-4" />
            <span>Antrean Verifikasi</span>
            <span
              v-if="stats.pending_verifications > 0"
              class="rounded-full bg-amber-100 text-amber-900 border border-amber-300 px-2 py-0.5 text-[11px] font-bold tabular-nums"
            >
              {{ stats.pending_verifications }}
            </span>
          </Button>
        </Link>
        <Link :href="route('admin.elections.index')">
          <Button class="gap-2">
            <Vote class="size-4" />
            <span>Kontrol Pemilihan</span>
          </Button>
        </Link>
      </div>
    </div>

    <!-- 4 Purposeful KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <Card>
        <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
          <CardTitle class="text-sm font-medium text-muted-foreground">
            Partisipasi Suara
          </CardTitle>
          <Vote class="size-4 text-primary" />
        </CardHeader>
        <CardContent class="space-y-2">
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-3xl font-bold tabular-nums">{{ stats.confirmed_ballots }}</span>
            <span class="text-xs font-semibold text-muted-foreground tabular-nums">
              {{ turnoutPercent }}% dari {{ whitelists }} DPT
            </span>
          </div>
          <div class="h-1.5 w-full rounded-full bg-muted overflow-hidden">
            <div
              class="h-full rounded-full bg-primary transition-all duration-300"
              :style="{ width: `${turnoutPercent}%` }"
            />
          </div>
        </CardContent>
      </Card>

      <Link :href="route('admin.verifications.index', { status: 'pending' })" class="block">
        <Card
          class="h-full transition-colors hover:border-primary/60"
          :class="stats.pending_verifications > 0 ? 'border-amber-300 bg-amber-50/40' : ''"
        >
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium text-muted-foreground">
              Antrean Verifikasi KTM
            </CardTitle>
            <IdCard
              class="size-4"
              :class="stats.pending_verifications > 0 ? 'text-amber-700' : 'text-muted-foreground'"
            />
          </CardHeader>
          <CardContent class="space-y-1">
            <div class="text-3xl font-bold tabular-nums">
              {{ stats.pending_verifications }}
            </div>
            <p class="text-xs text-muted-foreground tabular-nums">
              <template v-if="props.allowRetake || stats.retake_verifications > 0">
                {{ stats.approved_verifications }} disetujui · {{ stats.retake_verifications }} re-take
              </template>
              <template v-else>
                {{ stats.approved_verifications }} sah · {{ stats.rejected_verifications }} tidak sah
              </template>
            </p>
          </CardContent>
        </Card>
      </Link>

      <Card>
        <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
          <CardTitle class="text-sm font-medium text-muted-foreground">
            Akun Pemilih Login
          </CardTitle>
          <UserCheck class="size-4 text-muted-foreground" />
        </CardHeader>
        <CardContent class="space-y-1">
          <div class="text-3xl font-bold tabular-nums">{{ voters }}</div>
          <p class="text-xs text-muted-foreground tabular-nums">
            Terdaftar dari {{ whitelists }} NPM di whitelist
          </p>
        </CardContent>
      </Card>

      <Card>
        <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
          <CardTitle class="text-sm font-medium text-muted-foreground">
            Sesi &amp; Tim Panitia
          </CardTitle>
          <ShieldCheck class="size-4 text-muted-foreground" />
        </CardHeader>
        <CardContent class="space-y-1">
          <div class="text-3xl font-bold tabular-nums">
            {{ stats.open_organizations }} / {{ organizations.length }}
          </div>
          <p class="text-xs text-muted-foreground tabular-nums">
            Sesi dibuka · {{ committees }} panitia, {{ admins }} admin
          </p>
        </CardContent>
      </Card>
    </div>

    <!-- Aksi Cepat Operasional -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
      <Link
        :href="route('admin.verifications.index')"
        class="group flex items-center justify-between rounded-xl border bg-card px-4 py-3.5 hover:border-primary/60 transition-colors"
      >
        <div class="flex items-center gap-3">
          <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <CheckCircle2 class="size-4" />
          </div>
          <div>
            <p class="text-sm font-semibold">Tinjau Foto KTM</p>
            <p class="text-xs text-muted-foreground">Setujui atau minta ulang verifikasi</p>
          </div>
        </div>
        <ArrowRight class="size-4 text-muted-foreground group-hover:translate-x-0.5 transition-transform" />
      </Link>

      <Link
        :href="route('admin.whitelists.index')"
        class="group flex items-center justify-between rounded-xl border bg-card px-4 py-3.5 hover:border-primary/60 transition-colors"
      >
        <div class="flex items-center gap-3">
          <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <ListChecks class="size-4" />
          </div>
          <div>
            <p class="text-sm font-semibold">Kelola Daftar Pemilih</p>
            <p class="text-xs text-muted-foreground">Input atau cek NPM mahasiswa aktif</p>
          </div>
        </div>
        <ArrowRight class="size-4 text-muted-foreground group-hover:translate-x-0.5 transition-transform" />
      </Link>

      <Link
        :href="route('admin.candidates.index')"
        class="group flex items-center justify-between rounded-xl border bg-card px-4 py-3.5 hover:border-primary/60 transition-colors"
      >
        <div class="flex items-center gap-3">
          <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <BarChart3 class="size-4" />
          </div>
          <div>
            <p class="text-sm font-semibold">Atur Calon &amp; Tipe</p>
            <p class="text-xs text-muted-foreground">BEM, BLM prodi, dan kotak kosong</p>
          </div>
        </div>
        <ArrowRight class="size-4 text-muted-foreground group-hover:translate-x-0.5 transition-transform" />
      </Link>
    </div>

    <!-- Tabel Status Pemilihan per Organisasi (Tanpa Nested Cards) -->
    <Card>
      <CardHeader class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4">
        <div>
          <CardTitle class="text-lg">Status Pemilihan per Organisasi</CardTitle>
          <CardDescription>
            Ringkasan kondisi sesi voting, jumlah surat suara masuk, dan akses cepat rekapitulasi.
          </CardDescription>
        </div>
        <Link :href="route('admin.elections.index')">
          <Button variant="outline" size="sm" class="gap-1.5">
            <span>Buka Kontrol Lengkap</span>
            <ArrowRight class="size-3.5" />
          </Button>
        </Link>
      </CardHeader>

      <CardContent class="p-0 overflow-x-auto border-t">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead class="pl-6">Organisasi</TableHead>
              <TableHead class="hidden sm:table-cell">Cakupan</TableHead>
              <TableHead>Status Sesi</TableHead>
              <TableHead class="text-right">Suara Masuk</TableHead>
              <TableHead class="text-right hidden md:table-cell">Suara Sah</TableHead>
              <TableHead class="text-right pr-6">Aksi</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow v-if="!organizations.length">
              <TableCell colspan="6" class="text-center py-8 text-muted-foreground">
                Belum ada organisasi. Tambahkan melalui menu Kontrol Pemilihan atau Calon &amp; Tipe.
              </TableCell>
            </TableRow>
            <TableRow v-for="org in organizations" :key="org.id">
              <TableCell class="pl-6 font-medium">
                <div class="flex items-center gap-3">
                  <Avatar class="size-9 border shrink-0">
                    <AvatarImage v-if="org.logo" :src="org.logo" :alt="org.name" />
                    <AvatarFallback class="text-xs font-bold">{{ org.name[0] }}</AvatarFallback>
                  </Avatar>
                  <div>
                    <p class="font-semibold text-sm">{{ org.name }}</p>
                    <p class="text-xs text-muted-foreground sm:hidden">{{ formatMajor(org.major) }}</p>
                  </div>
                </div>
              </TableCell>
              <TableCell class="hidden sm:table-cell text-sm text-muted-foreground">
                {{ formatMajor(org.major) }}
              </TableCell>
              <TableCell>
                <span
                  class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full border whitespace-nowrap"
                  :class="
                    org.is_open
                      ? 'bg-emerald-100 text-emerald-900 border-emerald-300'
                      : 'bg-slate-100 text-slate-700 border-slate-300'
                  "
                >
                  <span
                    class="size-1.5 rounded-full"
                    :class="org.is_open ? 'bg-emerald-600' : 'bg-slate-500'"
                  />
                  {{ org.is_open ? "Dibuka" : "Ditutup" }}
                </span>
              </TableCell>
              <TableCell class="text-right font-semibold tabular-nums">
                {{ org.confirmed_ballots_count ?? 0 }}
              </TableCell>
              <TableCell class="text-right hidden md:table-cell font-semibold text-emerald-700 tabular-nums">
                {{ org.verified_ballots_count ?? 0 }}
              </TableCell>
              <TableCell class="text-right pr-6 whitespace-nowrap">
                <div class="inline-flex items-center justify-end gap-1.5">
                  <Link :href="route('organizations.dashboard', { organization: org.id })">
                    <Button variant="ghost" size="sm">Detail</Button>
                  </Link>
                  <Link :href="route('organizations.recap.result', { organization: org.id })">
                    <Button variant="outline" size="sm">Hasil</Button>
                  </Link>
                </div>
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </CardContent>
    </Card>
  </div>
</template>
