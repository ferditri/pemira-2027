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
import { PageProps } from "@/types";
import { Link, useForm, usePage } from "@inertiajs/vue3";
import { ArrowLeft, Info, Layers } from "lucide-vue-next";

const props = defineProps<{
  new_ordering: number;
}>();

const page = usePage<PageProps>();
const organization = page.props.organization;
const isFromOrg =
  typeof window !== "undefined" &&
  new URLSearchParams(window.location.search).get("from") === "org";

const backUrl =
  isFromOrg && organization
    ? route("admin.organizations.show", { organization: organization.id })
    : route("admin.candidates.index", {
        _query: organization ? { org: organization.id } : {},
      });

const form = useForm({
  name: "",
  year: "",
  major: "",
  min_candidates: 1,
  ordering: props.new_ordering,
});
</script>

<template>
  <Teleport defer to="#header">
    <Breadcrumb>
      <BreadcrumbList>
        <BreadcrumbItem>
          <BreadcrumbLink as-child>
            <Link :href="route('admin.candidates.index', { _query: organization ? { org: organization.id } : {} })">
              Calon &amp; Tipe
            </Link>
          </BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator />
        <BreadcrumbItem v-if="organization">
          <BreadcrumbLink as-child>
            <Link :href="route('admin.organizations.show', { organization: organization.id })">
              {{ organization.name }}
            </Link>
          </BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator v-if="organization" />
        <BreadcrumbItem>
          <BreadcrumbPage>Tambah Tipe</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 max-w-5xl w-full space-y-6">
    <!-- Top Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold tracking-tight">Tambah Tipe Pemilihan</h1>
        <p class="text-sm text-muted-foreground">
          Tambahkan surat suara baru di dalam organisasi {{ organization?.name }}.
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
      @submit.prevent="
        form.post(
          route('admin.organizations.groups.store', {
            organization: organization?.id,
          }),
        )
      "
    >
      <!-- Kolom Kiri: Form Tipe -->
      <Card class="lg:col-span-7">
        <CardHeader class="border-b pb-4">
          <div class="flex items-center gap-2.5">
            <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
              <Layers class="size-4" />
            </div>
            <div>
              <CardTitle class="text-base">Pengaturan Tipe / Grup</CardTitle>
              <CardDescription>Lengkapi nama tipe, filter pemilih, dan aturan pemilihan.</CardDescription>
            </div>
          </div>
        </CardHeader>
        <CardContent class="p-6 space-y-5">
          <div class="space-y-2">
            <Label for="group-name">Nama Tipe / Grup</Label>
            <Input
              id="group-name"
              v-model="form.name"
              placeholder="Contoh: Ketua & Wakil Ketua BEM atau BLM Informatika"
              autofocus
            />
            <FormMessage v-if="form.errors.name" variant="error">
              {{ form.errors.name }}
            </FormMessage>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-2">
              <Label for="group-major">Program Studi (Opsional)</Label>
              <select
                id="group-major"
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
              <FormMessage v-if="form.errors.major" variant="error">
                {{ form.errors.major }}
              </FormMessage>
            </div>

            <div class="space-y-2">
              <Label for="group-year">Angkatan (Opsional)</Label>
              <Input
                id="group-year"
                v-model="form.year"
                placeholder="Contoh: 24 (kosong = semua)"
              />
              <FormMessage v-if="form.errors.year" variant="error">
                {{ form.errors.year }}
              </FormMessage>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-2">
              <Label for="group-min">Minimal Pilihan Calon</Label>
              <Input
                id="group-min"
                v-model="form.min_candidates"
                type="number"
                min="1"
              />
              <FormMessage>
                Jumlah minimal calon yang wajib dipilih saat pemungutan suara.
              </FormMessage>
              <FormMessage v-if="form.errors.min_candidates" variant="error">
                {{ form.errors.min_candidates }}
              </FormMessage>
            </div>

            <div class="space-y-2">
              <Label for="group-order">Urutan Tampil</Label>
              <Input id="group-order" v-model="form.ordering" type="number" min="1" />
              <FormMessage>
                Urutan kemunculan surat suara saat pemilih memilih.
              </FormMessage>
              <FormMessage v-if="form.errors.ordering" variant="error">
                {{ form.errors.ordering }}
              </FormMessage>
            </div>
          </div>

          <div class="pt-4 border-t flex items-center justify-between gap-3">
            <Link :href="backUrl">
              <Button type="button" variant="outline">Batal</Button>
            </Link>
            <Button type="submit" :disabled="form.processing">
              {{ form.processing ? "Menyimpan..." : "Tambah Tipe" }}
            </Button>
          </div>
        </CardContent>
      </Card>

      <!-- Kolom Kanan: Ringkasan Aturan -->
      <div class="lg:col-span-5 space-y-4">
        <Card>
          <CardHeader class="border-b pb-3.5">
            <CardTitle class="text-base">Ringkasan Aturan Tipe</CardTitle>
            <CardDescription>Pratinjau hak akses dan konfigurasi surat suara.</CardDescription>
          </CardHeader>
          <CardContent class="p-5 space-y-3 text-sm">
            <div class="flex items-center justify-between gap-2 py-1.5 border-b">
              <span class="text-muted-foreground">Organisasi</span>
              <span class="font-medium text-right">{{ organization?.name }}</span>
            </div>
            <div class="flex items-center justify-between gap-2 py-1.5 border-b">
              <span class="text-muted-foreground">Nama Tipe</span>
              <span class="font-medium text-right">{{ form.name.trim() || "Belum diisi" }}</span>
            </div>
            <div class="flex items-center justify-between gap-2 py-1.5 border-b">
              <span class="text-muted-foreground">Target Prodi</span>
              <span class="font-medium text-right">{{ formatMajor(form.major || null) }}</span>
            </div>
            <div class="flex items-center justify-between gap-2 py-1.5 border-b">
              <span class="text-muted-foreground">Target Angkatan</span>
              <span class="font-medium tabular-nums text-right">
                {{ form.year.trim() ? `Angkatan 20${form.year.trim()}` : "Semua Angkatan" }}
              </span>
            </div>
            <div class="flex items-center justify-between gap-2 py-1.5 border-b">
              <span class="text-muted-foreground">Minimal Pilihan</span>
              <span class="font-medium tabular-nums">{{ form.min_candidates || 1 }} calon</span>
            </div>
            <div class="flex items-center justify-between gap-2 py-1.5">
              <span class="text-muted-foreground">Urutan Bilik</span>
              <span class="font-medium tabular-nums">#{{ form.ordering || 1 }}</span>
            </div>
          </CardContent>
        </Card>

        <Card class="bg-muted/30">
          <CardContent class="p-4 flex items-start gap-3 text-xs text-muted-foreground leading-relaxed">
            <Info class="size-4 text-primary shrink-0 mt-0.5" />
            <p>
              Pilih "Semua Prodi (Fakultas)" untuk pemilihan umum seperti BEM, atau pilih prodi tertentu untuk perwakilan BLM tingkat jurusan.
            </p>
          </CardContent>
        </Card>
      </div>
    </form>
  </div>
</template>
