<script lang="ts" setup>
import ConfirmationDialog from "@/components/ConfirmationDialog.vue";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { useEnterMotion } from "@/composables/useMotion";
import { Link, router } from "@inertiajs/vue3";
import { Box, Repeat2 } from "lucide-vue-next";
import { ref } from "vue";

const props = defineProps<{
  organization: Organization;
  details: BallotDetail[];
}>();

const isSubmitting = ref(false);
const rootRef = ref<HTMLElement | null>(null);
useEnterMotion(rootRef, "[data-enter]", { y: 14, duration: 0.48, staggerDelay: 0.06 });

// Kartu yang sedang menampilkan sisi wakil
const flippedIds = ref<number[]>([]);
const toggleFlip = (id: number) => {
  flippedIds.value = flippedIds.value.includes(id)
    ? flippedIds.value.filter((value) => value !== id)
    : [...flippedIds.value, id];
};

const fallbackPicture = "/assets/images/nav_logo_transparent.png";
const onImageError = (e: Event) => {
  const img = e.target as HTMLImageElement;
  if (!img.dataset.fallback) {
    img.dataset.fallback = "1";
    img.src = fallbackPicture;
  }
};

const isBlankBox = (c?: Candidate) =>
  Boolean(c?.is_blank_box) ||
  (c?.name_1 ?? "").trim().toLowerCase() === "kotak kosong";

// Kartu bisa di-flip jika ada data wakil dan bukan Kotak Kosong
const hasBack = (c?: Candidate) => !isBlankBox(c) && !!(c?.name_2 || c?.picture_2);
const frontPicture = (c?: Candidate) => c?.picture || fallbackPicture;
const backPicture = (c?: Candidate) => c?.picture_2 || c?.picture || fallbackPicture;

const sides = ["front", "back"] as const;

const submit = () => {
  if (isSubmitting.value) return;
  isSubmitting.value = true;

  router.post(
    route("vote.result.confirm", {
      organization: props.organization.id,
    }),
    {},
    {
      onFinish: () => {
        isSubmitting.value = false;
      },
    },
  );
};
</script>

