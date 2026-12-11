<script lang="ts" setup>
import { Share2 } from "lucide-vue-next";
import { Button } from "./ui/button";
import { CardContent, CardDescription, CardTitle } from "./ui/card";
</script>

<template>
    <CardContent class="p-6 border-b text-center space-y-4">
        <div class="space-y-1">
            <CardTitle class="text-xl font-bold">
                Bagikan Partisipasimu
            </CardTitle>
            <CardDescription>
                Ajak teman Fasilkom lainnya untuk turut menggunakan hak pilih.
            </CardDescription>
        </div>
        <div class="flex items-center justify-center">
            <Button size="lg" class="gap-2 font-semibold">
                <Share2 class="size-4" />
                Bagikan ke Media Sosial
            </Button>
        </div>
    </CardContent>
</template>
