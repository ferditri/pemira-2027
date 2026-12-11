<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";

export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import ConfirmationDialog from "@/components/ConfirmationDialog.vue";
import GroupEditCard from "@/components/GroupEditCard.vue";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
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
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { formatMajor } from "@/lib/majors";
import { PageProps } from "@/types";
import { Link, router, usePage } from "@inertiajs/vue3";
import { ArrowLeft, Edit, Trash2, UserPlus } from "lucide-vue-next";

const props = defineProps<{
  group: Group;
}>();

const page = usePage<PageProps>();
const organization = page.props.organization;

const edit = (candidate: Candidate) => {
  router.visit(
    route("admin.organizations.groups.candidates.edit", {
      organization: organization?.id,
      group: props.group.id,
      candidate: candidate.id,
      _query: { from: "group" },
    }),
  );
};

const destroy = (candidate: Candidate) => {
  router.delete(
    route("admin.organizations.groups.candidates.destroy", {
      organization: organization?.id,
      group: props.group.id,
      candidate: candidate.id,
      _query: { from: "group" },
    }),
  );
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
        <BreadcrumbItem>
          <BreadcrumbPage>{{ group.name }}</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 max-w-6xl w-full space-y-6">
    <!-- Top Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="space-y-1">
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-2xl font-bold tracking-tight">{{ group.name }}</h1>
          <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-muted border">
            {{ formatMajor(group.major) }}
          </span>
          <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-muted border tabular-nums">
            {{ group.year ? `Angkatan 20${group.year}` : "Semua Angkatan" }}
          </span>
        </div>
        <p class="text-sm text-muted-foreground">
          {{ organization?.name }} · Kelola aturan tipe dan daftar calon di dalamnya.
        </p>
      </div>
      <Link :href="route('admin.candidates.index', { _query: organization ? { org: organization.id } : {} })">
        <Button variant="outline" size="sm" class="gap-1.5">
          <ArrowLeft class="size-4" />
          <span>Kembali</span>
        </Button>
      </Link>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <div class="lg:col-span-5">
        <GroupEditCard :group="group" />
      </div>

      <div class="lg:col-span-7">
        <Card>
          <CardHeader class="border-b pb-4 flex-row items-center justify-between gap-4">
            <div class="space-y-0.5">
              <CardTitle class="text-base">Daftar Calon</CardTitle>
              <CardDescription>
                {{ group.candidates?.length ?? 0 }} calon terdaftar pada tipe ini.
              </CardDescription>
            </div>
            <Link
              :href="
                route('admin.organizations.groups.candidates.create', {
                  organization: organization?.id,
                  group: props.group.id,
                  _query: { from: 'group' },
                })
              "
            >
              <Button size="sm" class="gap-1.5 shrink-0">
                <UserPlus class="size-4" />
                <span>Tambah Calon</span>
              </Button>
            </Link>
          </CardHeader>
          <CardContent class="p-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead class="pl-5">Calon 1 / Ketua</TableHead>
                  <TableHead>Calon 2 / Wakil</TableHead>
                  <TableHead class="text-right pr-5">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                <TableRow v-if="!group.candidates?.length">
                  <TableCell class="text-center text-muted-foreground py-8" colspan="3">
                    Belum ada calon pada tipe ini.
                  </TableCell>
                </TableRow>
                <TableRow v-for="candidate in group.candidates" :key="candidate.id">
                  <TableCell class="pl-5">
                    <div class="flex items-center gap-2.5">
                      <Avatar class="size-8 border shrink-0">
                        <AvatarImage v-if="candidate.picture" :src="candidate.picture" />
                        <AvatarFallback class="text-xs font-semibold">
                          {{ candidate.name_1[0] }}
                        </AvatarFallback>
                      </Avatar>
                      <div class="min-w-0">
                        <p class="font-medium text-sm truncate">{{ candidate.name_1 }}</p>
                        <span
                          v-if="candidate.is_blank_box"
                          class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800"
                        >
                          Kotak Kosong
                        </span>
                      </div>
                    </div>
                  </TableCell>
                  <TableCell class="text-sm text-muted-foreground">
                    {{ candidate.name_2 || "-" }}
                  </TableCell>
                  <TableCell class="text-right pr-5">
                    <div class="inline-flex items-center gap-1.5">
                      <Button
                        size="icon"
                        variant="outline"
                        class="size-8"
                        title="Edit calon"
                        @click="edit(candidate)"
                      >
                        <Edit class="size-3.5" />
                      </Button>
                      <ConfirmationDialog
                        title="Hapus Calon?"
                        :description="`Calon ${candidate.name_1} akan dihapus dari tipe ${group.name}.`"
                        destructive
                        confirm-text="Ya, Hapus"
                        @accept="destroy(candidate)"
                      >
                        <Button
                          size="icon"
                          variant="outline"
                          class="size-8 text-destructive border-destructive/30 hover:bg-destructive hover:text-destructive-foreground"
                          title="Hapus calon"
                        >
                          <Trash2 class="size-3.5" />
                        </Button>
                      </ConfirmationDialog>
                    </div>
                  </TableCell>
                </TableRow>
              </TableBody>
            </Table>
          </CardContent>
        </Card>
      </div>
    </div>
  </div>
</template>
