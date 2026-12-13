<script setup lang="ts">
import ConfirmationDialog from "@/components/ConfirmationDialog.vue";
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
import { Link, useForm } from "@inertiajs/vue3";
import {
  AlertTriangle,
  ArrowLeft,
  ArrowRight,
  BookImage,
  Camera,
  Check,
  CheckCircle2,
  Eye,
  FileImage,
  Grid3x3,
  HelpCircle,
  RefreshCw,
  X,
} from "lucide-vue-next";
import { nextTick, onUnmounted, reactive, ref } from "vue";
import imageCompression from "browser-image-compression";

const rootRef = ref<HTMLElement | null>(null);
useEnterMotion(rootRef, "[data-enter]", { y: 12, duration: 0.45, staggerDelay: 0.05 });

const props = defineProps<{
  verification?: UserVerification | null;
  exampleImages?: {
    ktm: string | null;
    selfie: string | null;
  };
}>();

const form = useForm<{
  ktm: File | undefined;
  verification: File | undefined;
}>({
  ktm: undefined,
  verification: undefined,
});

const urls = reactive<{
  ktm: string | undefined;
  verification: string | undefined;
}>({
  ktm: "",
  verification: "",
});
const errorMessage = ref<string | null>(null);
const isCompressing = ref<boolean>(false);

const ktmInput = ref<HTMLInputElement | null>(null);
const verificationInput = ref<HTMLInputElement | null>(null);

const showExampleModal = ref(true);
const previewImage = ref<{ title: string; url: string } | null>(null);
const cameraTarget = ref<"ktm" | "verification" | null>(null);
const showCameraGuide = ref(true);

const formatFileSize = (bytes?: number) => {
  if (!bytes) return "";
  if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const clearPhoto = (targetField: "ktm" | "verification") => {
  if (targetField === "ktm") {
    if (urls.ktm) URL.revokeObjectURL(urls.ktm);
    form.ktm = undefined;
    urls.ktm = "";
  } else {
    if (urls.verification) URL.revokeObjectURL(urls.verification);
    form.verification = undefined;
    urls.verification = "";
  }
};

const facingMode = ref<"user" | "environment">("user");
const cameraError = ref<string | null>(null);
const videoRef = ref<HTMLVideoElement | null>(null);
let mediaStream: MediaStream | null = null;

const stopCamera = () => {
  if (mediaStream) {
    mediaStream.getTracks().forEach((t) => t.stop());
    mediaStream = null;
  }
  cameraTarget.value = null;
  cameraError.value = null;
};

const startCameraStream = async () => {
  cameraError.value = null;
  if (mediaStream) {
    mediaStream.getTracks().forEach((t) => t.stop());
    mediaStream = null;
  }
  if (!navigator.mediaDevices?.getUserMedia) {
    cameraError.value =
      "Browser tidak mendukung kamera langsung. Silakan gunakan tombol Upload File.";
    return;
  }
  try {
    mediaStream = await navigator.mediaDevices.getUserMedia({
      video: {
        facingMode: facingMode.value,
        width: { ideal: 1280 },
        height: { ideal: 720 },
      },
      audio: false,
    });
    await nextTick();
    if (videoRef.value) {
      videoRef.value.srcObject = mediaStream;
    }
  } catch {
    cameraError.value =
      "Izin kamera ditolak atau kamera tidak ditemukan. Silakan gunakan tombol Upload File.";
  }
};

const openCamera = async (target: "ktm" | "verification") => {
  cameraTarget.value = target;
  facingMode.value = target === "ktm" ? "environment" : "user";
  showCameraGuide.value = true;
  await startCameraStream();
};

const switchCamera = async () => {
  facingMode.value = facingMode.value === "user" ? "environment" : "user";
  await startCameraStream();
};

const processImageFile = async (
  file: File,
  targetField: "ktm" | "verification",
) => {
  errorMessage.value = null;
  const options = {
    maxSizeMB: 1,
    maxWidthOrHeight: 1920,
    useWebWorker: true,
  };
  try {
    isCompressing.value = true;
    const compressedFile = await imageCompression(file, options);
    if (targetField === "ktm") {
      if (urls.ktm) URL.revokeObjectURL(urls.ktm);
      form.ktm = compressedFile;
      urls.ktm = URL.createObjectURL(compressedFile);
    } else {
      if (urls.verification) URL.revokeObjectURL(urls.verification);
      form.verification = compressedFile;
      urls.verification = URL.createObjectURL(compressedFile);
    }
  } catch {
    errorMessage.value =
      "Gagal mengompres gambar. Pastikan format gambar didukung.";
  } finally {
    isCompressing.value = false;
  }
};

const capturePhoto = async () => {
  if (!videoRef.value || !cameraTarget.value) return;
  const video = videoRef.value;
  const canvas = document.createElement("canvas");
  canvas.width = video.videoWidth || 1280;
  canvas.height = video.videoHeight || 720;
  const ctx = canvas.getContext("2d");
  if (!ctx) return;
  // Simpan gambar asli tanpa mirror agar tulisan NPM pada KTM selalu terbaca benar
  ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

  const target = cameraTarget.value;
  stopCamera();

  const blob = await new Promise<Blob | null>((resolve) =>
    canvas.toBlob(resolve, "image/jpeg", 0.9),
  );
  if (!blob) return;
  const file = new File([blob], `${target}-${Date.now()}.jpg`, {
    type: "image/jpeg",
  });
  await processImageFile(file, target);
};

onUnmounted(() => {
  stopCamera();
  if (urls.ktm) URL.revokeObjectURL(urls.ktm);
  if (urls.verification) URL.revokeObjectURL(urls.verification);
});

const handleInput = async (e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file) return;

  const targetField = target === ktmInput.value ? "ktm" : "verification";
  target.value = "";
  await processImageFile(file, targetField);
};

