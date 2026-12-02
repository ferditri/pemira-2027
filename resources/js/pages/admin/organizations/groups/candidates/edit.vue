<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";
export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import ConfirmationDialog from "@/components/ConfirmationDialog.vue";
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
import { Link, router, useForm, usePage } from "@inertiajs/vue3";
import { Box, Plus, Trash2 } from "lucide-vue-next";
import { ref, watch } from "vue";

const props = defineProps<{
  candidate: Candidate;
}>();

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
      form.name_1 = previousName1.value.trim().toLowerCase() === "kotak kosong"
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

// Hapus foto calon 1 (ketua)
const removePicture1 = () => {
  form.picture = undefined;
  form.remove_picture = true;
  pictureURL.value = undefined;
  if (pictureInput.value) {
    pictureInput.value.value = "";
  }
};

// Hapus foto calon 2 (wakil)
const removePicture2 = () => {
  form.picture_2 = undefined;
  form.remove_picture_2 = true;
  picture2URL.value = undefined;
  if (picture2Input.value) {
    picture2Input.value.value = "";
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
          <BreadcrumbPage>Ubah Calon</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>
  <div class="flex-1">
    <Card class="max-w-sm">
      <CardHeader>
        <CardTitle>Ubah Calon</CardTitle>
        <CardDescription>Silakan lengkapi data calon di bawah ini</CardDescription>
      </CardHeader>
      <CardContent>
        <form
          class="space-y-4"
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
                Aktifkan untuk menjadikan entri ini sebagai pilihan Kotak Kosong.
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
                  @error="pictureURL = undefined"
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
                  @click="removePicture1"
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
                  @error="picture2URL = undefined"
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
                  @click="removePicture2"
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
              <Input v-model="form.name_2" />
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
          <div class="flex flex-row-reverse justify-between pt-2">
            <Button type="submit" :disabled="form.processing">Simpan</Button>
            <Link :href="backUrl">
              <Button type="button" variant="outline"> Kembali </Button>
            </Link>
          </div>
        </form>
        <div class="mt-4 pt-4 border-t">
          <ConfirmationDialog
            title="Hapus Calon?"
            description="Calon ini akan dihapus dari daftar pemilihan. Lanjutkan?"
            confirm-label="Ya, Hapus"
            variant="destructive"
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
            <Button type="button" variant="destructive" class="w-full gap-2">
              <Trash2 class="size-4" />
              Hapus Calon
            </Button>
          </ConfirmationDialog>
        </div>
      </CardContent>
    </Card>
  </div>
</template>