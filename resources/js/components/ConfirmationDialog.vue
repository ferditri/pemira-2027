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
            class="w-[calc(100%-2rem)] max-w-md rounded-[2rem] sm:rounded-[2rem] border-2 border-[#A86B1F] bg-[#F8E4BB] p-6 sm:p-8 shadow-[0_20px_50px_rgba(15,27,77,0.35)]"
        >
            <AlertDialogHeader class="text-center sm:text-center">
                <AlertDialogTitle
                    class="font-['Cinzel',serif] text-lg sm:text-xl font-bold leading-snug text-[#0F1B4D]"
                >
                    {{ props.title }}
                </AlertDialogTitle>
                <AlertDialogDescription
                    class="font-['Libre_Baskerville',serif] text-xs sm:text-sm text-[#151333]"
                >
                    {{ props.description }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter
                class="mt-2 flex-col-reverse gap-3 sm:flex-row sm:justify-center sm:space-x-0"
            >
                <AlertDialogCancel
                    class="font-['Cinzel',serif] mt-0 rounded-xl border border-[#0F1B4D]/40 bg-transparent px-8 text-sm font-bold uppercase text-[#0F1B4D] hover:bg-[#0F1B4D]/10 hover:text-[#0F1B4D]"
                    @click="$emit('reject')"
                >
                    {{ props.cancelText ?? "Tidak" }}
                </AlertDialogCancel>
                <AlertDialogAction
                    class="font-['Cinzel',serif] rounded-xl border-2 border-[#A86B1F] px-8 text-sm font-bold uppercase text-[#F8E4BB] transition hover:brightness-125"
                    :class="
                        props.destructive
                            ? 'bg-[#6B1A24] hover:bg-[#6B1A24]'
                            : 'bg-[#0F1B4D] hover:bg-[#0F1B4D]'
                    "
                    @click="$emit('accept')"
                >
                    {{ props.confirmText ?? "Ya" }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<style>
@import url("https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700&family=Libre+Baskerville&display=swap");
</style>