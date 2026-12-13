<script lang="ts" setup>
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
import { Link, router, useForm } from "@inertiajs/vue3";
import { ArrowLeft, ArrowRight, Box, Check, FileText, Repeat2, X } from "lucide-vue-next";
import { computed, ref } from "vue";

const props = defineProps<{
  organization: Organization;
  group: Group;
  candidates: Candidate[];
  ballotDetails: BallotDetail[] | null;
}>();

const form = useForm({
  candidate_ids: null,
});

const isSubmitting = ref(false);
const activeCandidate = ref<(Candidate & { orderNumber: number }) | null>(null);
const rootRef = ref<HTMLElement | null>(null);
useEnterMotion(rootRef, "[data-enter]", { y: 14, duration: 0.48, staggerDelay: 0.06 });

const selected = ref<number[]>(
  props.ballotDetails?.map((detail) => detail.candidate_id) ?? [],
);

const isBlankBox = (c: Candidate) =>
  Boolean(c.is_blank_box) ||
  c.name_1.trim().toLowerCase() === "kotak kosong";

// Kartu paslon (punya wakil), selalu bukan kotak kosong
const hasBack = (c: Candidate) =>
  !isBlankBox(c) && !!(c.name_2 || c.picture_2);

// Urutkan agar kandidat/paslon tampil duluan dan Kotak Kosong selalu di akhir
const orderedCandidates = computed(() =>
  [...props.candidates].sort((a, b) => {
    const aBlank = isBlankBox(a) ? 1 : 0;
    const bBlank = isBlankBox(b) ? 1 : 0;
    if (aBlank !== bBlank) return aBlank - bBlank;
    return a.id - b.id;
  }),
);

// Penomoran hanya menghitung kandidat/paslon asli (melewati Kotak Kosong)
const candidateOrderMap = computed(() => {
  const map = new Map<number, number>();
  let order = 1;
  for (const c of orderedCandidates.value) {
    if (!isBlankBox(c)) {
      map.set(c.id, order++);
    }
  }
  return map;
});

const candidateOrder = (id: number) => candidateOrderMap.value.get(id) ?? 1;

const select = (id: number) => {
  if (selected.value.includes(id)) {
    selected.value = selected.value.filter((value) => value !== id);
  } else if (props.group.min_candidates === 1) {
    selected.value = [id];
  } else if (selected.value.length < props.group.min_candidates) {
    selected.value.push(id);
  }
};

const openVisionModal = (candidate: Candidate) => {
  if (isBlankBox(candidate)) return;
  activeCandidate.value = {
    ...candidate,
    orderNumber: candidateOrder(candidate.id),
  };
};

const closeVisionModal = () => {
  activeCandidate.value = null;
};