<template>
  <div class="vote-bg flex items-center justify-center p-3 sm:p-6 lg:p-8">
    <img src="/assets/images/landing/bg-candidates.webp" alt="" class="vote-bg__img" />

    <div ref="rootRef" class="max-w-5xl w-full relative z-10">
      <Card data-enter class="vote-parchment-card border-0">
        <CardHeader class="text-center pt-4 sm:pt-8 pb-3 sm:pb-5 px-4 sm:px-6 border-b border-[#9c8256]/35">
          <CardTitle
            class="font-cinzel text-xl sm:text-4xl font-extrabold text-[#0c1d44] uppercase tracking-wider"
          >
            Konfirmasi Pilihan
          </CardTitle>
          <CardDescription class="text-[#3d4a66] text-xs sm:text-base font-medium mt-1">
            Pastikan pilihanmu sudah sesuai sebelum melanjutkan!
          </CardDescription>

          <div class="flex items-center justify-center gap-2.5 sm:gap-3.5 mt-2.5 sm:mt-5">
            <Link
              :href="
                route('vote.organization', {
                  organization: organization.id,
                })
              "
              class="flex-1 sm:flex-initial"
            >
              <Button
                class="w-full sm:w-auto vote-btn-outline rounded-lg px-4 sm:px-8 py-2.5 min-h-[42px] text-xs sm:text-sm uppercase"
              >
                Kembali
              </Button>
            </Link>

            <ConfirmationDialog
              title="Apakah kamu yakin dengan pilihanmu?"
              description="Pilihanmu tidak dapat diubah setelah ini."
              @accept="submit"
            >
              <Button
                :disabled="isSubmitting"
                class="flex-1 sm:flex-initial vote-btn-navy rounded-lg px-4 sm:px-8 py-2.5 min-h-[42px] text-xs sm:text-sm uppercase disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <span v-if="isSubmitting">Memproses...</span>
                <span v-else>Konfirmasi</span>
              </Button>
            </ConfirmationDialog>
          </div>
        </CardHeader>

        <CardContent class="pt-3 sm:pt-7 pb-4 sm:pb-10 px-3 sm:px-10">
          <!-- HP: kartu vertikal, Layar lebar: berjajar -->
          <div class="flex flex-col items-center gap-3 sm:flex-row sm:flex-wrap sm:justify-center sm:items-stretch sm:gap-7">
            <div
              v-for="detail in details"
              :key="detail.id"
              class="flex flex-col items-center gap-1.5 sm:gap-2 w-full max-w-[230px] sm:max-w-[280px]"
            >
              <h3
                class="font-cinzel text-center text-[#0c1d44] text-[11px] sm:text-base font-extrabold uppercase sm:tracking-wide leading-tight flex items-end justify-center sm:min-h-[3.75rem]"
              >
                {{ detail.group?.name }}
              </h3>

              <!-- Pilihan Kotak Kosong -->
              <div
                v-if="isBlankBox(detail.candidate)"
                class="vote-candidate-arch blank-box-card flex-1 w-full px-4 sm:px-5 pt-6 sm:pt-7 pb-5 sm:pb-6 text-center flex flex-col items-center justify-center gap-3"
              >
                <div
                  class="size-24 sm:size-36 rounded-full border-2 border-dashed border-[#a9782a] bg-[#f4e5c3]/75 flex flex-col items-center justify-center gap-1"
                >
                  <Box class="size-9 sm:size-12 text-[#8c6424]/80 stroke-[1.6]" />
                  <span class="font-cinzel text-[9px] font-bold tracking-widest text-[#7a5518] uppercase">
                    Kosong
                  </span>
                </div>
                <div class="space-y-1">
                  <p class="font-cinzel text-xs sm:text-sm font-extrabold text-[#5c1624] uppercase">
                    {{ detail.candidate?.name_1 || "Kotak Kosong" }}
                  </p>
                  <p class="text-[11px] text-[#4d3d26]">
                    Tidak memilih pasangan calon
                  </p>
                </div>
              </div>

              <!-- Kartu Pilihan Paslon / Calon -->
              <div v-else class="card-flip flex flex-1 w-full">
                <div
                  class="card-flip-inner w-full"
                  :class="{ 'is-flipped': flippedIds.includes(detail.id) }"
                >
                  <template v-for="side in sides" :key="side">
                    <div
                      v-if="side === 'front' || hasBack(detail.candidate)"
                      :class="['card-face flex', side === 'back' ? 'card-face-back' : '']"
                    >
                      <div
                        class="vote-candidate-arch flex-1 px-3 sm:px-5 pt-6 sm:pt-7 pb-5 sm:pb-6 text-center flex flex-col items-center justify-start"
                      >
                        <div class="relative mb-3 flex flex-col items-center">
                          <div
                            class="absolute -top-1.5 left-1/2 -translate-x-1/2 size-3 rotate-45 bg-[#d99b38] border border-[#5c3d12] z-10"
                          ></div>
                          <div class="relative">
                            <div
                              class="size-24 sm:size-36 rounded-full p-1 bg-gradient-to-b from-[#e4b35a] to-[#a9782a] shadow-md"
                            >
                              <img
                                :src="
                                  side === 'front'
                                    ? frontPicture(detail.candidate)
                                    : backPicture(detail.candidate)
                                "
                                :alt="
                                  side === 'front'
                                    ? detail.candidate?.name_1
                                    : (detail.candidate?.name_2 ?? 'Wakil ketua')
                                "
                                class="w-full h-full rounded-full object-cover bg-[#0c1d44]"
                                @error="onImageError"
                              />
                            </div>
                            <button
                              v-if="hasBack(detail.candidate)"
                              type="button"
                              @click="toggleFlip(detail.id)"
                              :aria-label="side === 'front' ? 'Lihat foto Wakil Ketua' : 'Lihat foto Ketua'"
                              class="absolute -bottom-1 -right-1 size-9 sm:size-11 rounded-full p-0.5 bg-gradient-to-b from-[#f7ca62] to-[#a9782a] shadow ring-2 ring-[#faf4e6] hover:scale-110 transition-transform"
                            >
                              <img
                                :src="
                                  side === 'front'
                                    ? backPicture(detail.candidate)
                                    : frontPicture(detail.candidate)
                                "
                                :alt="
                                  side === 'front'
                                    ? (detail.candidate?.name_2 ?? 'Wakil ketua')
                                    : detail.candidate?.name_1
                                "
                                class="w-full h-full rounded-full object-cover bg-[#0c1d44]"
                                @error="onImageError"
                              />
                            </button>
                          </div>

                          <button
                            v-if="hasBack(detail.candidate)"
                            type="button"
                            @click="toggleFlip(detail.id)"
                            class="mt-2 inline-flex items-center gap-1 rounded-full border border-[#b88933]/70 bg-[#fff8e8] px-2.5 py-0.5 text-[10px] font-bold text-[#6e4b12] hover:bg-[#f7e5bc] transition-colors"
                          >
                            <Repeat2 class="size-3 shrink-0" />
                            <span>{{ side === "front" ? "Lihat Wakil" : "Lihat Ketua" }}</span>
                          </button>
                        </div>

                        <div class="w-full space-y-1">
                          <template v-if="hasBack(detail.candidate)">
                            <span
                              class="inline-block rounded-full bg-[#0c1d44]/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-[#0c1d44]"
                            >
                              {{ side === "front" ? "Ketua" : "Wakil Ketua" }}
                            </span>
                            <p
                              class="font-cinzel min-w-0 [overflow-wrap:anywhere] text-xs sm:text-sm font-extrabold text-[#0c1d44] leading-snug uppercase"
                            >
                              {{
                                side === "front"
                                  ? detail.candidate?.name_1
                                  : (detail.candidate?.name_2 ?? detail.candidate?.name_1)
                              }}
                            </p>
                            <p
                              v-if="detail.candidate?.name_2"
                              class="text-[11px] text-[#5c472d] leading-snug"
                            >
                              {{ side === "front" ? "Wakil:" : "Ketua:" }}
                              <span class="font-semibold text-[#2d2111]">
                                {{
                                  side === "front"
                                    ? detail.candidate?.name_2
                                    : detail.candidate?.name_1
                                }}
                              </span>
                            </p>
                          </template>
                          <p
                            v-else
                            class="font-cinzel min-w-0 [overflow-wrap:anywhere] text-xs sm:text-sm font-bold text-[#0c1d44] leading-snug uppercase"
                          >
                            {{ detail.candidate?.name_1 }}
                          </p>
                        </div>
                      </div>
                    </div>
                  </template>
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>

