<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";

export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import ConfirmationDialog from "@/components/ConfirmationDialog.vue";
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
import { Textarea } from "@/components/ui/textarea";
import { PageProps } from "@/types";
import { Link, router, useForm, usePage } from "@inertiajs/vue3";
import {
  AlertTriangle,
  ArrowLeft,
  Box,
  ImageUp,
  Info,
  Plus,
  Trash2,
  UserCheck,
} from "lucide-vue-next";
import { computed, ref, watch } from "vue";

const props = defineProps<{
  candidate: Candidate;
  isSingleCandidate?: boolean;
}>();

const page = usePage<PageProps>();
const organization = page.props.organization;
const group = page.props.group;

const isSingleCandidate = computed(
  () =>
    props.isSingleCandidate ??
    (/\bblm\b/i.test(group?.name ?? "") && !/wakil/i.test(group?.name ?? "")),
);

const isFromGroup =
  typeof window !== "undefined" &&
  new URLSearchParams(window.location.search).get("from") === "group";

const backUrl = isFromGroup
  ? route("admin.organizations.groups.show", {
      organization: organization?.id,
      group: group?.id,
    })
  : route("admin.candidates.index", {
      _query: organization ? { org: organization.id } : {},
    });

const form = useForm({
  _method: "put",
  is_blank_box: Boolean(props.candidate.is_blank_box),
  picture: <File | undefined>undefined,
  picture_2: <File | undefined>undefined,
  remove_picture: false,
  remove_picture_2: false,
  name_1: props.candidate.name_1,
  name_2: props.candidate.name_2 ?? "",
  vision: props.candidate.vision,
  mission: props.candidate.mission,
});

const previousName1 = ref(props.candidate.name_1);

watch(
  () => form.is_blank_box,
  (isBlank) => {
    if (isBlank) {
      if (form.name_1.trim().toLowerCase() !== "kotak kosong") {
        previousName1.value = form.name_1;
      }
      form.name_1 = "Kotak Kosong";
    } else if (form.name_1.trim().toLowerCase() === "kotak kosong") {
      form.name_1 =
        previousName1.value.trim().toLowerCase() === "kotak kosong"
          ? ""
          : previousName1.value;
    }
  },
);

const pictureInput = ref<HTMLInputElement | null>(null);
const picture2Input = ref<HTMLInputElement | null>(null);
const pictureURL = ref<string | undefined>(props.candidate.picture ?? undefined);
const picture2URL = ref<string | undefined>(props.candidate.picture_2 ?? undefined);

const setPicture = (event: Event, field: "picture" | "picture_2") => {
  const file = (event.target as HTMLInputElement).files?.[0];
  form[field] = file;

  if (!file) return;

  if (field === "picture") {
    form.remove_picture = false;
  } else {
    form.remove_picture_2 = false;
  }

  const reader = new FileReader();
  reader.onload = (e) => {
    const url = e.target?.result as string;
    if (field === "picture") {
      pictureURL.value = url;
    } else {
      picture2URL.value = url;
    }
  };
  reader.readAsDataURL(file);
};

const removePicture1 = () => {
  form.picture = undefined;
  form.remove_picture = true;
  pictureURL.value = undefined;
  if (pictureInput.value) pictureInput.value.value = "";
};

