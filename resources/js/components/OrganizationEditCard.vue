<script lang="ts" setup>
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { MAJOR_OPTIONS } from "@/lib/majors";
import { useForm } from "@inertiajs/vue3";
import { AlertTriangle, ImageUp, Plus, Settings, Trash2 } from "lucide-vue-next";
import { ref } from "vue";
import ConfirmationDialog from "./ConfirmationDialog.vue";
import FormMessage from "./FormMessage.vue";
import { Avatar, AvatarFallback } from "./ui/avatar";
import { Button } from "./ui/button";
import { Input } from "./ui/input";
import { Label } from "./ui/label";

const props = defineProps<{
  organization: Organization;
}>();

const form = useForm({
  _method: "put",
  logo: <File | undefined>undefined,
  remove_logo: false,
  major: props.organization.major ?? "",
  name: props.organization.name,
});

const logoInput = ref<HTMLInputElement | null>(null);
const logoURL = ref<string | undefined>(props.organization.logo);

const setLogo = (event: Event) => {
  const target = event.target as HTMLInputElement;
  form.logo = target.files?.[0];
  form.remove_logo = false;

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
  form.remove_logo = true;
  logoURL.value = undefined;
  if (logoInput.value) logoInput.value.value = "";
};

const remove = () => {
  form.delete(
    route("admin.organizations.destroy", {
      organization: props.organization.id,
    }),
  );
};
</script>

<template>
  <div class="space-y-4">
    <Card>
      <CardHeader class="border-b pb-4 flex-row items-center justify-between gap-4">
        <div class="space-y-0.5">
          <CardTitle class="text-base">Pengaturan Organisasi</CardTitle>
          <CardDescription>Ubah identitas logo, nama, dan cakupan program studi.</CardDescription>
        </div>
        <Settings class="size-4 text-muted-foreground shrink-0" />
      </CardHeader>
      <CardContent class="p-5">
        <form
          class="space-y-4"
          @submit.prevent="
            form.post(
              route('admin.organizations.update', {
                organization: props.organization.id,
              }),
            )
          "
        >
          <div class="space-y-2 text-center">
            <Label class="block">Logo Organisasi</Label>
            <input
              ref="logoInput"
              type="file"
              class="sr-only"
              accept="image/jpeg, image/png, image/webp"
              @change="setLogo"
            />
            <img
              v-if="logoURL"
              :src="logoURL"
              alt="Logo"
              class="mx-auto size-24 rounded-xl border bg-white p-1.5 object-contain hover:opacity-80 cursor-pointer"
              @click="logoInput?.click()"
              @error="logoURL = undefined"
            />
            <Avatar
              v-else
              class="size-24 border-2 cursor-pointer hover:outline mx-auto"
              @click="logoInput?.click()"
            >
              <AvatarFallback>
                <Plus class="size-5 text-muted-foreground" />
              </AvatarFallback>
            </Avatar>
            <div class="flex justify-center gap-2 pt-1">
              <Button
                type="button"
                variant="outline"
                size="sm"
                @click="logoInput?.click()"
              >
                <ImageUp class="size-3.5 mr-1.5" />
                {{ logoURL ? "Ganti Logo" : "Unggah Logo" }}
              </Button>
              <Button
                v-if="logoURL"
                type="button"
                variant="outline"
                size="sm"
                class="text-destructive border-destructive/30 hover:bg-destructive/10"
                @click="removeLogo"
              >
                <Trash2 class="size-3.5 mr-1.5" />
                Hapus Logo
              </Button>
            </div>
            <FormMessage v-if="form.errors.logo" variant="error">
              {{ form.errors.logo }}
            </FormMessage>
          </div>

          <div class="space-y-2">
            <Label for="edit-org-name">Nama Organisasi</Label>
            <Input id="edit-org-name" v-model="form.name" />
            <FormMessage v-if="form.errors.name" variant="error">
              {{ form.errors.name }}
            </FormMessage>
          </div>

          <div class="space-y-2">
            <Label for="edit-org-major">Cakupan Program Studi</Label>
            <select
              id="edit-org-major"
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
              <option
                v-if="
                  form.major &&
                  !MAJOR_OPTIONS.some((o) => o.value === form.major)
                "
                :value="form.major"
              >
                Prodi {{ form.major }}
              </option>
            </select>
            <FormMessage>
              Pilih "Semua Prodi (Fakultas)" jika berlaku untuk seluruh fakultas (contoh: BLM &amp; BEM).
            </FormMessage>
            <FormMessage v-if="form.errors.major" variant="error">
              {{ form.errors.major }}
            </FormMessage>
          </div>

          <div class="pt-3 border-t flex justify-end">
            <Button type="submit" class="w-full" :disabled="form.processing">
              {{ form.processing ? "Menyimpan..." : "Simpan Perubahan" }}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>

    <!-- Zona Berbahaya yang tenang & jelas -->
    <Card class="border-destructive/30 bg-destructive/5">
      <CardContent class="p-4 flex items-center justify-between gap-3">
        <div class="space-y-0.5 min-w-0">
          <p class="text-xs font-semibold text-destructive flex items-center gap-1.5">
            <AlertTriangle class="size-3.5 shrink-0" />
            <span>Hapus Organisasi</span>
          </p>
          <p class="text-xs text-muted-foreground">
            Pastikan semua tipe pemilihan di dalamnya sudah dikosongkan.
          </p>
        </div>
        <ConfirmationDialog
          title="Hapus Organisasi?"
          :description="`Organisasi ${organization.name} akan dihapus permanen. Pastikan semua tipe/grup di dalamnya sudah kosong.`"
          destructive
          confirm-text="Ya, Hapus"
          @accept="remove"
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
</template>
