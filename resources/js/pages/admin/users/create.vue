<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";

export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import FormMessage from "@/components/FormMessage.vue";
import Select from "@/components/Select.vue";
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from "@/components/ui/breadcrumb";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { SelectItem } from "@/components/ui/select";
import { Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft, Info, ShieldCheck, UserPlus, Vote } from "lucide-vue-next";

const props = withDefaults(
  defineProps<{
    type?: string;
  }>(),
  {
    type: "admin",
  },
);

const initialType = props.type === "committee" ? "committee" : "admin";
const backUrl = route("admin.users.index", { _query: { type: initialType } });

const form = useForm({
  type: initialType,
  npm: "",
  email: "",
  name: "",
});
</script>

<template>
  <Teleport defer to="#header">
    <Breadcrumb>
      <BreadcrumbList>
        <BreadcrumbItem>
          <BreadcrumbLink as-child>
            <Link :href="backUrl">Pengguna</Link>
          </BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator />
        <BreadcrumbItem>
          <BreadcrumbPage>Tambah Baru</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 max-w-5xl w-full space-y-6">
    <!-- Top Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold tracking-tight">Tambah Pengguna Baru</h1>
        <p class="text-sm text-muted-foreground">
          Daftarkan akun administrator atau panitia rekapitulasi. Akun pemilih dibuat otomatis saat mahasiswa di Daftar Pemilih login pertama kali.
        </p>
      </div>
      <Link :href="backUrl">
        <Button type="button" variant="outline" size="sm" class="gap-1.5">
          <ArrowLeft class="size-4" />
          <span>Kembali</span>
        </Button>
      </Link>
    </div>

    <form
      class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
      @submit.prevent="form.post(route('admin.users.store'))"
    >
      <!-- Kolom Kiri: Form Pengguna -->
      <Card class="lg:col-span-7">
        <CardHeader class="border-b pb-4">
          <div class="flex items-center gap-2.5">
            <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
              <UserPlus class="size-4" />
            </div>
            <div>
              <CardTitle class="text-base">Data Akun Pengguna</CardTitle>
              <CardDescription>Gunakan email resmi mahasiswa (@student.upnjatim.ac.id) untuk login Google OAuth.</CardDescription>
            </div>
          </div>
        </CardHeader>
        <CardContent class="p-6 space-y-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-2">
              <Label>Peran</Label>
              <Select v-model="form.type">
                <SelectItem value="admin">Admin</SelectItem>
                <SelectItem value="committee">Panitia</SelectItem>
              </Select>
              <FormMessage v-if="form.errors.type" variant="error">
                {{ form.errors.type }}
              </FormMessage>
            </div>
            <div class="space-y-2">
              <Label for="user-npm">NPM</Label>
              <Input id="user-npm" v-model="form.npm" placeholder="Contoh: 25082010135" autofocus />
              <FormMessage v-if="form.errors.npm" variant="error">
                {{ form.errors.npm }}
              </FormMessage>
            </div>
          </div>

          <div class="space-y-2">
            <Label for="user-name">Nama Lengkap</Label>
            <Input id="user-name" v-model="form.name" placeholder="Sesuai data akademik mahasiswa" />
            <FormMessage v-if="form.errors.name" variant="error">
              {{ form.errors.name }}
            </FormMessage>
          </div>

          <div class="space-y-2">
            <Label for="user-email">Email Mahasiswa</Label>
            <Input
              id="user-email"
              v-model="form.email"
              type="email"
              placeholder="npm@student.upnjatim.ac.id"
            />
            <FormMessage v-if="form.errors.email" variant="error">
              {{ form.errors.email }}
            </FormMessage>
          </div>

          <div class="pt-4 border-t flex items-center justify-between gap-3">
            <Link :href="backUrl">
              <Button type="button" variant="outline">Batal</Button>
            </Link>
            <Button type="submit" :disabled="form.processing">
              {{ form.processing ? "Menyimpan..." : "Tambah Pengguna" }}
            </Button>
          </div>
        </CardContent>
      </Card>

      <!-- Kolom Kanan: Panduan Hak Akses Peran -->
      <Card class="lg:col-span-5">
        <CardHeader class="border-b pb-3.5">
          <CardTitle class="text-base">Panduan Hak Akses Peran</CardTitle>
          <CardDescription>Ringkasan kewenangan masing-masing peran sistem.</CardDescription>
        </CardHeader>
        <CardContent class="p-5 space-y-4 text-xs leading-relaxed">
          <div class="flex items-start gap-3">
            <div class="size-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
              <ShieldCheck class="size-4" />
            </div>
            <div>
              <p class="font-semibold text-sm text-foreground">Admin</p>
              <p class="text-muted-foreground">
                Akses penuh panel panitia: kelola verifikasi KTM, calon &amp; tipe, kandidat landing, kontrol sesi pemilihan, daftar pemilih, dan pengguna.
              </p>
            </div>
          </div>
          <div class="flex items-start gap-3 pt-3 border-t">
            <div class="size-8 rounded-lg bg-amber-500/15 text-amber-800 flex items-center justify-center shrink-0">
              <Vote class="size-4" />
            </div>
            <div>
              <p class="font-semibold text-sm text-foreground">Panitia (Committee)</p>
              <p class="text-muted-foreground">
                Mengakses panel organisasi untuk membuka/menutup sesi pemilihan serta melakukan rekapitulasi validasi surat suara.
              </p>
            </div>
          </div>
          <div class="flex items-start gap-3 pt-3 border-t rounded-lg bg-muted/40 p-3">
            <Info class="size-4 text-primary shrink-0 mt-0.5" />
            <div class="space-y-1.5">
              <p class="font-semibold text-xs text-foreground">Bagaimana dengan Pemilih (Voter)?</p>
              <p class="text-muted-foreground">
                Pemilih tidak perlu ditambahkan manual di sini. Semua mahasiswa yang NPM-nya ada di Daftar Pemilih otomatis terdaftar sebagai Pemilih saat login Google pertama kali.
              </p>
              <Link
                :href="route('admin.whitelists.index')"
                class="inline-flex items-center font-medium text-primary hover:underline"
              >
                Buka Daftar Pemilih
              </Link>
            </div>
          </div>
        </CardContent>
      </Card>
    </form>
  </div>
</template>