<style scoped>
/* Background gradasi + gambar kastil */
.vote-bg {
  position: relative; isolation: isolate;
  min-height: 100vh; min-height: 100dvh;
  background: linear-gradient(180deg, #0f1a52 0%, #1a2a6b 25%, #4b5694 49%, #e8d3a4 79%, #8f8fb8 100%);
}
.vote-bg__img {
  position: fixed; inset: 0; z-index: -1;
  width: 100%; height: 100%; object-fit: cover; opacity: .45; pointer-events: none;
}

.card-flip {
  perspective: 1200px;
  -webkit-perspective: 1200px;
}
.card-flip-inner {
  display: grid;
  transform-style: preserve-3d;
  -webkit-transform-style: preserve-3d;
  transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
}
.card-flip-inner.is-flipped {
  transform: rotateY(180deg);
}
/* Kedua sisi menumpuk di sel grid yang sama */
.card-face {
  grid-area: 1 / 1;
  backface-visibility: hidden;
  -webkit-backface-visibility: hidden;
}
/* Rotasi ada di pembungkus, bukan di .vote-candidate-arch, jadi tidak tertimpa efek lain */
.card-face-back {
  transform: rotateY(180deg);
}
.blank-box-card {
  border-style: dashed;
}
/* Ukuran kartu disamakan dengan halaman voting: 280px x 400px (di layar >= sm) */
.vote-candidate-arch {
  min-height: 16.5rem;
}
@media (min-width: 640px) {
  .vote-candidate-arch {
    min-height: 22rem;
  }
}
@media (prefers-reduced-motion: reduce) {
  .card-flip-inner {
    transition: none;
  }
}
</style>