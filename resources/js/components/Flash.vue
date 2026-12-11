<script setup lang="ts">
import { Alert, AlertDescription } from "@/components/ui/alert";
import { PageProps } from "@/types";
import { usePage } from "@inertiajs/vue3";
import { AlertCircle, CheckCircle2, X } from "lucide-vue-next";
import { computed, onUnmounted, ref, watch } from "vue";

const page = usePage<PageProps>();
const flash = computed(() => page.props.flash);
const visible = ref(false);
let hideTimer: ReturnType<typeof setTimeout> | null = null;

watch(
  () => flash.value?.message,
  (newMsg) => {
    if (hideTimer) {
      clearTimeout(hideTimer);
      hideTimer = null;
    }
    if (newMsg) {
      visible.value = true;
      hideTimer = setTimeout(() => {
        visible.value = false;
      }, 5500);
    } else {
      visible.value = false;
    }
  },
  { immediate: true },
);

onUnmounted(() => {
  if (hideTimer) clearTimeout(hideTimer);
});
</script>

<template>
  <Transition
    enter-active-class="transform transition duration-250 ease-out"
    enter-from-class="translate-y-[-16px] opacity-0"
    enter-to-class="translate-y-0 opacity-100"
    leave-active-class="transform transition duration-200 ease-in"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0"
  >
    <div
      v-if="visible && flash?.message"
      class="fixed top-4 left-4 right-4 sm:left-auto sm:top-5 sm:right-5 sm:min-w-[320px] sm:max-w-md z-[100]"
    >
      <Alert
        :variant="flash?.type === 'destructive' ? 'destructive' : 'default'"
        class="shadow-xl pr-10 border"
        :class="
          flash?.type === 'destructive'
            ? 'bg-red-50 text-red-950 border-red-300'
            : 'bg-emerald-50 text-emerald-950 border-emerald-300'
        "
      >
        <AlertCircle
          v-if="flash?.type === 'destructive'"
          class="size-4 text-red-700"
        />
        <CheckCircle2
          v-else
          class="size-4 text-emerald-700"
        />
        <AlertDescription class="text-sm font-medium leading-snug">
          {{ flash?.message }}
        </AlertDescription>
        <button
          type="button"
          class="absolute right-3 top-3 rounded-md p-1 opacity-70 hover:opacity-100 transition-opacity"
          aria-label="Tutup notifikasi"
          @click="visible = false"
        >
          <X class="size-3.5" />
        </button>
      </Alert>
    </div>
  </Transition>
</template>
