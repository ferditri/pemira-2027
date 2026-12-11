<script lang="ts" setup>
import { Button } from "@/components/ui/button";
import {
  Card,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { PageProps } from "@/types";
import { Link, usePage } from "@inertiajs/vue3";
import { ArrowLeft, Play, RotateCcw } from "lucide-vue-next";

const page = usePage<PageProps>();
const isAdmin = page.props.auth.user.type === "admin";

const props = defineProps<{
  organization: Organization;
}>();
</script>

<template>
  <div class="min-h-dvh flex items-center justify-center p-4 bg-background">
    <Card class="max-w-md w-full shadow-sm">
      <CardHeader class="space-y-1.5">
        <CardTitle class="text-xl">Validasi Surat Suara</CardTitle>
        <CardDescription>
          Bukti foto verifikasi pemilih untuk <strong>{{ organization.name }}</strong> akan ditampilkan satu per satu untuk disahkan atau ditolak.
        </CardDescription>
      </CardHeader>
      <CardFooter class="flex flex-wrap items-center justify-between gap-2 border-t pt-4">
        <Link
          :href="
            isAdmin
              ? route('admin.elections.index')
              : route('organizations.dashboard', {
                  organization: props.organization.id,
                })
          "
        >
          <Button variant="outline" class="gap-1.5">
            <ArrowLeft class="size-4" />
            <span>Kembali</span>
          </Button>
        </Link>

        <div class="flex items-center gap-2">
          <Link
            :href="
              route('organizations.recap.reset', {
                organization: props.organization.id,
              })
            "
            method="post"
            as="button"
          >
            <Button variant="destructive" class="gap-1.5 taste-press">
              <RotateCcw class="size-4" />
              <span>Mulai Ulang</span>
            </Button>
          </Link>
          <Link
            :href="
              route('organizations.recap.validate', {
                organization: props.organization.id,
              })
            "
          >
            <Button class="gap-1.5">
              <Play class="size-4" />
              <span>Mulai</span>
            </Button>
          </Link>
        </div>
      </CardFooter>
    </Card>
  </div>
</template>
