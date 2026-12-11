<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";

export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import FormMessage from "@/components/FormMessage.vue";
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
import { MAJOR_OPTIONS, formatMajor } from "@/lib/majors";
import { Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft, Building2, ImageUp, Info, Plus, Trash2 } from "lucide-vue-next";
import { ref } from "vue";

const form = useForm({
  logo: <File | undefined>undefined,
  major: "",
  name: "",
});

const logoInput = ref<HTMLInputElement | null>(null);
const logoURL = ref<string>();

const setLogo = (event: Event) => {
  const target = event.target as HTMLInputElement;
  form.logo = target.files?.[0];

  if (form.logo) {
    const reader = new FileReader();
    reader.onload = (e) => {
      logoURL.value = e.target?.result as string;
    };
    reader.readAsDataURL(form.logo);
  }
};

const removeLogo = () => {
  form.logo = undefined;
  logoURL.value = undefined;
  if (logoInput.value) logoInput.value.value = "";
};
</script>

<template>
  <Teleport defer to="#header">
    <Breadcrumb>
      <BreadcrumbList>
        <BreadcrumbItem>
          <BreadcrumbLink as-child>
            <Link :href="route('admin.candidates.index')">Calon &amp; Tipe</Link>
          </BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator />
        <BreadcrumbItem>
          <BreadcrumbPage>Tambah Organisasi</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 max-w-5xl w-full space-y-6">
    <!-- Top Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold tracking-tight">Tambah Organisasi Baru</h1>
        <p class="text-sm text-muted-foreground">
          Buat wadah pemilihan tingkat fakultas atau program studi (misalnya BLM &amp; BEM atau Himpunan Prodi).
        </p>
      </div>
      <Link :href="route('admin.candidates.index')">
        <Button type="button" variant="outline" size="sm" class="gap-1.5">
          <ArrowLeft class="size-4" />
          <span>Kembali</span>
        </Button>
      </Link>
    </div>

    <form
      class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
      @submit.prevent="form.post(route('admin.organizations.store'))"
    >
      <!-- Kolom Kiri: Data Organisasi -->
      <Card class="lg:col-span-7">
        <CardHeader class="border-b pb-4">
          <div class="flex items-center gap-2.5">
            <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
              <Building2 class="size-4" />
            </div>
            <div>
              <CardTitle class="text-base">Informasi Organisasi</CardTitle>
              <CardDescription>Tentukan nama organisasi dan cakupan program studi pemilih.</CardDescription>
            </div>
          </div>
        </CardHeader>
        <CardContent class="p-6 space-y-5">
          <div class="space-y-2">
            <Label for="org-name">Nama Organisasi</Label>
            <Input
              id="org-name"
              v-model="form.name"
              placeholder="Contoh: BLM & BEM FASILKOM 2027"
              autofocus
            />
            <FormMessage v-if="form.errors.name" variant="error">
              {{ form.errors.name }}
            </FormMessage>
          </div>

          <div class="space-y-2">
            <Label for="org-major">Cakupan Program Studi</Label>
            <select
              id="org-major"
              v-model="form.major"
              class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-1.5 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
            >
              <option
                v-for="opt in MAJOR_OPTIONS"
                :key="opt.value"
                :value="opt.value"
              >
                {{ opt.label }}
              </option>
            </select>
            <FormMessage>
              Pilih "Semua Prodi (Fakultas)" jika seluruh mahasiswa Fasilkom berhak memilih di organisasi ini.
            </FormMessage>
            <FormMessage v-if="form.errors.major" variant="error">
              {{ form.errors.major }}
            </FormMessage>
          </div>

          <div class="pt-4 border-t flex items-center justify-between gap-3">
            <Link :href="route('admin.candidates.index')">
              <Button type="button" variant="outline">Batal</Button>
            </Link>
            <Button type="submit" :disabled="form.processing">
              {{ form.processing ? "Menyimpan..." : "Tambah Organisasi" }}
            </Button>
          </div>
        </CardContent>
      </Card>

      <!-- Kolom Kanan: Upload Logo & Ringkasan -->
      <div class="lg:col-span-5 space-y-5">
        <Card>
          <CardHeader class="pb-3">
            <CardTitle class="text-base">Logo Organisasi</CardTitle>
            <CardDescription>Format JPG, PNG, atau WEBP maksimal 2 MB.</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <input
              ref="logoInput"
              type="file"
              class="sr-only"
              accept="image/jpeg, image/png, image/webp"
              @change="setLogo"
            />
            <button
              type="button"
              class="w-full rounded-xl border-2 border-dashed border-border hover:border-primary/60 bg-muted/20 p-6 flex flex-col items-center justify-center gap-3 transition-colors"
              @click="logoInput?.click()"
            >
              <img
                v-if="logoURL"
                :src="logoURL"
                alt="Preview Logo"
                class="size-24 rounded-xl object-contain bg-white p-1.5 border shadow-sm"
              />
              <div
                v-else
                class="size-16 rounded-full bg-muted flex items-center justify-center text-muted-foreground"
              >
                <Plus class="size-6" />
              </div>
              <div class="text-center space-y-0.5">
                <p class="text-sm font-medium text-foreground">
                  {{ logoURL ? "Klik untuk mengganti logo" : "Unggah logo organisasi" }}
                </p>
                <p class="text-xs text-muted-foreground">Opsional, tampil di kartu pemilih</p>
              </div>
            </button>
            <div v-if="logoURL" class="flex justify-center gap-2">
              <Button type="button" variant="outline" size="sm" @click="logoInput?.click()">
                <ImageUp class="size-3.5 mr-1.5" />
                Ganti Logo
              </Button>
              <Button
                type="button"
                variant="outline"
                size="sm"
                class="text-destructive border-destructive/30 hover:bg-destructive/10"
                @click="removeLogo"
              >
                <Trash2 class="size-3.5 mr-1.5" />
                Hapus
              </Button>
            </div>
            <FormMessage v-if="form.errors.logo" variant="error">
              {{ form.errors.logo }}
            </FormMessage>
          </CardContent>
        </Card>

        <Card class="bg-muted/30">
          <CardContent class="p-4 flex items-start gap-3 text-xs text-muted-foreground leading-relaxed">
            <Info class="size-4 text-primary shrink-0 mt-0.5" />
            <div class="space-y-1">
              <p class="font-semibold text-foreground">
                Target Saat Ini: {{ formatMajor(form.major || null) }}
              </p>
              <p>
                Setelah organisasi dibuat, tambahkan Tipe Pemilihan di dalamnya (misalnya Ketua &amp; Wakil BEM, BLM Informatika, atau BLM Sistem Informasi).
              </p>
            </div>
          </CardContent>
        </Card>
      </div>
    </form>
  </div>
</template>