const removePicture2 = () => {
  form.picture_2 = undefined;
  form.remove_picture_2 = true;
  picture2URL.value = undefined;
  if (picture2Input.value) picture2Input.value.value = "";
};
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
        <BreadcrumbItem v-if="organization && group">
          <BreadcrumbLink as-child>
            <Link :href="route('admin.organizations.groups.show', { organization: organization.id, group: group.id })">
              {{ group.name }}
            </Link>
          </BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator v-if="organization && group" />
        <BreadcrumbItem>
          <BreadcrumbPage>Ubah Calon</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 max-w-5xl w-full space-y-6">
    <!-- Top Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="space-y-1">
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-2xl font-bold tracking-tight">Ubah Data Calon</h1>
          <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-muted border">
            {{ organization?.name }} · {{ group?.name }}
          </span>
        </div>
        <p class="text-sm text-muted-foreground">
          {{
            isSingleCandidate
              ? "Perbarui nama, foto, visi, atau misi calon untuk tipe pemilihan ini."
              : "Perbarui nama, foto pasangan, visi, atau misi kandidat untuk tipe pemilihan ini."
          }}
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
          route('admin.organizations.groups.candidates.update', {
            organization: organization?.id,
            group: group?.id,
            candidate: candidate.id,
            _query: isFromGroup ? { from: 'group' } : {},
          }),
        )
      "
    >
      <!-- Kolom Kiri: Identitas & Visi Misi -->
      <Card class="lg:col-span-7">
        <CardHeader class="border-b pb-4">
          <div class="flex items-center gap-2.5">
            <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
              <UserCheck class="size-4" />
            </div>
            <div>
              <CardTitle class="text-base">Identitas &amp; Visi Misi</CardTitle>
              <CardDescription>Data ini akan ditampilkan langsung di bilik suara pemilih.</CardDescription>
            </div>
          </div>
        </CardHeader>
        <CardContent class="p-6 space-y-5">
          <!-- Toggle Opsi Kotak Kosong -->
          <label
            class="flex items-start gap-3 rounded-xl border p-3.5 cursor-pointer transition-colors"
            :class="
              form.is_blank_box
                ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/20'
                : 'border-border hover:bg-muted/40'
            "
          >
            <input
              v-model="form.is_blank_box"
              type="checkbox"
              class="mt-0.5 size-4 rounded border-input accent-primary"
            />
            <div class="space-y-0.5">
              <div class="flex items-center gap-1.5 text-sm font-semibold">
                <Box class="size-4 text-amber-600" />
                <span>Opsi Kotak Kosong</span>
              </div>
              <p class="text-xs text-muted-foreground leading-relaxed">
                Aktifkan untuk menjadikan entri ini sebagai pilihan Kotak Kosong.
              </p>
            </div>
          </label>
          <FormMessage v-if="form.errors.is_blank_box" variant="error">
            {{ form.errors.is_blank_box }}
          </FormMessage>

          <div v-if="form.is_blank_box" class="space-y-2">
            <Label for="edit-cand-name-1">Label Opsi</Label>
            <Input
              id="edit-cand-name-1"
              v-model="form.name_1"
              placeholder="Kotak Kosong"
              autofocus
            />
            <FormMessage v-if="form.errors.name_1" variant="error">
              {{ form.errors.name_1 }}
            </FormMessage>
          </div>

          <template v-else>
            <div
              class="grid grid-cols-1 gap-4"
              :class="!isSingleCandidate ? 'sm:grid-cols-2' : ''"
            >
              <div class="space-y-2">
                <Label for="edit-cand-name-1">
                  {{ isSingleCandidate ? "Nama Calon" : "Nama Ketua / Calon 1" }}
                </Label>
                <Input id="edit-cand-name-1" v-model="form.name_1" autofocus />
                <FormMessage v-if="form.errors.name_1" variant="error">
                  {{ form.errors.name_1 }}
                </FormMessage>
              </div>
              <div v-if="!isSingleCandidate" class="space-y-2">
                <Label for="edit-cand-name-2">Nama Wakil / Calon 2</Label>
                <Input
                  id="edit-cand-name-2"
                  v-model="form.name_2"
                  placeholder="Kosongkan jika calon tunggal"
                />
                <FormMessage v-if="form.errors.name_2" variant="error">
                  {{ form.errors.name_2 }}
                </FormMessage>
              </div>
            </div>

            <div class="space-y-2">
              <Label for="edit-cand-vision">Visi</Label>
              <Textarea id="edit-cand-vision" v-model="form.vision" rows="4" />
              <FormMessage v-if="form.errors.vision" variant="error">
                {{ form.errors.vision }}
              </FormMessage>
            </div>

            <div class="space-y-2">
              <Label for="edit-cand-mission">Misi</Label>
              <Textarea id="edit-cand-mission" v-model="form.mission" rows="6" />
              <FormMessage v-if="form.errors.mission" variant="error">
                {{ form.errors.mission }}
              </FormMessage>
            </div>
          </template>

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

      <!-- Kolom Kanan: Foto Calon & Zona Berbahaya -->
      <div class="lg:col-span-5 space-y-4">
        <Card v-if="!form.is_blank_box">
          <CardHeader class="border-b pb-3.5">
            <CardTitle class="text-base">
              {{ isSingleCandidate ? "Foto Calon" : "Foto Pasangan Calon" }}
            </CardTitle>
            <CardDescription>
              {{
                isSingleCandidate
                  ? "Format JPG, PNG, atau WEBP maksimal 2 MB."
                  : "Format JPG, PNG, atau WEBP maksimal 2 MB per foto."
              }}
            </CardDescription>
          </CardHeader>
          <CardContent
            class="p-5 grid gap-4"
            :class="isSingleCandidate ? 'grid-cols-1' : 'grid-cols-2'"
          >
            <!-- Foto Ketua / Calon 1 -->
            <div
              class="space-y-2 text-center"
              :class="isSingleCandidate ? 'max-w-[240px] w-full mx-auto' : ''"
            >
              <Label class="block text-xs font-semibold">
                {{ isSingleCandidate ? "Foto Calon" : "Foto Ketua / Calon 1" }}
              </Label>
              <input
                ref="pictureInput"
                type="file"
                class="sr-only"
                accept="image/jpeg, image/png, image/webp"
                @change="setPicture($event, 'picture')"
              />
              <button
                type="button"
                class="w-full aspect-square rounded-xl border-2 border-dashed border-border hover:border-primary/60 bg-muted/20 overflow-hidden flex items-center justify-center transition-colors"
                @click="pictureInput?.click()"
              >
                <img
                  v-if="pictureURL"
                  :src="pictureURL"
                  alt="Foto Ketua / Calon 1"
                  class="size-full object-cover"
                  @error="pictureURL = undefined"
                />
                <div v-else class="flex flex-col items-center gap-1.5 text-muted-foreground p-2">
                  <Plus class="size-5" />
                  <span class="text-[11px] font-medium">Pilih Foto</span>
                </div>
              </button>
              <div class="flex justify-center gap-2">
                <button
                  type="button"
                  class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                  @click="pictureInput?.click()"
                >
                  <ImageUp class="size-3" />
                  <span>{{ pictureURL ? "Ganti" : "Unggah" }}</span>
                </button>
                <button
                  v-if="pictureURL"
                  type="button"
                  class="inline-flex items-center gap-1 text-xs font-medium text-destructive hover:underline"
                  @click="removePicture1"
                >
                  <Trash2 class="size-3" />
                  <span>Hapus</span>
                </button>
              </div>
              <FormMessage v-if="form.errors.picture" variant="error">
                {{ form.errors.picture }}
              </FormMessage>
            </div>

            <!-- Foto Wakil / Calon 2 -->
            <div v-if="!isSingleCandidate" class="space-y-2 text-center">
              <Label class="block text-xs font-semibold">Foto Wakil (Opsional)</Label>
              <input
                ref="picture2Input"
                type="file"
                class="sr-only"
                accept="image/jpeg, image/png, image/webp"
                @change="setPicture($event, 'picture_2')"
              />
              <button
                type="button"
                class="w-full aspect-square rounded-xl border-2 border-dashed border-border hover:border-primary/60 bg-muted/20 overflow-hidden flex items-center justify-center transition-colors"
                @click="picture2Input?.click()"
              >
                <img
                  v-if="picture2URL"
                  :src="picture2URL"
                  alt="Foto Wakil / Calon 2"
                  class="size-full object-cover"
                  @error="picture2URL = undefined"
                />
                <div v-else class="flex flex-col items-center gap-1.5 text-muted-foreground p-2">
                  <Plus class="size-5" />
                  <span class="text-[11px] font-medium">Pilih Foto</span>
                </div>
              </button>
              <div class="flex justify-center gap-2">
                <button
                  type="button"
                  class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                  @click="picture2Input?.click()"
                >
                  <ImageUp class="size-3" />
                  <span>{{ picture2URL ? "Ganti" : "Unggah" }}</span>
                </button>
                <button
                  v-if="picture2URL"
                  type="button"
                  class="inline-flex items-center gap-1 text-xs font-medium text-destructive hover:underline"
                  @click="removePicture2"
                >
                  <Trash2 class="size-3" />
                  <span>Hapus</span>
                </button>
              </div>
              <FormMessage v-if="form.errors.picture_2" variant="error">
                {{ form.errors.picture_2 }}
              </FormMessage>
            </div>
          </CardContent>
        </Card>

        <Card v-else class="bg-amber-50/60 border-amber-300/70">
          <CardContent class="p-5 flex items-start gap-3 text-xs text-amber-950 leading-relaxed">
            <Info class="size-4 text-amber-700 shrink-0 mt-0.5" />
            <div class="space-y-1">
              <p class="font-semibold">Mode Kotak Kosong Aktif</p>
              <p>
                Kartu kotak kosong dirender otomatis dengan ikon khusus di bilik pemilihan tanpa foto kandidat maupun visi &amp; misi.
              </p>
            </div>
          </CardContent>
        </Card>

        <!-- Zona Berbahaya yang tenang & terpisah dari form submit -->
        <Card class="border-destructive/30 bg-destructive/5">
          <CardContent class="p-4 flex items-center justify-between gap-3">
            <div class="space-y-0.5 min-w-0">
              <p class="text-xs font-semibold text-destructive flex items-center gap-1.5">
                <AlertTriangle class="size-3.5 shrink-0" />
                <span>Hapus Calon</span>
              </p>
              <p class="text-xs text-muted-foreground">
                Menghapus kandidat secara permanen jika belum memiliki suara masuk.
              </p>
            </div>
            <ConfirmationDialog
              title="Hapus Calon?"
              description="Calon ini akan dihapus dari daftar pemilihan. Lanjutkan?"
              destructive
              confirm-text="Ya, Hapus"
              @accept="
                router.delete(
                  route('admin.organizations.groups.candidates.destroy', {
                    organization: organization?.id,
                    group: group?.id,
                    candidate: candidate.id,
                    _query: isFromGroup ? { from: 'group' } : {},
                  }),
                )
              "
            >
              <Button
                type="button"
                variant="outline"
                size="sm"
                class="shrink-0 text-destructive border-destructive/40 hover:bg-destructive hover:text-destructive-foreground"
              >
                <Trash2 class="size-3.5 mr-1.5" />
                Hapus
              </Button>
            </ConfirmationDialog>
          </CardContent>
        </Card>
      </div>
    </form>
  </div>
</template>
