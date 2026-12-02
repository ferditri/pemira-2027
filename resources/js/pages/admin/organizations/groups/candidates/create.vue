<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";
export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import FormMessage from "@/components/FormMessage.vue";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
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
import { Link, useForm, usePage } from "@inertiajs/vue3";
import { Box, Plus } from "lucide-vue-next";
import { ref, watch } from "vue";

const page = usePage<PageProps>();
const organization = page.props.organization;
const group = page.props.group;
const isFromGroup =
  typeof window !== "undefined" &&
  new URLSearchParams(window.location.search).get("from") === "group";
const backUrl = isFromGroup
  ? route("admin.organizations.groups.show", {
      organization: organization?.id,
      group: group?.id,
    })
  : route("admin.candidates.index");

const form = useForm({
  is_blank_box: false,
  picture: <File | undefined>undefined,
  picture_2: <File | undefined>undefined,
  name_1: "",
  name_2: "",
  vision: "",
  mission: "",
});

watch(
  () => form.is_blank_box,
  (isBlank) => {
    if (isBlank && !form.name_1.trim()) {
      form.name_1 = "Kotak Kosong";
    } else if (!isBlank && form.name_1.trim().toLowerCase() === "kotak kosong") {
      form.name_1 = "";
    }
  },
);

const pictureInput = ref<HTMLInputElement | null>(null);
const picture2Input = ref<HTMLInputElement | null>(null);
const pictureURL = ref<string>();
const picture2URL = ref<string>();

