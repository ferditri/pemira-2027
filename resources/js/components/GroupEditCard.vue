<script lang="ts" setup>
import { MAJOR_OPTIONS } from "@/lib/majors";
import { PageProps } from "@/types";
import { useForm, usePage } from "@inertiajs/vue3";
import { AlertTriangle, Settings, Trash2 } from "lucide-vue-next";
import ConfirmationDialog from "./ConfirmationDialog.vue";
import FormMessage from "./FormMessage.vue";
import { Button } from "./ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "./ui/card";
import { Input } from "./ui/input";
import { Label } from "./ui/label";

const props = defineProps<{
  group: Group;
}>();

const page = usePage<PageProps>();
const organization = page.props.organization;

const form = useForm({
  name: props.group.name,
  year: props.group.year ?? "",
  major: props.group.major ?? "",
  min_candidates: props.group.min_candidates,
  ordering: props.group.ordering,
});

const remove = () => {
  form.delete(
    route("admin.organizations.groups.destroy", {
      organization: organization?.id,
      group: props.group.id,
    }),
  );
};
</script>

<template>
  <div class="space-y-4">
    <Card>
      <CardHeader class="border-b pb-4 flex-row items-center justify-between gap-4">
        <div class="space-y-0.5">
          <CardTitle class="text-base">Pengaturan Tipe</CardTitle>
          <CardDescription>Ubah nama tipe, filter prodi/angkatan, dan urutan.</CardDescription>
        </div>
        <Settings class="size-4 text-muted-foreground shrink-0" />
      </CardHeader>
      <CardContent class="p-5">
        <form
          class="space-y-4"
          @submit.prevent="
            form.put(
              route('admin.organizations.groups.update', {
                organization: organization?.id,
                group: group.id,
              }),
            )
          "
        >
          <div class="space-y-2">
            <Label for="edit-group-name">Nama Tipe / Grup</Label>
            <Input id="edit-group-name" v-model="form.name" />
            <FormMessage v-if="form.errors.name" variant="error">
              {{ form.errors.name }}
            </FormMessage>
          </div>

          <div class="space-y-2">
            <Label for="edit-group-major">Program Studi (Opsional)</Label>
            <select
              id="edit-group-major"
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
              Membatasi pemilih berdasarkan 2 digit kode prodi NPM.
            </FormMessage>
            <FormMessage v-if="form.errors.major" variant="error">
              {{ form.errors.major }}
            </FormMessage>
          </div>

          <div class="space-y-2">
            <Label for="edit-group-year">Angkatan (Opsional)</Label>
            <Input
              id="edit-group-year"
              v-model="form.year"
              placeholder="Contoh: 24 (kosong = semua angkatan)"
            />
            <FormMessage v-if="form.errors.year" variant="error">
              {{ form.errors.year }}
            </FormMessage>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div class="space-y-2">
              <Label for="edit-group-min">Minimal Pilihan</Label>
              <Input id="edit-group-min" v-model="form.min_candidates" type="number" min="1" />
              <FormMessage v-if="form.errors.min_candidates" variant="error">
                {{ form.errors.min_candidates }}
              </FormMessage>
            </div>
            <div class="space-y-2">
              <Label for="edit-group-order">Urutan Tampil</Label>
              <Input id="edit-group-order" v-model="form.ordering" type="number" min="1" />
              <FormMessage v-if="form.errors.ordering" variant="error">
                {{ form.errors.ordering }}
              </FormMessage>
            </div>
          </div>

          <div class="pt-3 border-t">
            <Button type="submit" class="w-full" :disabled="form.processing">
              {{ form.processing ? "Menyimpan..." : "Simpan Perubahan" }}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>

    <Card class="border-destructive/30 bg-destructive/5">
      <CardContent class="p-4 flex items-center justify-between gap-3">
        <div class="space-y-0.5 min-w-0">
          <p class="text-xs font-semibold text-destructive flex items-center gap-1.5">
            <AlertTriangle class="size-3.5 shrink-0" />
            <span>Hapus Tipe Pemilihan</span>
          </p>
          <p class="text-xs text-muted-foreground">
            Pastikan semua calon di dalam tipe ini sudah dikosongkan.
          </p>
        </div>
        <ConfirmationDialog
          title="Hapus Tipe Pemilihan?"
          :description="`Tipe ${group.name} akan dihapus permanen. Pastikan semua calon di dalamnya sudah kosong.`"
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