// Kartu yang sedang menampilkan sisi wakil
const flippedIds = ref<number[]>([]);
const togglePhoto = (id: number) => {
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

const frontPicture = (c: Candidate) => c.picture || fallbackPicture;
const backPicture = (c: Candidate) => c.picture_2 || c.picture || fallbackPicture;

const sides = ["front", "back"] as const;

const canProceed = computed(() => {
  const required = Math.min(props.group.min_candidates, props.candidates.length);
  return !isSubmitting.value && selected.value.length >= Math.max(1, required);
});

const submit = () => {
  if (isSubmitting.value) {
    return;
  }
  if (!selected.value || selected.value.length === 0) {
    return;
  }
  if (
    selected.value.length < props.group.min_candidates &&
    props.candidates.length >= props.group.min_candidates
  ) {
    form.setError(
      "candidate_ids",
      `Pilihlah minimal ${props.group.min_candidates} kandidat!`,
    );
    return;
  }

  isSubmitting.value = true;
  form.clearErrors();

  router.post(
    route("vote.group.store", {
      organization: props.organization.id,
      group: props.group.id,
    }),
    {
      candidate_ids: selected.value,
    },
    {
      preserveState: false,
      onFinish: () => {
        isSubmitting.value = false;
      },
    },
  );
};
</script>

<template>
  <div class="vote-bg flex items-center justify-center p-3.5 sm:p-6 lg:p-8">
    <img src="/assets/images/landing/bg-candidates.webp" alt="" class="vote-bg__img" />
    <div ref="rootRef" class="max-w-5xl w-full relative z-10">
      <Card data-enter class="vote-parchment-card border-0 overflow-hidden">
        <!-- Header dengan status pilihan & tombol kembali konsisten -->
        <CardHeader class="pt-5 sm:pt-7 pb-5 px-5 sm:px-8 border-b border-[#A87E3E]/30">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <Link
              :href="
                route('vote.group.previous', {
                  organization: organization.id,
                  group: group.id,
                })
              "
              class="vote-back-link"
            >
              <ArrowLeft class="size-3.5" />
              <span>Kembali</span>
            </Link>

            <span
              class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold border tabular-nums"
              :class="
                canProceed
                  ? 'bg-emerald-100/90 text-emerald-950 border-emerald-300'
                  : 'bg-white/75 text-[#0D1D3E] border-[#A87E3E]/40'
              "
            >
              <span>{{ organization.name }}</span>
              <span>·</span>
              <span>Terpilih {{ selected.length }}/{{ group.min_candidates }}</span>
            </span>
          </div>

          <div class="text-center space-y-1">
            <CardTitle
              class="font-display text-xl sm:text-3xl font-bold text-[#0D1D3E] tracking-wide"
            >
              {{ group.name }}
            </CardTitle>
            <CardDescription class="text-[#364156] text-xs sm:text-sm font-medium">
              <template v-if="group.min_candidates === 1">
                Klik satu kartu di bawah ini untuk memilih kandidat atau pasangan calon.
              </template>
              <template v-else>
                Klik tepat {{ group.min_candidates }} kartu kandidat di bawah ini.
              </template>
            </CardDescription>
          </div>

          <div
            v-if="form.errors.candidate_ids"
            class="text-red-800 bg-red-100/90 border border-red-300 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-semibold mt-4 max-w-md mx-auto text-center"
          >
            {{ form.errors.candidate_ids }}
          </div>
        </CardHeader>

        <!-- Daftar Kartu Kandidat -->
        <CardContent class="py-7 sm:py-9 px-4 sm:px-10">
          <div class="flex flex-wrap justify-center items-stretch gap-6 sm:gap-8">
            <div
              v-for="candidate in orderedCandidates"
              :key="candidate.id"
              class="card-flip flex w-full max-w-[280px] cursor-pointer"
              @click="select(candidate.id)"
            >
              <!-- ==================== KARTU KOTAK KOSONG ==================== -->
              <div
                v-if="isBlankBox(candidate)"
                :class="[
                  'vote-candidate-arch blank-box-card flex-1 px-5 pt-7 pb-6 text-center relative flex flex-col items-center justify-between',
                  selected.includes(candidate.id) ? 'is-selected' : '',
                ]"
              >
                <div
                  v-if="selected.includes(candidate.id)"
                  class="absolute top-3.5 right-3.5 size-7 rounded-full bg-[#d98218] text-white flex items-center justify-center shadow-md z-20"
                  title="Terpilih"
                >
                  <Check class="size-4 stroke-[3]" />
                </div>

                <div class="relative mb-4 flex flex-col items-center">
                  <div
                    class="size-32 sm:size-36 rounded-full border-2 border-dashed border-[#a9782a] bg-[#f4e5c3]/75 flex flex-col items-center justify-center gap-1.5 shadow-inner"
                  >
                    <Box class="size-11 text-[#8c6424]/85 stroke-[1.6]" />
                    <span class="text-[10px] font-bold tracking-widest text-[#7a5518] uppercase">
                      Kosong
                    </span>
                  </div>
                </div>

                <div class="space-y-1.5 mb-5">
                  <p class="text-base sm:text-lg font-extrabold text-[#5c1624] tracking-wide uppercase">
                    {{ candidate.name_1 || "Kotak Kosong" }}
                  </p>
                  <p class="text-xs font-medium text-[#4d3d26] leading-relaxed">
                    Pilih opsi ini jika tidak memilih pasangan calon
                  </p>
                </div>

                <span
                  class="inline-flex items-center justify-center rounded-md border border-[#bfa06a]/70 bg-[#efe0bc]/75 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#6e5225]"
                >
                  Suara Sah · Kotak Kosong
                </span>
              </div>

              <!-- ==================== KARTU PASLON / CALON ==================== -->
              <div
                v-else
                class="card-flip-inner w-full"
                :class="{ 'is-flipped': flippedIds.includes(candidate.id) }"
              >
                <template v-for="side in sides" :key="side">
                  <div
                    v-if="side === 'front' || hasBack(candidate)"
                    :class="['card-face flex', side === 'back' ? 'card-face-back' : '']"
                  >
                    <div
                      :class="[
                        'vote-candidate-arch flex-1 px-5 pt-7 pb-6 text-center relative flex flex-col items-center justify-between',
                        selected.includes(candidate.id) ? 'is-selected' : '',
                      ]"
                    >
                      <div
                        v-if="selected.includes(candidate.id)"
                        class="absolute top-3.5 right-3.5 size-7 rounded-full bg-[#d98218] text-white flex items-center justify-center shadow-md z-20"
                        title="Terpilih"
                      >
                        <Check class="size-4 stroke-[3]" />
                      </div>

                      <!-- Foto Utama + Mini-Avatar Pasangan + Tombol Flip -->
                      <div class="relative mb-3 flex flex-col items-center">
                        <div
                          class="absolute -top-1.5 left-1/2 -translate-x-1/2 size-3 rotate-45 bg-[#d99b38] border border-[#5c3d12] z-10"
                        ></div>

                        <div class="relative">
                          <div
                            class="size-32 sm:size-36 rounded-full p-1 bg-gradient-to-b from-[#e4b35a] to-[#a9782a] shadow-md"
                          >
                            <img
                              :src="side === 'front' ? frontPicture(candidate) : backPicture(candidate)"
                              :alt="side === 'front' ? candidate.name_1 : (candidate.name_2 ?? 'Wakil ketua')"
                              class="w-full h-full rounded-full object-cover bg-[#0D1D3E]"
                              @error="onImageError"
                            />
                          </div>

                          <button
                            v-if="hasBack(candidate)"
                            type="button"
                            @click.stop="togglePhoto(candidate.id)"
                            :title="side === 'front' ? 'Lihat foto Wakil Ketua' : 'Lihat foto Ketua'"
                            :aria-label="side === 'front' ? 'Lihat foto Wakil Ketua' : 'Lihat foto Ketua'"
                            class="group/mini absolute -bottom-1 -right-1 size-11 rounded-full p-0.5 bg-gradient-to-b from-[#f7ca62] to-[#a9782a] shadow-lg ring-2 ring-[#faf4e6] hover:scale-110 transition-transform focus:outline-none focus:ring-2 focus:ring-[#0D1D3E]"
                          >
                            <img
                              :src="side === 'front' ? backPicture(candidate) : frontPicture(candidate)"
                              :alt="side === 'front' ? (candidate.name_2 ?? 'Wakil ketua') : candidate.name_1"
                              class="w-full h-full rounded-full object-cover bg-[#0D1D3E]"
                              @error="onImageError"
                            />
                            <span
                              class="absolute -bottom-0.5 -right-0.5 size-4 rounded-full bg-[#0D1D3E] text-[#f7ca62] flex items-center justify-center shadow"
                            >
                              <Repeat2 class="size-2.5" />
                            </span>
                          </button>
                        </div>

                        <button
                          v-if="hasBack(candidate)"
                          type="button"
                          @click.stop="togglePhoto(candidate.id)"
                          class="mt-2.5 inline-flex items-center gap-1.5 rounded-full border border-[#b88933]/70 bg-[#fff8e8] px-3 py-1 text-[11px] font-bold text-[#6e4b12] shadow-sm hover:bg-[#f7e5bc] hover:border-[#9e6e1d] transition-colors"
                        >
                          <Repeat2 class="size-3.5 shrink-0" />
                          <span>{{ side === "front" ? "Lihat Foto Wakil" : "Lihat Foto Ketua" }}</span>
                        </button>
                      </div>

                      <!-- Label Paslon & Nama -->
                      <div class="space-y-1.5 mb-4 w-full">
                        <p class="text-sm font-extrabold text-[#5c1624] tracking-wider uppercase">
                          {{ hasBack(candidate) ? "Paslon" : "Calon" }} {{ candidateOrder(candidate.id) }}
                        </p>

                        <template v-if="hasBack(candidate)">
                          <span
                            class="inline-block rounded-full bg-[#0D1D3E]/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#0D1D3E]"
                          >
                            {{ side === "front" ? "Ketua" : "Wakil Ketua" }}
                          </span>
                          <h3 class="text-sm font-bold text-[#0D1D3E] leading-snug">
                            {{ side === "front" ? candidate.name_1 : (candidate.name_2 ?? candidate.name_1) }}
                          </h3>
                          <p
                            v-if="candidate.name_2"
                            class="text-xs font-medium text-[#5c472d] leading-snug"
                          >
                            {{ side === "front" ? "Wakil:" : "Ketua:" }}
                            <span class="font-semibold text-[#2d2111]">
                              {{ side === "front" ? candidate.name_2 : candidate.name_1 }}
                            </span>
                          </p>
                        </template>

                        <h3 v-else class="text-sm font-bold text-[#0D1D3E] leading-snug">
                          {{ candidate.name_1 }}
                        </h3>
                      </div>

                      <button
                        type="button"
                        @click.stop="openVisionModal(candidate)"
                        class="vote-btn-maroon rounded-lg px-5 py-2 text-xs uppercase inline-flex items-center gap-1.5"
                      >
                        <FileText class="size-3.5" />
                        <span>Visi &amp; Misi</span>
                      </button>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </CardContent>

        <!-- Footer Aksi Konsisten: Sekunder di Kiri, Primer di Kanan -->
        <CardFooter class="px-5 sm:px-8 py-4 sm:py-5 border-t border-[#A87E3E]/30 bg-white/35 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
          <Link
            :href="
              route('vote.group.previous', {
                organization: organization.id,
                group: group.id,
              })
            "
            class="w-full sm:w-auto"
          >
            <Button
              variant="outline"
              class="w-full sm:w-auto vote-btn-outline rounded-xl px-6 py-4 text-xs sm:text-sm uppercase gap-2"
            >
              <ArrowLeft class="size-4" />
              <span>Kembali</span>
            </Button>
          </Link>

          <Button
            :disabled="!canProceed"
            @click="submit"
            class="w-full sm:w-auto vote-btn-navy rounded-xl px-7 py-4 text-xs sm:text-sm uppercase gap-2 disabled:opacity-45 disabled:cursor-not-allowed"
          >
            <span v-if="isSubmitting">Menyimpan...</span>
            <template v-else>
              <span>Selanjutnya</span>
              <ArrowRight class="size-4" />
            </template>
          </Button>
        </CardFooter>
      </Card>
    </div>

    <!-- Visi & Misi Modal (Symmetric Padding) -->
    <div
      v-if="activeCandidate"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#050c1a]/80 backdrop-blur-sm"
      @click.self="closeVisionModal"
    >
      <div
        class="relative w-full max-w-xl max-h-[86vh] flex flex-col overflow-hidden rounded-2xl bg-[#fbf5e8] border-2 border-[#bba070] shadow-2xl"
      >
        <div class="flex justify-end px-5 pt-4 pb-1 shrink-0">
          <button
            type="button"
            @click="closeVisionModal"
            class="size-9 rounded-full bg-[#6e1324] text-[#faebd7] border border-[#d4a446] shadow-md flex items-center justify-center hover:bg-[#8a1a2f] transition"
            aria-label="Tutup modal"
          >
            <X class="size-4" />
          </button>
        </div>

        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-6 pb-6 pt-1 sm:px-8 sm:pb-8">
          <div class="text-center mb-5">
            <div v-if="hasBack(activeCandidate)" class="flex items-start justify-center gap-6 mb-3">
              <div class="flex flex-col items-center">
                <img
                  :src="frontPicture(activeCandidate)"
                  :alt="activeCandidate.name_1"
                  class="size-20 sm:size-24 rounded-full object-cover border-2 border-[#ab8240] shadow-md bg-[#0D1D3E]"
                  @error="onImageError"
                />
                <span class="mt-1.5 text-[10px] font-bold uppercase tracking-wider text-[#6e1324]">
                  Ketua
                </span>
              </div>
              <div class="flex flex-col items-center">
                <img
                  :src="backPicture(activeCandidate)"
                  :alt="activeCandidate.name_2 ?? 'Wakil Ketua'"
                  class="size-20 sm:size-24 rounded-full object-cover border-2 border-[#ab8240] shadow-md bg-[#0D1D3E]"
                  @error="onImageError"
                />
                <span class="mt-1.5 text-[10px] font-bold uppercase tracking-wider text-[#6e1324]">
                  Wakil Ketua
                </span>
              </div>
            </div>
            <img
              v-else
              :src="frontPicture(activeCandidate)"
              :alt="activeCandidate.name_1"
              class="size-24 rounded-full object-cover mx-auto mb-3 border-2 border-[#ab8240] shadow-md bg-[#0D1D3E]"
              @error="onImageError"
            />
            <span
              class="inline-block px-3.5 py-1 rounded-full text-xs font-bold bg-[#6e1324] text-[#fce7ba] mb-1.5 uppercase tracking-wider"
            >
              {{ hasBack(activeCandidate) ? "Paslon" : "Calon" }} {{ activeCandidate.orderNumber }}
            </span>
            <h3 class="font-display text-lg sm:text-xl font-bold text-[#0D1D3E]">
              {{ activeCandidate.name_1 }}
              <template v-if="activeCandidate.name_2">
                &amp; {{ activeCandidate.name_2 }}
              </template>
            </h3>
          </div>

          <div class="space-y-4 text-left">
            <div class="bg-white/80 border border-[#d4ba8a] rounded-xl p-4">
              <h4 class="text-xs font-bold text-[#6e1324] uppercase tracking-wider mb-1.5">
                Visi
              </h4>
              <pre class="font-sans text-xs sm:text-sm text-[#3c2d17] whitespace-pre-wrap leading-relaxed">{{ activeCandidate.vision }}</pre>
            </div>

            <div class="bg-white/80 border border-[#d4ba8a] rounded-xl p-4">
              <h4 class="text-xs font-bold text-[#6e1324] uppercase tracking-wider mb-1.5">
                Misi
              </h4>
              <pre class="font-sans text-xs sm:text-sm text-[#3c2d17] whitespace-pre-wrap leading-relaxed">{{ activeCandidate.mission }}</pre>
            </div>
          </div>

          <div class="mt-6 flex flex-col-reverse sm:flex-row justify-center gap-2.5 sm:gap-3">
            <Button
              type="button"
              @click="closeVisionModal"
              class="w-full sm:w-auto vote-btn-outline rounded-xl px-6 py-2.5 min-h-[42px] text-xs uppercase"
            >
              Tutup
            </Button>
            <Button
              type="button"
              @click="
                select(activeCandidate.id);
                closeVisionModal();
              "
              class="w-full sm:w-auto vote-btn-navy rounded-xl px-7 py-2.5 min-h-[42px] text-xs uppercase"
            >
              {{
                selected.includes(activeCandidate.id)
                  ? "Batalkan Pilihan"
                  : "Pilih Kandidat Ini"
              }}
            </Button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.vote-bg {
  position: relative;
  isolation: isolate;
  min-height: 100vh;
  min-height: 100dvh;
  background: linear-gradient(180deg, #0f1a52 0%, #1a2a6b 25%, #4b5694 49%, #e8d3a4 79%, #8f8fb8 100%);
}
.vote-bg__img {
  position: fixed;
  inset: 0;
  z-index: -1;
  width: 100%;
  height: 100%;
  object-fit: cover;
  opacity: 0.45;
  pointer-events: none;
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
.card-face {
  grid-area: 1 / 1;
  backface-visibility: hidden;
  -webkit-backface-visibility: hidden;
}
.card-face-back {
  transform: rotateY(180deg);
}
.blank-box-card {
  border-style: dashed;
}
@media (prefers-reduced-motion: reduce) {
  .card-flip-inner {
    transition: none;
  }
}
</style>