const setPicture = (event: Event, field: "picture" | "picture_2") => {
  const file = (event.target as HTMLInputElement).files?.[0];
  form[field] = file;

  if (!file) return;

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
const removePicture = (field: "picture" | "picture_2") => {
  form[field] = undefined;
  if (field === "picture") {
    pictureURL.value = undefined;
    if (pictureInput.value) pictureInput.value.value = "";
  } else {
    picture2URL.value = undefined;
    if (picture2Input.value) picture2Input.value.value = "";
  }
};
</script>

<template>
  <Teleport defer to="#header">
    <Breadcrumb>
      <BreadcrumbList>
        <BreadcrumbItem>
          <BreadcrumbLink :href="route('admin.candidates.index')">
            Calon &amp; Tipe
          </BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator />
        <BreadcrumbItem>
          <BreadcrumbLink
            :href="
              route('admin.organizations.groups.show', {
                organization: organization?.id,
                group: group?.id,
              })
            "
          >
            {{ organization?.name }} · {{ group?.name }}
          </BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator />
        <BreadcrumbItem>
          <BreadcrumbPage>Tambah Calon</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>
  <div class="flex-1">
    <Card class="max-w-sm">
      <CardHeader>
        <CardTitle>Tambah Calon Baru</CardTitle>
        <CardDescription>Silakan lengkapi data calon di bawah ini</CardDescription>
      </CardHeader>
      <CardContent>
        <form
          class="space-y-4"
          @submit.prevent="
            form.post(
              route('admin.organizations.groups.candidates.store', {
                organization: organization?.id,
                group: group?.id,
                _query: isFromGroup ? { from: 'group' } : {},
              }),
            )
          "
        >
          <!-- Toggle Opsi Kotak Kosong -->
          <label
            class="flex items-start gap-3 rounded-xl border p-3 cursor-pointer transition-colors"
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
                Aktifkan jika hanya ada 1 pasangan calon. Tidak perlu unggah foto atau isi visi &amp; misi.
              </p>
            </div>
          </label>
          <FormMessage v-if="form.errors.is_blank_box" variant="error">
            {{ form.errors.is_blank_box }}
          </FormMessage>

          <template v-if="!form.is_blank_box">
            <div class="flex justify-center gap-4">
              <!-- Foto Ketua / Calon 1 -->
              <div class="space-y-2 text-center">
                <Label class="block">Foto Ketua / Calon 1</Label>
                <input
                  ref="pictureInput"
                  type="file"
                  class="absolute -top-24 -left-24"
                  accept="image/jpeg, image/png, image/webp"
                  @change="setPicture($event, 'picture')"
                />
                <img
                  v-if="pictureURL"
                  :src="pictureURL"
                  alt="Foto Ketua / Calon 1"
                  class="mx-auto size-32 rounded-xl object-cover hover:opacity-75 cursor-pointer"
                  @click="pictureInput?.click()"
                />
                <Avatar
                  v-else
                  class="size-32 rounded-xl border-2 cursor-pointer hover:outline"
                  @click="pictureInput?.click()"
                >
                  <AvatarFallback>
                    <Plus class="size-4 text-muted-foreground" />
                  </AvatarFallback>
                </Avatar>
                <button
                  v-if="pictureURL"
                  type="button"
                  class="text-xs text-destructive hover:underline"
                  @click="removePicture('picture')"
                >
                  Hapus foto
                </button>
                <FormMessage v-if="form.errors.picture" variant="error">
                  {{ form.errors.picture }}
                </FormMessage>
              </div>

              <!-- Foto Wakil / Calon 2 -->
              <div class="space-y-2 text-center">
                <Label class="block">Foto Wakil / Calon 2</Label>
                <input
                  ref="picture2Input"
                  type="file"
                  class="absolute -top-24 -left-24"
                  accept="image/jpeg, image/png, image/webp"
                  @change="setPicture($event, 'picture_2')"
                />
                <img
                  v-if="picture2URL"
                  :src="picture2URL"
                  alt="Foto Wakil / Calon 2"
                  class="mx-auto size-32 rounded-xl object-cover hover:opacity-75 cursor-pointer"
                  @click="picture2Input?.click()"
                />
                <Avatar
                  v-else
                  class="size-32 rounded-xl border-2 cursor-pointer hover:outline"
                  @click="picture2Input?.click()"
                >
                  <AvatarFallback>
                    <Plus class="size-4 text-muted-foreground" />
                  </AvatarFallback>
                </Avatar>
                <button
                  v-if="picture2URL"
                  type="button"
                  class="text-xs text-destructive hover:underline"
                  @click="removePicture('picture_2')"
                >
                  Hapus foto
                </button>
                <FormMessage v-if="form.errors.picture_2" variant="error">
                  {{ form.errors.picture_2 }}
                </FormMessage>
              </div>
            </div>
          </template>

          <div class="space-y-2">
            <Label>{{ form.is_blank_box ? "Label Opsi" : "Nama Ketua / Calon 1" }}</Label>
            <Input
              v-model="form.name_1"
              :placeholder="form.is_blank_box ? 'Kotak Kosong' : ''"
              autofocus
            />
            <FormMessage v-if="form.errors.name_1" variant="error">
              {{ form.errors.name_1 }}
            </FormMessage>
          </div>

          <template v-if="!form.is_blank_box">
            <div class="space-y-2">
              <Label>Nama Wakil / Calon 2</Label>
              <Input v-model="form.name_2" placeholder="Kosongkan jika calon tunggal (misal BLM)" />
              <FormMessage v-if="form.errors.name_2" variant="error">
                {{ form.errors.name_2 }}
              </FormMessage>
            </div>
            <div class="space-y-2">
              <Label>Visi</Label>
              <Textarea v-model="form.vision" rows="3" />
              <FormMessage v-if="form.errors.vision" variant="error">
                {{ form.errors.vision }}
              </FormMessage>
            </div>
            <div class="space-y-2">
              <Label>Misi</Label>
              <Textarea v-model="form.mission" rows="4" />
              <FormMessage v-if="form.errors.mission" variant="error">
                {{ form.errors.mission }}
              </FormMessage>
            </div>
          </template>
          <div class="flex flex-row-reverse justify-between">
            <Button type="submit" :disabled="form.processing">Tambah</Button>
            <Link :href="backUrl">
              <Button type="button" variant="outline"> Kembali </Button>
            </Link>
          </div>
        </form>
      </CardContent>
    </Card>
  </div>
</template>