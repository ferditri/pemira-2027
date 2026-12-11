<script setup lang="ts">
import Flash from "@/components/Flash.vue";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { useEnterMotion } from "@/composables/useMotion";
import { PageProps } from "@/types";
import { usePage } from "@inertiajs/vue3";
import { ArrowLeft, HelpCircle, LogIn } from "lucide-vue-next";
import { ref } from "vue";

const page = usePage<PageProps>();
const cardRef = ref<HTMLElement | null>(null);
useEnterMotion(cardRef, "[data-enter]", { y: 12, duration: 0.45, staggerDelay: 0.05 });
</script>

<template>
  <div class="vote-royal-bg flex items-center justify-center p-4 sm:p-6">
    <div ref="cardRef" class="max-w-md w-full">
      <Card class="w-full vote-parchment-card border-0">
        <CardHeader class="text-center text-pretty pt-6 pb-4 px-6 sm:px-8">
          <div data-enter class="flex justify-start mb-3">
            <a href="/" class="vote-back-link">
              <ArrowLeft class="size-3.5" />
              <span>Kembali ke Beranda</span>
            </a>
          </div>

          <img
            data-enter
            src="/assets/images/vote/logo-vote.webp"
            alt="Logo PEMIRA Fasilkom 2027"
            class="size-24 sm:size-28 mx-auto mb-3 drop-shadow-md object-contain"
          />

          <CardTitle
            data-enter
            class="font-display text-2xl sm:text-4xl font-bold text-[#0D1D3E] tracking-wide"
          >
            PEMIRA
          </CardTitle>
          <p data-enter class="text-sm sm:text-base font-bold text-[#0D1D3E] tracking-wide mt-1">
            Fakultas Ilmu Komputer 2027
          </p>
          <CardDescription data-enter class="text-[#364156] font-medium text-xs sm:text-sm mt-1">
            Universitas Pembangunan Nasional "Veteran" Jawa Timur
          </CardDescription>
        </CardHeader>

        <CardContent data-enter class="px-6 sm:px-8 pb-5 space-y-3">
          <a :href="route('auth.redirect')" class="block">
            <Button
              size="lg"
              class="w-full gap-2.5 vote-btn-navy taste-press rounded-xl py-6 text-sm uppercase min-h-[48px]"
            >
              <LogIn class="size-4" />
              <span>Masuk dengan Google UPN</span>
            </Button>
          </a>
          <p class="text-xs text-center text-[#4b556b]">
            Wajib menggunakan email resmi mahasiswa (<span class="font-semibold text-[#0D1D3E]">@student.upnjatim.ac.id</span>)
          </p>
          <Flash />
        </CardContent>

        <CardFooter data-enter class="px-6 sm:px-8 pb-7 pt-2 border-t border-[#A87E3E]/25 justify-center">
          <p class="text-xs sm:text-sm text-[#364156] flex items-center justify-center gap-1.5 flex-wrap">
            <HelpCircle class="size-3.5 text-[#8a601b]" />
            <span>Kendala login?</span>
            <a
              :href="`https://wa.me/${page.props.pemira?.support_whatsapp ?? '62859183994546'}`"
              target="_blank"
              rel="noopener noreferrer"
              class="text-[#8a570c] hover:text-[#6e1324] underline font-semibold transition-colors"
            >
              Hubungi Panitia
            </a>
          </p>
        </CardFooter>
      </Card>
    </div>
  </div>
</template>
