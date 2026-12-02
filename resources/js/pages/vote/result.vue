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

// Kartu bisa di-flip jika ada data wakil
const hasBack = (c?: Candidate) => !!(c?.name_2 || c?.picture_2);
// Foto sisi belakang: foto wakil, atau foto ketua jika foto wakil belum ada
const backPicture = (c?: Candidate) => c?.picture_2 || c?.picture;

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
  <div class="vote-royal-bg flex items-center justify-center p-3 sm:p-6 lg:p-8">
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
          <!-- HP: kartu vertikal, ukurannya mengikuti tinggi layar. Layar lebar: berjajar -->
          <div class="flex flex-col items-center gap-2 sm:flex-row sm:flex-wrap sm:justify-center sm:items-stretch sm:gap-7">
            <div
              v-for="detail in details"
              :key="detail.id"
              class="flex flex-col items-center gap-1.5 sm:gap-2 w-full max-w-[200px] sm:max-w-[240px]"
            >
              <!-- Tinggi judul disamakan, teks menempel ke bawah agar dekat dengan kartu -->
              <h3
                class="font-cinzel text-center text-[#0c1d44] text-[11px] sm:text-base font-extrabold uppercase sm:tracking-wide leading-tight flex items-end justify-center sm:min-h-[3.75rem]"
              >
                {{ detail.group?.name }}
              </h3>

              <!-- Kartu flip: depan = ketua, belakang = wakil. Ketuk kartu untuk memutar -->
              <div
                class="card-flip flex flex-1 w-full"
                :class="{ 'cursor-pointer': hasBack(detail.candidate) }"
                @click="hasBack(detail.candidate) && toggleFlip(detail.id)"
              >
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
                        class="vote-candidate-arch flex-1 min-h-[clamp(11rem,26dvh,14rem)] sm:min-h-0 px-3 sm:px-4 pt-6 pb-4 sm:pb-6 text-center flex flex-col items-center justify-start"
                      >
                        <div class="relative mb-3 sm:mb-4">
                          <div
                            class="absolute -top-1.5 left-1/2 -translate-x-1/2 size-3 rotate-45 bg-[#d99b38] border border-[#5c3d12] z-10"
                          ></div>
                          <div
                            class="size-[clamp(5rem,13dvh,7rem)] sm:size-32 rounded-full p-1 bg-gradient-to-b from-[#e4b35a] to-[#a9782a] shadow-md"
                          >
                            <img
                              :src="
                                (side === 'front'
                                  ? detail.candidate?.picture
                                  : backPicture(detail.candidate)) || fallbackPicture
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
                          <!-- Tetap memakan ruang walau kartu tidak bisa di-flip, agar semua kartu sejajar -->
                          <p
                            class="mt-1 text-[9px] sm:text-[10px] font-semibold text-[#7a5518]"
                            :class="{ invisible: !hasBack(detail.candidate) }"
                          >
                            {{ side === "front" ? "Ketua" : "Wakil Ketua" }} · ketuk kartu
                          </p>
                        </div>

                        <!-- Nama langsung di bawah foto -->
                        <div class="w-full sm:min-h-[3.5rem] flex items-start justify-center">
                          <p
                            class="font-cinzel min-w-0 [overflow-wrap:anywhere] text-[11px] sm:text-sm font-bold text-[#0c1d44] leading-snug uppercase"
                          >
                            {{
                              side === "front"
                                ? detail.candidate?.name_1
                                : (detail.candidate?.name_2 ?? detail.candidate?.name_1)
                            }}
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
.card-flip {
  perspective: 1200px;
  -webkit-perspective: 1200px;
}
.card-flip-inner {
  display: grid;
  transform-style: preserve-3d;
  -webkit-transform-style: preserve-3d;
  transition: transform 0.7s ease;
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
@media (prefers-reduced-motion: reduce) {
  .card-flip-inner {
    transition: none;
  }
}
</style>