const submit = () => {
  errorMessage.value = null;
  if (form.ktm && form.verification) {
    form.post(route("verification.store"), {
      preserveScroll: true,
      onError: (errors) => {
        if (errors.ktm) {
          errorMessage.value = `KTM: ${errors.ktm}`;
        } else if (errors.verification) {
          errorMessage.value = `Wajah: ${errors.verification}`;
        } else {
          errorMessage.value = "Server gagal memproses gambar";
        }
      },
    });
  }
};
</script>

<template>
  <input
    ref="ktmInput"
    type="file"
    class="hidden"
    accept="image/*"
    @change="handleInput"
  />
  <input
    ref="verificationInput"
    type="file"
    class="hidden"
    accept="image/*"
    @change="handleInput"
  />

  <div class="hall flex flex-col items-center justify-center">
    <img src="/assets/images/landing/bg-candidates.webp" alt="" class="hall__bg" />

    <div ref="rootRef" class="max-w-lg w-full space-y-4 relative z-10">
      <div
        v-if="props.verification?.status === 'retake'"
        class="bg-amber-100/95 border border-amber-400 rounded-xl p-4 shadow-md text-amber-950 text-sm space-y-1"
      >
        <p class="font-bold">Diminta Upload Ulang (Re-take)</p>
        <p v-if="props.verification.admin_note" class="text-xs">
          Catatan Panitia: {{ props.verification.admin_note }}
        </p>
      </div>

      <div
        v-if="isCompressing"
        class="text-center text-[#0D1D3E] bg-[#fcf6e8]/95 border border-[#ab8240] rounded-xl py-2.5 px-4 text-sm font-semibold animate-pulse shadow-md"
      >
        Sedang mengoptimasi ukuran gambar... Mohon tunggu.
      </div>

      <div
        v-if="errorMessage"
        class="bg-red-50/95 border border-red-300 rounded-xl p-4 flex items-center gap-3 shadow-md"
      >
        <AlertTriangle class="size-5 text-red-700 shrink-0" />
        <p class="text-red-900 text-sm font-medium">{{ errorMessage }}</p>
      </div>

      <!-- Header Card -->
      <Card data-enter class="vote-parchment-card border-0">
        <CardHeader class="text-center pt-5 pb-5 px-5 sm:px-7">
          <div class="flex justify-start mb-2">
            <a :href="route('landing')" class="vote-back-link">
              <ArrowLeft class="size-3.5" />
              <span>Kembali ke Beranda</span>
            </a>
          </div>
          <CardTitle
            class="font-display text-[#0D1D3E] text-2xl sm:text-3xl font-bold tracking-wide"
          >
            Verifikasi Identitas
          </CardTitle>
          <CardDescription class="text-[#364156] text-xs sm:text-sm mt-1">
            Unggah foto KTM asli dan swafoto memegang KTM dengan pencahayaan jelas.
          </CardDescription>
          <div class="pt-3 flex justify-center">
            <Button
              type="button"
              variant="outline"
              size="sm"
              class="vote-btn-outline rounded-lg gap-1.5 text-xs"
              @click="showExampleModal = true"
            >
              <HelpCircle class="size-4" />
              <span>Lihat Panduan Foto</span>
            </Button>
          </div>
        </CardHeader>
      </Card>

      <!-- Step 1: Foto KTM -->
      <Card data-enter class="vote-parchment-card border-0">
        <CardHeader class="pb-3 pt-5 px-5 sm:px-6 flex-row items-start justify-between gap-2">
          <div>
            <CardTitle class="text-[#0D1D3E] text-base sm:text-lg font-bold">
              1. Foto Kartu Tanda Mahasiswa (KTM)
            </CardTitle>
            <CardDescription class="text-[#364156] text-xs sm:text-sm mt-0.5">
              Pastikan Nama lengkap dan NPM terbaca jelas di dalam bingkai.
            </CardDescription>
          </div>
          <CheckCircle2 v-if="form.ktm" class="size-5 text-emerald-700 shrink-0 mt-0.5" />
        </CardHeader>

        <CardContent v-if="urls.ktm && form.ktm" class="px-5 sm:px-6 pb-3">
          <div class="flex items-center justify-between gap-2.5 rounded-xl border border-[#ab8240]/60 bg-white/85 px-3.5 py-2.5 shadow-sm">
            <button
              type="button"
              class="flex items-center gap-2.5 min-w-0 flex-1 text-left group"
              @click="previewImage = { title: 'Preview Foto KTM', url: urls.ktm! }"
            >
              <div class="size-9 rounded-lg bg-[#0D1D3E]/10 text-[#0D1D3E] flex items-center justify-center shrink-0">
                <FileImage class="size-4" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="text-xs sm:text-sm font-semibold text-[#0D1D3E] truncate group-hover:underline">
                  {{ form.ktm.name }}
                </p>
                <p class="text-[11px] text-[#364156] tabular-nums">
                  {{ formatFileSize(form.ktm.size) }} · Klik untuk preview
                </p>
              </div>
            </button>
            <div class="flex items-center gap-1 shrink-0">
              <Button
                type="button"
                variant="outline"
                size="sm"
                class="h-8 px-2.5 text-xs border-[#ab8240]/50 text-[#0D1D3E] hover:bg-[#0D1D3E]/5 gap-1"
                @click="previewImage = { title: 'Preview Foto KTM', url: urls.ktm! }"
              >
                <Eye class="size-3.5" />
                <span class="hidden sm:inline">Preview</span>
              </Button>
              <Button
                type="button"
                variant="ghost"
                size="icon"
                class="size-8 text-red-700 hover:bg-red-100 hover:text-red-800"
                title="Hapus foto KTM"
                aria-label="Hapus foto KTM"
                @click="clearPhoto('ktm')"
              >
                <X class="size-4" />
              </Button>
            </div>
          </div>
        </CardContent>

        <CardFooter class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 px-5 sm:px-6 pb-5 sm:pb-6">
          <Button
            type="button"
            class="gap-2 vote-btn-navy rounded-xl text-xs sm:text-sm py-3.5 px-4 uppercase"
            @click="openCamera('ktm')"
          >
            <Camera class="size-4 shrink-0" />
            <span>Buka Kamera (Panduan)</span>
          </Button>
          <Button
            type="button"
            variant="outline"
            class="gap-2 vote-btn-outline rounded-xl text-xs sm:text-sm py-3.5 px-4 uppercase"
            @click="ktmInput?.click()"
          >
            <BookImage class="size-4 shrink-0" />
            <span>Upload File</span>
          </Button>
        </CardFooter>
      </Card>

      <!-- Step 2: Foto Wajah & KTM -->
      <Card data-enter class="vote-parchment-card border-0">
        <CardHeader class="pb-3 pt-5 px-5 sm:px-6 flex-row items-start justify-between gap-2">
          <div>
            <CardTitle class="text-[#0D1D3E] text-base sm:text-lg font-bold">
              2. Swafoto Memegang KTM
            </CardTitle>
            <CardDescription class="text-[#364156] text-xs sm:text-sm mt-0.5">
              Posisikan wajah terlihat jelas tanpa masker dan pegang KTM asli di samping wajah (sejajar pipi).
            </CardDescription>
          </div>
          <CheckCircle2 v-if="form.verification" class="size-5 text-emerald-700 shrink-0 mt-0.5" />
        </CardHeader>

        <CardContent v-if="urls.verification && form.verification" class="px-5 sm:px-6 pb-3">
          <div class="flex items-center justify-between gap-2.5 rounded-xl border border-[#ab8240]/60 bg-white/85 px-3.5 py-2.5 shadow-sm">
            <button
              type="button"
              class="flex items-center gap-2.5 min-w-0 flex-1 text-left group"
              @click="previewImage = { title: 'Preview Swafoto & KTM', url: urls.verification! }"
            >
              <div class="size-9 rounded-lg bg-[#0D1D3E]/10 text-[#0D1D3E] flex items-center justify-center shrink-0">
                <FileImage class="size-4" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="text-xs sm:text-sm font-semibold text-[#0D1D3E] truncate group-hover:underline">
                  {{ form.verification.name }}
                </p>
                <p class="text-[11px] text-[#364156] tabular-nums">
                  {{ formatFileSize(form.verification.size) }} · Klik untuk preview
                </p>
              </div>
            </button>
            <div class="flex items-center gap-1 shrink-0">
              <Button
                type="button"
                variant="outline"
                size="sm"
                class="h-8 px-2.5 text-xs border-[#ab8240]/50 text-[#0D1D3E] hover:bg-[#0D1D3E]/5 gap-1"
                @click="previewImage = { title: 'Preview Swafoto & KTM', url: urls.verification! }"
              >
                <Eye class="size-3.5" />
                <span class="hidden sm:inline">Preview</span>
              </Button>
              <Button
                type="button"
                variant="ghost"
                size="icon"
                class="size-8 text-red-700 hover:bg-red-100 hover:text-red-800"
                title="Hapus foto selfie"
                aria-label="Hapus foto selfie"
                @click="clearPhoto('verification')"
              >
                <X class="size-4" />
              </Button>
            </div>
          </div>
        </CardContent>

        <CardFooter class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 px-5 sm:px-6 pb-5 sm:pb-6">
          <Button
            type="button"
            class="gap-2 vote-btn-navy rounded-xl text-xs sm:text-sm py-3.5 px-4 uppercase"
            @click="openCamera('verification')"
          >
            <Camera class="size-4 shrink-0" />
            <span>Buka Kamera (Panduan)</span>
          </Button>
          <Button
            type="button"
            variant="outline"
            class="gap-2 vote-btn-outline rounded-xl text-xs sm:text-sm py-3.5 px-4 uppercase"
            @click="verificationInput?.click()"
          >
            <BookImage class="size-4 shrink-0" />
            <span>Upload File</span>
          </Button>
        </CardFooter>
      </Card>

      <!-- Action Navigation Card -->
      <div class="vote-parchment-card p-4 sm:p-5">
        <div class="flex flex-col-reverse sm:flex-row justify-between gap-2.5 sm:gap-3">
          <Link :href="route('index')" class="w-full sm:w-auto">
            <Button
              variant="outline"
              class="w-full sm:w-auto vote-btn-outline px-6 py-4 rounded-xl text-xs sm:text-sm uppercase gap-2"
            >
              <ArrowLeft class="size-4" />
              <span>Kembali</span>
            </Button>
          </Link>

          <Button
            v-if="!form.ktm || !form.verification"
            disabled
            class="w-full sm:w-auto bg-slate-300 text-slate-600 cursor-not-allowed rounded-xl font-semibold text-xs sm:text-sm py-4 px-7 uppercase"
          >
            Lengkapi Kedua Foto
          </Button>
          <ConfirmationDialog
            v-else
            title="Kirim Foto Verifikasi?"
            description="Pastikan foto KTM dan swafoto sudah terbaca jelas sebelum dikirim ke panitia."
            @accept="submit"
          >
            <Button
              :disabled="form.processing || isCompressing || !form.ktm || !form.verification"
              class="w-full sm:w-auto vote-btn-navy rounded-xl text-xs sm:text-sm py-4 px-7 uppercase gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <span v-if="form.processing">Mengunggah...</span>
              <span v-else-if="isCompressing">Mengompres...</span>
              <template v-else>
                <span>Kirim Verifikasi</span>
                <ArrowRight class="size-4" />
              </template>
            </Button>
          </ConfirmationDialog>
        </div>
      </div>
    </div>
  </div>

  <!-- Popup Panduan Foto -->
  <div
    v-if="showExampleModal"
    class="fixed inset-0 z-50 bg-[#070e24]/80 backdrop-blur-sm flex items-center justify-center p-4"
    @click.self="showExampleModal = false"
  >
    <Card class="vote-parchment-card border-0 max-w-3xl w-full max-h-[90dvh] flex flex-col overflow-hidden text-[#0D1D3E]">
      <CardHeader class="flex-row items-start justify-between gap-4 border-b border-[#A87E3E]/30 py-4 px-6 shrink-0">
        <div class="space-y-1">
          <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#8a6220]">
            Panduan Verifikasi
          </p>
          <CardTitle class="font-display text-[#0D1D3E] text-xl sm:text-2xl font-bold leading-snug tracking-wide pt-0.5">
            Panduan Foto Verifikasi
          </CardTitle>
          <CardDescription class="text-[#364156] text-xs sm:text-sm">
            Ikuti contoh berikut agar verifikasi langsung disetujui panitia.
          </CardDescription>
        </div>
        <Button
          type="button"
          variant="ghost"
          size="icon"
          class="rounded-full text-[#0D1D3E] hover:bg-[#0D1D3E]/10 shrink-0"
          aria-label="Tutup panduan"
          @click="showExampleModal = false"
        >
          <X class="size-4" />
        </Button>
      </CardHeader>

      <CardContent class="p-5 sm:p-6 overflow-y-auto flex-1 min-h-0">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
          <!-- Kolom 1: Foto KTM -->
          <div class="rounded-2xl border border-[#a87e3e]/30 bg-[#fffaf0]/80 overflow-hidden flex flex-col">
            <div class="aspect-[4/3] bg-[#efe3c8]/75 p-4 flex items-center justify-center border-b border-[#a87e3e]/20">
              <img
                v-if="props.exampleImages?.ktm"
                :src="props.exampleImages.ktm"
                alt="Contoh Foto KTM"
                class="w-full h-auto max-h-full rounded-xl shadow-[0_10px_24px_rgba(13,29,62,0.16)] ring-1 ring-[#0d1d3e]/10 object-contain"
              />
              <div
                v-else
                class="w-full aspect-[16/10] rounded-xl bg-[#0D1D3E] text-white p-3.5 flex flex-col justify-between shadow-md"
              >
                <div class="flex justify-between text-[10px] text-[#fce7ba] font-semibold">
                  <span>KARTU TANDA MAHASISWA</span>
                  <span>UPNVJT</span>
                </div>
                <div class="flex items-center gap-3">
                  <div class="w-12 h-14 rounded bg-white/15 border border-white/30 flex items-center justify-center text-[10px]">
                    FOTO
                  </div>
                  <div class="text-xs space-y-0.5">
                    <div class="font-bold">NAMA LENGKAP</div>
                    <div class="font-mono text-[11px] text-[#fce7ba]">25082010XXX</div>
                    <div class="text-[10px] text-white/75">FASILKOM</div>
                  </div>
                </div>
                <div class="text-[11px] text-[#fce7ba]">Nama &amp; NPM terbaca jelas</div>
              </div>
            </div>

            <div class="p-4 space-y-2.5 flex-1">
              <div class="flex items-center gap-2">
                <span class="text-[11px] font-bold tracking-[0.16em] text-[#8a6220]">01</span>
                <p class="text-sm font-bold text-[#0D1D3E]">Foto KTM Asli</p>
              </div>
              <ul class="space-y-1.5 text-xs text-[#364156]">
                <li class="flex items-start gap-2">
                  <Check class="size-3.5 text-emerald-700 shrink-0 mt-0.5" />
                  <span>Nama lengkap dan NPM terbaca jelas.</span>
                </li>
                <li class="flex items-start gap-2">
                  <Check class="size-3.5 text-emerald-700 shrink-0 mt-0.5" />
                  <span>Seluruh kartu masuk bingkai, tanpa blur atau silau.</span>
                </li>
              </ul>
            </div>
          </div>

          <!-- Kolom 2: Swafoto Memegang KTM -->
          <div class="rounded-2xl border border-[#a87e3e]/30 bg-[#fffaf0]/80 overflow-hidden flex flex-col">
            <div class="aspect-[4/3] bg-[#efe3c8]/75 overflow-hidden border-b border-[#a87e3e]/20">
              <img
                v-if="props.exampleImages?.selfie"
                :src="props.exampleImages.selfie"
                alt="Contoh Selfie Memegang KTM"
                class="w-full h-full object-cover object-[center_36%]"
              />
              <div
                v-else
                class="w-full h-full bg-[#0D1D3E] text-white p-4 flex items-center justify-center gap-5"
              >
                <div class="w-24 h-14 rounded bg-[#fce7ba] text-[#0D1D3E] p-1.5 flex flex-col justify-between text-[9px] font-bold shadow">
                  <span>KTM ASLI</span>
                  <span class="font-mono text-[8px]">25082010XXX</span>
                </div>
                <div class="flex flex-col items-center gap-1">
                  <div class="size-11 rounded-full bg-white/15 border border-white/40 flex items-center justify-center text-[10px]">
                    WAJAH
                  </div>
                  <div class="w-16 h-7 rounded-t-xl bg-white/15 border border-white/30" />
                </div>
              </div>
            </div>

            <div class="p-4 space-y-2.5 flex-1">
              <div class="flex items-center gap-2">
                <span class="text-[11px] font-bold tracking-[0.16em] text-[#8a6220]">02</span>
                <p class="text-sm font-bold text-[#0D1D3E]">Swafoto Memegang KTM</p>
              </div>
              <ul class="space-y-1.5 text-xs text-[#364156]">
                <li class="flex items-start gap-2">
                  <Check class="size-3.5 text-emerald-700 shrink-0 mt-0.5" />
                  <span>Wajah terlihat jelas tanpa masker atau kacamata hitam.</span>
                </li>
                <li class="flex items-start gap-2">
                  <Check class="size-3.5 text-emerald-700 shrink-0 mt-0.5" />
                  <span>Pegang KTM fisik sejajar di samping pipi, bukan foto layar HP.</span>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </CardContent>

      <CardFooter class="px-6 py-4 border-t border-[#A87E3E]/25 flex justify-end shrink-0">
        <Button
          type="button"
          class="vote-btn-navy rounded-xl py-3.5 px-7 w-full sm:w-auto text-xs sm:text-sm uppercase gap-2"
          @click="showExampleModal = false"
        >
          <span>Saya Paham, Mulai Foto</span>
          <ArrowRight class="size-4" />
        </Button>
      </CardFooter>
    </Card>
  </div>

  <!-- Popup Preview Foto -->
  <div
    v-if="previewImage"
    class="fixed inset-0 z-50 bg-[#070e24]/80 backdrop-blur-sm flex items-center justify-center p-4"
    @click.self="previewImage = null"
  >
    <Card class="vote-parchment-card border-0 max-w-lg w-full overflow-hidden">
      <CardHeader class="flex-row items-center justify-between py-4 px-6 border-b border-[#A87E3E]/30">
        <CardTitle class="font-display text-[#0D1D3E] text-base font-bold leading-snug">
          {{ previewImage.title }}
        </CardTitle>
        <Button type="button" variant="ghost" size="icon" class="rounded-full hover:bg-[#0D1D3E]/10" aria-label="Tutup preview" @click="previewImage = null">
          <X class="size-4 text-[#0D1D3E]" />
        </Button>
      </CardHeader>
      <CardContent class="p-6 flex items-center justify-center bg-black/5">
        <img
          :src="previewImage.url"
          :alt="previewImage.title"
          class="max-h-[62dvh] w-auto max-w-full rounded-lg border border-[#ab8240] object-contain"
        />
      </CardContent>
      <CardFooter class="px-6 pb-5 pt-2 justify-end">
        <Button type="button" class="vote-btn-navy rounded-lg px-6 text-xs uppercase" @click="previewImage = null">
          Tutup
        </Button>
      </CardFooter>
    </Card>
  </div>

  <!-- Popup Kamera Langsung + Grid Panduan KTM & Wajah -->
  <div
    v-if="cameraTarget"
    class="fixed inset-0 z-50 bg-[#070e24]/80 backdrop-blur-sm flex items-center justify-center p-4"
  >
    <Card class="vote-parchment-card border-0 max-w-md w-full max-h-[92dvh] flex flex-col overflow-hidden text-[#0D1D3E]">
      <CardHeader class="flex-row items-center justify-between py-3.5 px-5 border-b border-[#A87E3E]/30 shrink-0">
        <div>
          <CardTitle class="font-display text-base sm:text-lg font-bold text-[#0D1D3E] leading-snug tracking-wide">
            {{ cameraTarget === "ktm" ? "Kamera: Foto KTM" : "Kamera: Swafoto & KTM" }}
          </CardTitle>
          <p class="text-xs text-[#364156] mt-0.5">
            {{ cameraTarget === "ktm" ? "Posisikan kartu di dalam bingkai emas" : "Sejajarkan wajah dan KTM pada panduan" }}
          </p>
        </div>
        <div class="flex items-center gap-1">
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="rounded-full"
            :class="showCameraGuide ? 'bg-[#0D1D3E] text-[#fce7ba] hover:bg-[#13295b]' : 'text-[#364156] hover:bg-[#0D1D3E]/10 hover:text-[#0D1D3E]'"
            title="Tampilkan / Sembunyikan Grid Panduan"
            aria-label="Toggle grid panduan kamera"
            @click="showCameraGuide = !showCameraGuide"
          >
            <Grid3x3 class="size-4" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="rounded-full text-[#0D1D3E] hover:bg-[#0D1D3E]/10"
            title="Ganti Kamera Depan/Belakang"
            aria-label="Ganti kamera"
            @click="switchCamera"
          >
            <RefreshCw class="size-4" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="rounded-full text-[#0D1D3E] hover:bg-[#0D1D3E]/10"
            aria-label="Tutup kamera"
            @click="stopCamera"
          >
            <X class="size-4" />
          </Button>
        </div>
      </CardHeader>

      <CardContent class="p-4 overflow-y-auto flex-1 min-h-0">
        <div
          v-if="cameraError"
          class="rounded-xl bg-red-50/95 border border-red-300 p-4 text-xs text-red-900 leading-relaxed"
        >
          {{ cameraError }}
        </div>

        <div
          v-else
          :class="[
            'relative rounded-xl overflow-hidden bg-[#101522] border border-[#ab8240]/60 shadow-inner mx-auto',
            cameraTarget === 'ktm' ? 'aspect-[4/3]' : 'aspect-[3/4] max-w-[340px]',
          ]"
        >
          <video
            ref="videoRef"
            autoplay
            playsinline
            muted
            :class="[
              'w-full h-full object-cover',
              facingMode === 'user' ? '-scale-x-100' : '',
            ]"
          />

          <!-- OVERLAY PANDUAN KTM (RATIO KARTU 1.586:1 + GRID 3x3) -->
          <svg
            v-if="showCameraGuide && cameraTarget === 'ktm'"
            class="absolute inset-0 w-full h-full pointer-events-none"
            viewBox="0 0 400 300"
            preserveAspectRatio="xMidYMid slice"
          >
            <defs>
              <mask id="ktm-frame-mask">
                <rect width="400" height="300" fill="white" />
                <rect x="34" y="42" width="332" height="210" rx="14" fill="black" />
              </mask>
            </defs>
            <!-- Area luar agak gelap -->
            <rect width="400" height="300" fill="rgba(7,17,36,0.58)" mask="url(#ktm-frame-mask)" />
            <!-- Bingkai kartu tipis + grid sepertiga -->
            <rect x="34" y="42" width="332" height="210" rx="14" fill="none" stroke="rgba(255,255,255,0.45)" stroke-width="1.25" />
            <line x1="145" y1="42" x2="145" y2="252" stroke="rgba(255,255,255,0.22)" stroke-dasharray="4 4" stroke-width="1" />
            <line x1="255" y1="42" x2="255" y2="252" stroke="rgba(255,255,255,0.22)" stroke-dasharray="4 4" stroke-width="1" />
            <line x1="34" y1="112" x2="366" y2="112" stroke="rgba(255,255,255,0.22)" stroke-dasharray="4 4" stroke-width="1" />
            <line x1="34" y1="182" x2="366" y2="182" stroke="rgba(255,255,255,0.22)" stroke-dasharray="4 4" stroke-width="1" />
            <!-- Isyarat letak pas foto & baris teks NPM -->
            <rect x="52" y="106" width="66" height="84" rx="6" fill="none" stroke="rgba(247,202,98,0.45)" stroke-dasharray="4 3" stroke-width="1.25" />
            <line x1="136" y1="118" x2="320" y2="118" stroke="rgba(247,202,98,0.45)" stroke-dasharray="4 3" stroke-width="1.5" />
            <line x1="136" y1="142" x2="260" y2="142" stroke="rgba(247,202,98,0.45)" stroke-dasharray="4 3" stroke-width="1.5" />
            <!-- Siku sudut emas -->
            <path d="M34 72 V56 A14 14 0 0 1 48 42 H66" fill="none" stroke="#f7ca62" stroke-width="3" stroke-linecap="round" />
            <path d="M334 42 H352 A14 14 0 0 1 366 56 V72" fill="none" stroke="#f7ca62" stroke-width="3" stroke-linecap="round" />
            <path d="M34 222 V238 A14 14 0 0 0 48 252 H66" fill="none" stroke="#f7ca62" stroke-width="3" stroke-linecap="round" />
            <path d="M334 252 H352 A14 14 0 0 0 366 238 V222" fill="none" stroke="#f7ca62" stroke-width="3" stroke-linecap="round" />
          </svg>

          <!-- OVERLAY PANDUAN SELFIE + KTM (KTM DI SAMPING WAJAH SEJAJAR PIPI) -->
          <svg
            v-if="showCameraGuide && cameraTarget === 'verification'"
            class="absolute inset-0 w-full h-full pointer-events-none"
            viewBox="0 0 360 480"
            preserveAspectRatio="xMidYMid slice"
          >
            <defs>
              <mask id="selfie-ktm-mask">
                <rect width="360" height="480" fill="white" />
                <rect x="18" y="168" width="124" height="78" rx="10" fill="black" />
                <ellipse cx="236" cy="206" rx="76" ry="102" fill="black" />
              </mask>
            </defs>
            <rect width="360" height="480" fill="rgba(7,17,36,0.52)" mask="url(#selfie-ktm-mask)" />
            <!-- Garis bantu sejajar pipi & sumbu tengah wajah -->
            <line x1="236" y1="78" x2="236" y2="338" stroke="rgba(255,255,255,0.18)" stroke-dasharray="4 4" stroke-width="1" />
            <line x1="142" y1="207" x2="160" y2="207" stroke="rgba(247,202,98,0.45)" stroke-dasharray="3 3" stroke-width="1.25" />

            <!-- Kotak KTM di samping wajah (kiri, sejajar pipi) -->
            <rect x="18" y="168" width="124" height="78" rx="10" fill="none" stroke="rgba(255,255,255,0.45)" stroke-width="1.25" />
            <rect x="108" y="182" width="24" height="32" rx="3" fill="none" stroke="rgba(247,202,98,0.42)" stroke-dasharray="3 2" stroke-width="1" />
            <line x1="28" y1="192" x2="96" y2="192" stroke="rgba(247,202,98,0.4)" stroke-dasharray="3 2" stroke-width="1.2" />
            <line x1="28" y1="206" x2="82" y2="206" stroke="rgba(247,202,98,0.4)" stroke-dasharray="3 2" stroke-width="1.2" />
            <path d="M18 190 V178 A10 10 0 0 1 28 168 H42" fill="none" stroke="#f7ca62" stroke-width="2.75" stroke-linecap="round" />
            <path d="M118 168 H132 A10 10 0 0 1 142 178 V190" fill="none" stroke="#f7ca62" stroke-width="2.75" stroke-linecap="round" />
            <path d="M18 224 V236 A10 10 0 0 0 28 246 H42" fill="none" stroke="#f7ca62" stroke-width="2.75" stroke-linecap="round" />
            <path d="M118 246 H132 A10 10 0 0 0 142 236 V224" fill="none" stroke="#f7ca62" stroke-width="2.75" stroke-linecap="round" />
            <text x="80" y="156" text-anchor="middle" fill="#fce7ba" font-size="10.5" font-weight="700" letter-spacing="1.2">KTM DI SAMPING</text>

            <!-- Oval panduan wajah di sisi kanan + garis bahu ringan -->
            <ellipse cx="236" cy="206" rx="76" ry="102" fill="none" stroke="#f7ca62" stroke-width="2.25" stroke-dasharray="7 4" />
            <path d="M148 398 Q174 340 236 338 Q298 340 326 398" fill="none" stroke="rgba(255,255,255,0.28)" stroke-dasharray="5 5" stroke-width="1.25" />
            <text x="236" y="92" text-anchor="middle" fill="#fce7ba" font-size="10.5" font-weight="700" letter-spacing="1.2">POSISI WAJAH</text>
          </svg>

          <!-- Pill Instruksi Bawah -->
          <div
            v-if="showCameraGuide"
            class="absolute bottom-2.5 inset-x-3 flex justify-center pointer-events-none"
          >
            <span class="rounded-full bg-[#0d1d3e]/88 border border-[#f7ca62]/50 px-3 py-1 text-[11px] font-medium text-[#fdf6e7] text-center shadow">
              {{
                cameraTarget === "ktm"
                  ? "Pastikan seluruh kartu KTM masuk di dalam bingkai"
                  : "Posisikan wajah di oval & pegang KTM sejajar di samping pipi"
              }}
            </span>
          </div>
        </div>
      </CardContent>

      <CardFooter class="flex justify-between gap-3 px-5 py-4 border-t border-[#A87E3E]/25 shrink-0">
        <Button type="button" variant="outline" class="vote-btn-outline rounded-xl px-5" @click="stopCamera">
          Batal
        </Button>
        <Button
          v-if="!cameraError"
          type="button"
          class="vote-btn-navy rounded-xl gap-2 px-6"
          @click="capturePhoto"
        >
          <Camera class="size-4" />
          <span>Ambil Foto</span>
        </Button>
      </CardFooter>
    </Card>
  </div>
</template>

<style scoped>
.hall {
  position: relative; isolation: isolate; overflow-x: hidden;
  box-sizing: border-box;
  min-height: 100vh; min-height: 100dvh;
  padding: clamp(16px, 4vh, 40px) 16px clamp(20px, 4vh, 48px);
  background: linear-gradient(180deg, #0f1a52 0%, #1a2a6b 25%, #4b5694 49%, #e8d3a4 79%, #8f8fb8 100%);
  font-family: 'Switzer', system-ui, -apple-system, sans-serif;
}
.hall__bg {
  position: fixed; inset: 0; z-index: -2; width: 100%; height: 100%;
  object-fit: cover; opacity: .45; pointer-events: none;
}

@media (max-width: 600px) {
  .hall { padding: 16px 14px 24px; }
}
</style>