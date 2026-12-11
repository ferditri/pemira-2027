<script lang="ts" setup>
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { User } from "@/types";
import { useForm } from "@inertiajs/vue3";
import { CheckCircle2, XCircle } from "lucide-vue-next";

const props = defineProps<{
  organization: Organization;
  ballot: Ballot;
  user: User;
  verification: UserVerification | null;
}>();

const submit = (verified = true) => {
  useForm({
    ballot_id: props.ballot.id,
    verified: verified ? 1 : 0,
  }).post(
    route("organizations.recap.validate.store", {
      organization: props.organization.id,
    }),
  );
};
</script>

<template>
  <div class="p-4 sm:p-6 space-y-4 bg-background min-h-dvh max-w-5xl mx-auto">
    <Card class="shadow-sm">
      <CardHeader class="text-center space-y-1">
        <CardTitle class="text-xl">Validasi Surat Suara</CardTitle>
        <CardDescription class="font-mono tabular-nums">
          {{ user.npm }} · {{ user.name }}
        </CardDescription>
      </CardHeader>
      <CardContent class="flex justify-center gap-3">
        <Button variant="destructive" class="gap-1.5" @click="submit(false)">
          <XCircle class="size-4" />
          <span>Tidak Sah</span>
        </Button>
        <Button class="bg-emerald-600 hover:bg-emerald-700 text-white gap-1.5" @click="submit(true)">
          <CheckCircle2 class="size-4" />
          <span>Sah</span>
        </Button>
      </CardContent>
    </Card>

    <div v-if="verification" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <Card class="overflow-hidden">
        <CardHeader class="py-3 px-4 border-b">
          <CardTitle class="text-sm">Foto KTM Pemilih</CardTitle>
        </CardHeader>
        <CardContent class="p-3 bg-muted/20">
          <img
            :src="route('verifications.media', { verification: verification.id, type: 'ktm' })"
            alt="Foto KTM Pemilih"
            class="w-full rounded-lg object-contain max-h-[60dvh]"
          />
        </CardContent>
      </Card>
      <Card class="overflow-hidden">
        <CardHeader class="py-3 px-4 border-b">
          <CardTitle class="text-sm">Swafoto Memegang KTM</CardTitle>
        </CardHeader>
        <CardContent class="p-3 bg-muted/20">
          <img
            :src="route('verifications.media', { verification: verification.id, type: 'verification' })"
            alt="Foto Selfie Memegang KTM"
            class="w-full rounded-lg object-contain max-h-[60dvh]"
          />
        </CardContent>
      </Card>
    </div>
    <Card v-else>
      <CardContent class="p-6 text-center text-sm text-muted-foreground">
        Berkas foto verifikasi pemilih tidak ditemukan atau belum tersedia.
      </CardContent>
    </Card>
  </div>
</template>
