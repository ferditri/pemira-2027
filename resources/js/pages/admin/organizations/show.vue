<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";

export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import OrganizationEditCard from "@/components/OrganizationEditCard.vue";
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
import { formatMajor } from "@/lib/majors";
import { PageProps } from "@/types";
import { Link, usePage } from "@inertiajs/vue3";
import { ArrowLeft, ArrowRight, Layers, Plus } from "lucide-vue-next";

defineProps<{
  groups: Group[];
}>();

const page = usePage<PageProps>();
const organization = page.props.organization;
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
        <BreadcrumbItem>
          <BreadcrumbPage>{{ organization?.name }}</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 max-w-6xl w-full space-y-6">
    <!-- Top Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="space-y-1">
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-2xl font-bold tracking-tight">{{ organization?.name }}</h1>
          <span v-if="organization" class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-muted border">
            {{ formatMajor(organization.major) }}
          </span>
        </div>
        <p class="text-sm text-muted-foreground">
          Kelola pengaturan organisasi serta daftar tipe pemilihan di dalamnya.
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
      <!-- Kiri: Pengaturan Organisasi -->
      <div class="lg:col-span-5">
        <OrganizationEditCard v-if="organization" :organization="organization" />
      </div>

      <!-- Kanan: Daftar Tipe Pemilihan -->
      <div class="lg:col-span-7">
        <Card>
          <CardHeader class="border-b pb-4 flex-row items-center justify-between gap-4">
            <div class="space-y-0.5">
              <CardTitle class="text-base flex items-center gap-2">
                <Layers class="size-4 text-primary" />
                <span>Tipe Pemilihan</span>
              </CardTitle>
              <CardDescription>
                Pilih tipe untuk mengelola daftar calon, atau tambahkan tipe baru.
              </CardDescription>
            </div>
            <Link
              :href="
                route('admin.organizations.groups.create', {
                  organization: organization?.id,
                  _query: { from: 'org' },
                })
              "
            >
              <Button size="sm" class="gap-1.5 shrink-0">
                <Plus class="size-4" />
                <span>Tambah Tipe</span>
              </Button>
            </Link>
          </CardHeader>
          <CardContent class="p-5 grid sm:grid-cols-2 gap-3.5">
            <Link
              v-for="group in groups"
              :key="group.id"
              :href="
                route('admin.organizations.groups.show', {
                  organization: organization?.id,
                  group: group.id,
                })
              "
              class="group block rounded-xl border bg-background p-4 hover:border-primary/60 hover:bg-muted/20 transition-all"
            >
              <div class="flex items-start justify-between gap-2">
                <p class="font-semibold text-sm text-foreground group-hover:text-primary transition-colors">
                  {{ group.name }}
                </p>
                <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-muted text-muted-foreground tabular-nums shrink-0">
                  Urutan #{{ group.ordering }}
                </span>
              </div>
              <div class="mt-3 flex items-center justify-between text-xs text-muted-foreground">
                <span class="tabular-nums">{{ group.candidates_count ?? 0 }} Calon</span>
                <span class="inline-flex items-center gap-1 font-medium text-foreground/80 group-hover:text-primary">
                  Kelola
                  <ArrowRight class="size-3" />
                </span>
              </div>
            </Link>

            <Link
              :href="
                route('admin.organizations.groups.create', {
                  organization: organization?.id,
                  _query: { from: 'org' },
                })
              "
              class="min-h-[96px] rounded-xl border-2 border-dashed border-border hover:border-primary/60 bg-muted/20 hover:bg-muted/40 flex flex-col items-center justify-center gap-1.5 text-muted-foreground hover:text-primary transition-colors p-4"
            >
              <Plus class="size-5" />
              <span class="text-xs font-medium">Tambah Tipe Baru</span>
            </Link>
          </CardContent>
        </Card>
      </div>
    </div>
  </div>
</template>
