<script lang="ts" setup>
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { useEnterMotion } from "@/composables/useMotion";
import { Link, router, useForm } from "@inertiajs/vue3";
import { Box, Check, Repeat2, X } from "lucide-vue-next";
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
  <div class="vote-bg flex items-center justify-center p-3 sm:p-6 lg:p-8">
    <img src="/assets/images/landing/bg-candidates.webp" alt="" class="vote-bg__img" />

    <div ref="rootRef" class="max-w-5xl w-full relative z-10">
      <Card data-enter class="vote-parchment-card border-0">
        <CardHeader class="text-center pt-7 sm:pt-8 pb-4 sm:pb-5 px-4 sm:px-6">
          <CardTitle
            class="font-cinzel text-xl sm:text-4xl font-extrabold text-[#0c1d44] uppercase tracking-wider"
          >
            {{ group.name }}
          </CardTitle>
          <CardDescription
            class="font-cinzel text-[#1e2f54] text-xs sm:text-base font-bold mt-1.5 tracking-wide uppercase"
          >
            <template v-if="group.min_candidates === 1">
              Pilih Satu Pilihan di Bawah Ini
            </template>
            <template v-else>
              Pilihlah {{ group.min_candidates }} Kandidat di Bawah Ini
            </template>
          </CardDescription>

          <div class="flex items-center justify-center gap-2.5 sm:gap-3.5 mt-4 sm:mt-5">
            <Link
              :href="
                route('vote.group.previous', {
                  organization: organization.id,
                  group: group.id,
                })
              "
              class="flex-1 sm:flex-initial"
            >
              <Button
                class="w-full sm:w-auto vote-btn-navy rounded-lg px-4 sm:px-8 py-2.5 min-h-[42px] text-xs sm:text-sm uppercase"
              >
                Kembali
              </Button>
            </Link>

            <Button
              :disabled="isSubmitting || !selected || selected.length === 0"
              @click="submit"
              class="flex-1 sm:flex-initial vote-btn-outline rounded-lg px-4 sm:px-8 py-2.5 min-h-[42px] text-xs sm:text-sm uppercase disabled:opacity-45 disabled:cursor-not-allowed"
            >
              <span v-if="isSubmitting">Menyimpan...</span>
              <span v-else>Selanjutnya</span>
            </Button>
          </div>

          <div
            v-if="form.errors.candidate_ids"
            class="text-red-700 bg-red-100/80 border border-red-300 rounded-lg px-4 py-2 text-xs sm:text-sm font-bold mt-4 max-w-md mx-auto"
          >
            {{ form.errors.candidate_ids }}
          </div>
        </CardHeader>

        <CardContent class="pt-3 pb-8 sm:pb-10 px-4 sm:px-10">
          <div class="flex flex-wrap justify-center items-stretch gap-5 sm:gap-9">
            <div
              v-for="candidate in orderedCandidates"
              :key="candidate.id"
              class="card-flip flex w-full max-w-[280px] cursor-pointer"
              @click="select(candidate.id)"
            >
              <!-- ==================== KARTU KOTAK KOSONG (GOLPUT) ==================== -->
              <div
                v-if="isBlankBox(candidate)"
                :class="[
                  'vote-candidate-arch blank-box-card flex-1 px-5 pt-7 pb-6 text-center relative flex flex-col items-center justify-between',
                  selected.includes(candidate.id) ? 'is-selected' : '',
                ]"
              >
                <div
                  v-if="selected.includes(candidate.id)"
                  class="absolute top-3 right-3 size-7 rounded-full bg-[#d98218] text-white flex items-center justify-center shadow-md z-20"
                  title="Terpilih"
                >
                  <Check class="size-4 stroke-[3]" />
                </div>

                <!-- Emblem Kotak Kosong -->
                <div class="relative mb-4 flex flex-col items-center">
                  <div
                    class="size-32 sm:size-36 rounded-full border-2 border-dashed border-[#a9782a] bg-[#f4e5c3]/75 flex flex-col items-center justify-center gap-1.5 shadow-inner"
                  >
                    <Box class="size-12 text-[#8c6424]/80 stroke-[1.6]" />
                    <span class="font-cinzel text-[10px] font-bold tracking-widest text-[#7a5518] uppercase">
                      Kosong
                    </span>
                  </div>
                </div>

                <div class="space-y-1.5 mb-5">
                  <p
                    class="font-cinzel text-base sm:text-lg font-extrabold text-[#5c1624] tracking-wide uppercase"
                  >
                    {{ candidate.name_1 || "Kotak Kosong" }}
                  </p>
                  <p class="text-xs font-medium text-[#4d3d26] leading-relaxed">
                    Pilih opsi ini jika tidak memilih pasangan calon
                  </p>
                </div>

                <span
                  class="inline-flex items-center justify-center rounded-md border border-[#bfa06a]/70 bg-[#efe0bc]/70 px-4 py-1.5 text-[10px] font-cinzel font-bold uppercase tracking-wider text-[#6e5225]"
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
                <!-- Dua sisi kartu: depan = ketua, belakang = wakil -->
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
                      <!-- Selected Checkmark Badge -->
                      <div
                        v-if="selected.includes(candidate.id)"
                        class="absolute top-3 right-3 size-7 rounded-full bg-[#d98218] text-white flex items-center justify-center shadow-md z-20"
                        title="Terpilih"
                      >
                        <Check class="size-4 stroke-[3]" />
                      </div>

                      <!-- Circular Portrait + Partner Mini-Badge (Klik foto/kartu = PILIH, tombol khusus = FLIP) -->
                      <div class="relative mb-3 flex flex-col items-center">
                        <div
                          class="absolute -top-1.5 left-1/2 -translate-x-1/2 size-3 rotate-45 bg-[#d99b38] border border-[#5c3d12] z-10"
                        ></div>

                        <div class="relative">
                          <div
                            class="size-32 sm:size-36 rounded-full p-1 bg-gradient-to-b from-[#e4b35a] to-[#a9782a] shadow-md"
                          >
                            <img
                              :src="
                                side === 'front'
                                  ? frontPicture(candidate)
                                  : backPicture(candidate)
                              "
                              :alt="
                                side === 'front'
                                  ? candidate.name_1
                                  : (candidate.name_2 ?? 'Wakil ketua')
                              "
                              class="w-full h-full rounded-full object-cover bg-[#0c1d44]"
                              @error="onImageError"
                            />
                          </div>

                          <!-- Mini avatar pasangan di pojok kanan bawah: sinyal visual jelas bahwa kartu ini 1 pasangan & bisa dibalik -->
                          <button
                            v-if="hasBack(candidate)"
                            type="button"
                            @click.stop="togglePhoto(candidate.id)"
                            :title="side === 'front' ? 'Lihat foto Wakil Ketua' : 'Lihat foto Ketua'"
                            :aria-label="side === 'front' ? 'Lihat foto Wakil Ketua' : 'Lihat foto Ketua'"
                            class="group/mini absolute -bottom-1 -right-1 size-11 rounded-full p-0.5 bg-gradient-to-b from-[#f7ca62] to-[#a9782a] shadow-lg ring-2 ring-[#faf4e6] hover:scale-110 transition-transform focus:outline-none focus:ring-2 focus:ring-[#0c1d44]"
                          >
                            <img
                              :src="
                                side === 'front'
                                  ? backPicture(candidate)
                                  : frontPicture(candidate)
                              "
                              :alt="
                                side === 'front'
                                  ? (candidate.name_2 ?? 'Wakil ketua')
                                  : candidate.name_1
                              "
                              class="w-full h-full rounded-full object-cover bg-[#0c1d44]"
                              @error="onImageError"
                            />
                            <span
                              class="absolute -bottom-0.5 -right-0.5 size-4 rounded-full bg-[#0c1d44] text-[#f7ca62] flex items-center justify-center shadow"
                            >
                              <Repeat2 class="size-2.5" />
                            </span>
                          </button>
                        </div>

                        <!-- Tombol Flip Eksplisit & Jelas untuk Orang Awam -->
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

                      <!-- Candidate Label & Both Names ALWAYS Visible -->
                      <div class="space-y-1.5 mb-4 w-full">
                        <p
                          class="font-cinzel text-base sm:text-lg font-extrabold text-[#5c1624] tracking-wide uppercase"
                        >
                          {{ hasBack(candidate) ? "Paslon" : "Calon" }} {{ candidateOrder(candidate.id) }}
                        </p>

                        <template v-if="hasBack(candidate)">
                          <span
                            class="inline-block rounded-full bg-[#0c1d44]/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#0c1d44]"
                          >
                            {{ side === "front" ? "Ketua" : "Wakil Ketua" }}
                          </span>
                          <h3
                            class="font-cinzel text-xs sm:text-sm font-extrabold text-[#0c1d44] leading-snug uppercase"
                          >
                            {{
                              side === "front"
                                ? candidate.name_1
                                : (candidate.name_2 ?? candidate.name_1)
                            }}
                          </h3>
                          <p
                            v-if="candidate.name_2"
                            class="text-[11px] font-medium text-[#5c472d] leading-snug"
                          >
                            {{ side === "front" ? "Wakil:" : "Ketua:" }}
                            <span class="font-semibold text-[#2d2111]">
                              {{ side === "front" ? candidate.name_2 : candidate.name_1 }}
                            </span>
                          </p>
                        </template>

                        <h3
                          v-else
                          class="font-cinzel text-xs sm:text-sm font-bold text-[#0c1d44] leading-snug uppercase"
                        >
                          {{ candidate.name_1 }}
                        </h3>
                      </div>

                      <!-- Visi & Misi Modal Button -->
                      <button
                        type="button"
                        @click.stop="openVisionModal(candidate)"
                        class="vote-btn-maroon rounded-md px-6 py-2 text-[11px] uppercase tracking-wider"
                      >
                        Visi &amp; Misi
                      </button>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>

    <!-- Visi & Misi Royal Modal -->
    <div
      v-if="activeCandidate"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#050c1a]/80 backdrop-blur-sm"
      @click.self="closeVisionModal"
    >
      <div
        class="relative w-full max-w-xl max-h-[85vh] flex flex-col overflow-hidden rounded-2xl bg-[#fbf5e8] border-2 border-[#bba070] shadow-2xl"
      >
        <div class="flex justify-end px-4 pt-3 pb-1 shrink-0">
          <button
            type="button"
            @click="closeVisionModal"
            class="size-9 rounded-full bg-[#6e1324] text-[#faebd7] border border-[#d4a446] shadow-md flex items-center justify-center hover:bg-[#8a1a2f] transition"
            aria-label="Tutup modal"
          >
            <X class="size-4" />
          </button>
        </div>

        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-5 pb-6 pt-1 sm:px-8 sm:pb-8">
          <div class="text-center mb-5">
            <!-- Jika pasangan, tampilkan kedua foto (Ketua & Wakil) berdampingan -->
            <div v-if="hasBack(activeCandidate)" class="flex items-start justify-center gap-6 mb-3">
              <div class="flex flex-col items-center">
                <img
                  :src="frontPicture(activeCandidate)"
                  :alt="activeCandidate.name_1"
                  class="size-20 sm:size-24 rounded-full object-cover border-2 border-[#ab8240] shadow-md bg-[#0c1d44]"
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
                  class="size-20 sm:size-24 rounded-full object-cover border-2 border-[#ab8240] shadow-md bg-[#0c1d44]"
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
              class="size-24 rounded-full object-cover mx-auto mb-3 border-2 border-[#ab8240] shadow-md bg-[#0c1d44]"
              @error="onImageError"
            />
            <span
              class="inline-block px-3.5 py-1 rounded-full text-xs font-cinzel font-bold bg-[#6e1324] text-[#fce7ba] mb-1.5"
            >
              {{ hasBack(activeCandidate) ? "PASLON" : "CALON" }} {{ activeCandidate.orderNumber }}
            </span>
            <h3
              class="font-cinzel text-lg sm:text-xl font-extrabold text-[#0c1d44] uppercase"
            >
              {{ activeCandidate.name_1 }}
              <template v-if="activeCandidate.name_2">
                &amp; {{ activeCandidate.name_2 }}
              </template>
            </h3>
          </div>

          <div class="space-y-4 text-left">
            <div class="bg-white/70 border border-[#d4ba8a] rounded-xl p-4">
              <h4
                class="font-cinzel text-xs font-extrabold text-[#6e1324] uppercase tracking-wider mb-1.5"
              >
                Visi
              </h4>
              <pre
                class="font-sans text-xs sm:text-sm text-[#3c2d17] whitespace-pre-wrap leading-relaxed"
                >{{ activeCandidate.vision }}</pre
              >
            </div>

            <div class="bg-white/70 border border-[#d4ba8a] rounded-xl p-4">
              <h4
                class="font-cinzel text-xs font-extrabold text-[#6e1324] uppercase tracking-wider mb-1.5"
              >
                Misi
              </h4>
              <pre
                class="font-sans text-xs sm:text-sm text-[#3c2d17] whitespace-pre-wrap leading-relaxed"
                >{{ activeCandidate.mission }}</pre
              >
            </div>
          </div>

          <div class="mt-6 flex flex-col sm:flex-row justify-center gap-2.5 sm:gap-3">
            <Button
              type="button"
              @click="
                select(activeCandidate.id);
                closeVisionModal();
              "
              class="w-full sm:w-auto vote-btn-navy rounded-lg px-7 py-2.5 min-h-[42px] text-xs uppercase"
            >
              {{
                selected.includes(activeCandidate.id)
                  ? "Batalkan Pilihan"
                  : "Pilih Kandidat Ini"
              }}
            </Button>
            <Button
              type="button"
              @click="closeVisionModal"
              class="w-full sm:w-auto vote-btn-outline rounded-lg px-6 py-2.5 min-h-[42px] text-xs uppercase"
            >
              Tutup
            </Button>
          </div>
        </div>
      </div>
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
/* Rotasi ada di pembungkus, bukan di .vote-candidate-arch, jadi tidak tertimpa efek hover/selected */
.card-face-back {
  transform: rotateY(180deg);
}
.blank-box-card {
  border-style: dashed;
}
/* Tinggi minimal sama untuk semua kartu (Calon, Paslon Ketua & Wakil, Kotak Kosong) */
.card-flip .vote-candidate-arch {
  min-height: 25rem;
}
@media (prefers-reduced-motion: reduce) {
  .card-flip-inner {
    transition: none;
  }
}
</style>