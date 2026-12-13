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
import { PageProps, User } from "@/types";
import { Link, useForm, usePage } from "@inertiajs/vue3";
import { ArrowLeft, Info, ShieldCheck, UserCog, Users, Vote } from "lucide-vue-next";

const props = defineProps<{
  user: User;
  isTargetSuperAdmin?: boolean;
}>();

const page = usePage<PageProps>();
const isSelf = page.props.auth.user.id === props.user.id;
const isRoleLocked = isSelf || !!props.isTargetSuperAdmin;
const backUrl = route("admin.users.index", {
  _query: { type: props.user.type === "committee" ? "committee" : "admin" },
});

const form = useForm({
  type: props.user.type,
  npm: props.user.npm,
  email: props.user.email,
  name: props.user.name,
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
          <BreadcrumbPage>Ubah Pengguna</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 max-w-5xl w-full space-y-6">
    <!-- Top Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold tracking-tight">Ubah Data Pengguna</h1>
        <p class="text-sm text-muted-foreground">
          Perbarui peran, NPM, nama, atau alamat email milik {{ user.name }}.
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
      @submit.prevent="form.put(route('admin.users.update', { user: user.id }))"
    >
      <!-- Kolom Kiri: Form Edit Pengguna -->
      <Card class="lg:col-span-7">
        <CardHeader class="border-b pb-4">
          <div class="flex items-center gap-2.5">
            <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
              <UserCog class="size-4" />
            </div>
            <div>
              <CardTitle class="text-base">Informasi Akun</CardTitle>
              <CardDescription>Perubahan peran berlaku segera pada sesi login berikutnya.</CardDescription>
            </div>
          </div>
        </CardHeader>
        <CardContent class="p-6 space-y-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-2">
              <Label>Peran</Label>
              <Select v-model="form.type" :disabled="isRoleLocked">
                <SelectItem value="admin">Admin</SelectItem>
                <SelectItem value="committee">Panitia</SelectItem>
                <SelectItem value="voter">Pemilih (Cabut Akses Panel)</SelectItem>
              </Select>
              <FormMessage v-if="form.errors.type" variant="error">
                {{ form.errors.type }}
              </FormMessage>
            </div>

            <div class="space-y-2">
              <Label for="edit-user-npm">NPM</Label>
              <Input id="edit-user-npm" v-model="form.npm" autofocus />
              <FormMessage v-if="form.errors.npm" variant="error">
                {{ form.errors.npm }}
              </FormMessage>
            </div>
          </div>

          <div
            v-if="isTargetSuperAdmin || isSelf"
            class="rounded-xl border bg-muted/40 p-3 flex items-start gap-2.5 text-xs text-muted-foreground"
          >
            <Info class="size-4 text-primary shrink-0 mt-0.5" />
            <p v-if="isTargetSuperAdmin">
              Akun Super Admin (PEMIRA_ADMIN_EMAILS) dilindungi dan perannya tidak dapat diubah.
            </p>
            <p v-else>
              Peran akun Anda sendiri tidak dapat diturunkan selama sedang login.
            </p>
          </div>

          <div class="space-y-2">
            <Label for="edit-user-name">Nama Lengkap</Label>
            <Input id="edit-user-name" v-model="form.name" />
            <FormMessage v-if="form.errors.name" variant="error">
              {{ form.errors.name }}
            </FormMessage>
          </div>

          <div class="space-y-2">
            <Label for="edit-user-email">Email Mahasiswa</Label>
            <Input id="edit-user-email" v-model="form.email" type="email" />
            <FormMessage v-if="form.errors.email" variant="error">
              {{ form.errors.email }}
            </FormMessage>
          </div>

          <div class="pt-4 border-t flex items-center justify-between gap-3">
            <Link :href="backUrl">
              <Button type="button" variant="outline">Batal</Button>
            </Link>
            <Button type="submit" :disabled="form.processing">
              {{ form.processing ? "Menyimpan..." : "Simpan Perubahan" }}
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
                Mengakses panel organisasi untuk memantau sesi pemilihan serta melakukan rekapitulasi validasi surat suara.
              </p>
            </div>
          </div>
          <div class="flex items-start gap-3 pt-3 border-t">
            <div class="size-8 rounded-lg bg-muted text-foreground flex items-center justify-center shrink-0">
              <Users class="size-4" />
            </div>
            <div>
              <p class="font-semibold text-sm text-foreground">Pemilih (Voter)</p>
              <p class="text-muted-foreground">
                Akun mahasiswa peserta PEMIRA yang hanya dapat mengakses alur verifikasi KTM dan bilik pemungutan suara.
              </p>
            </div>
          </div>
        </CardContent>
      </Card>
    </form>
  </div>
</template>
