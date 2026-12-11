<script setup lang="ts">
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from "@/components/ui/alert-dialog";

const props = defineProps<{
    title: string;
    description: string;
    destructive?: boolean;
    confirmText?: string;
    cancelText?: string;
}>();

defineEmits<{
    accept: [];
    reject: [];
}>();
</script>

<template>
    <AlertDialog>
        <AlertDialogTrigger as-child>
            <slot></slot>
        </AlertDialogTrigger>
        <AlertDialogContent
            class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-[#A86B1F]/70 bg-[#FAF1DE] p-6 sm:p-7 shadow-[0_24px_60px_rgba(13,29,62,0.32)]"
        >
            <AlertDialogHeader class="space-y-2 text-center sm:text-center">
                <AlertDialogTitle
                    class="font-display text-lg sm:text-xl font-bold leading-snug text-[#0D1D3E]"
                >
                    {{ props.title }}
                </AlertDialogTitle>
                <AlertDialogDescription
                    class="font-sans text-sm leading-relaxed text-[#364156]"
                >
                    {{ props.description }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter
                class="mt-3 flex-col-reverse gap-2.5 sm:flex-row sm:justify-center sm:space-x-0"
            >
                <AlertDialogCancel
                    class="font-sans mt-0 rounded-xl border border-[#0D1D3E]/30 bg-white/70 px-6 py-2.5 text-sm font-semibold text-[#0D1D3E] hover:bg-[#0D1D3E]/10 hover:text-[#0D1D3E]"
                    @click="$emit('reject')"
                >
                    {{ props.cancelText ?? "Tidak" }}
                </AlertDialogCancel>
                <AlertDialogAction
                    class="font-sans rounded-xl border border-[#A86B1F]/60 px-6 py-2.5 text-sm font-semibold text-[#FAF1DE] transition hover:brightness-110"
                    :class="
                        props.destructive
                            ? 'bg-[#6E1324] hover:bg-[#82182D]'
                            : 'bg-[#0D1D3E] hover:bg-[#142B59]'
                    "
                    @click="$emit('accept')"
                >
                    {{ props.confirmText ?? "Ya" }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
