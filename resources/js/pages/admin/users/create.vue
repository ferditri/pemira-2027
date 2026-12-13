<script lang="ts">
import AdminLayout from "@/layouts/AdminLayout.vue";

export default {
  layout: AdminLayout,
};
</script>

<script lang="ts" setup>
import FormMessage from "@/components/FormMessage.vue";
import Select from "@/components/Select.vue";
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from "@/components/ui/breadcrumb";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { SelectItem } from "@/components/ui/select";
import { Link, useForm } from "@inertiajs/vue3";
import axios from "axios";
import { ArrowLeft, Info, Loader2, Search, ShieldCheck, UserPlus, Vote, X } from "lucide-vue-next";
import { nextTick, onBeforeUnmount, onMounted, ref } from "vue";

interface WhitelistSearchItem {
  npm: string;
  name: string | null;
  email: string;
  existing_type: "admin" | "committee" | "voter" | null;
}

const props = withDefaults(
  defineProps<{
    type?: string;
    whitelistCount?: number;
  }>(),
  {
    type: "admin",
    whitelistCount: 0,
  },
);

const initialType = props.type === "committee" ? "committee" : "admin";
const backUrl = route("admin.users.index", { _query: { type: initialType } });

const form = useForm({
  type: initialType,
  npm: "",
  email: "",
  name: "",
});

const searchQuery = ref("");
const searchResults = ref<WhitelistSearchItem[]>([]);
const isSearching = ref(false);
const dropdownOpen = ref(false);
const searchBoxRef = ref<HTMLElement | null>(null);
const nameInputRef = ref<InstanceType<typeof Input> | null>(null);
const selectedWhitelistItem = ref<WhitelistSearchItem | null>(null);

let debounceTimer: ReturnType<typeof setTimeout> | null = null;
let requestCounter = 0;

const fetchWhitelist = async (query: string) => {
  const currentRequest = ++requestCounter;
  isSearching.value = true;
  try {
    const response = await axios.get<{ items: WhitelistSearchItem[] }>(
      route("admin.users.whitelist-search"),
      { params: { q: query.trim() } },
    );
    if (currentRequest === requestCounter) {
      searchResults.value = response.data.items ?? [];
    }
  } catch {
    if (currentRequest === requestCounter) {
      searchResults.value = [];
    }
  } finally {
    if (currentRequest === requestCounter) {
      isSearching.value = false;
    }
  }
};

const handleSearchInput = () => {
  dropdownOpen.value = true;
  if (debounceTimer) clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => {
    fetchWhitelist(searchQuery.value);
  }, 200);
};

const handleSearchFocus = () => {
  dropdownOpen.value = true;
  if (!searchResults.value.length && !isSearching.value) {
    fetchWhitelist(searchQuery.value);
  }
};

const clearSearch = () => {
  searchQuery.value = "";
  selectedWhitelistItem.value = null;
  fetchWhitelist("");
};

const isItemLocked = (item: WhitelistSearchItem) =>
  item.existing_type === "admin" || item.existing_type === "committee";

const statusBadgeLabel = (existingType: WhitelistSearchItem["existing_type"]) => {
  if (existingType === "admin") return "Sudah Admin";
  if (existingType === "committee") return "Sudah Panitia";
  if (existingType === "voter") return "Pemilih · Naikkan Peran";
  return "Whitelist · Belum Login";
};

const statusBadgeClass = (existingType: WhitelistSearchItem["existing_type"]) => {
  if (existingType === "admin" || existingType === "committee") {
    return "bg-muted text-muted-foreground";
  }
  if (existingType === "voter") {
    return "bg-emerald-500/15 text-emerald-800";
  }
  return "bg-amber-500/15 text-amber-800";
};

const selectWhitelistItem = async (item: WhitelistSearchItem) => {
  if (isItemLocked(item)) return;
  selectedWhitelistItem.value = item;
  searchQuery.value = item.npm;
  form.npm = item.npm;
  form.email = item.email;
  if (item.name) {
    form.name = item.name;
  } else {
    form.name = "";
  }
  dropdownOpen.value = false;
  if (!item.name) {
    await nextTick();
    const el = nameInputRef.value?.$el as HTMLInputElement | undefined;
    el?.focus();
  }
};

const handleClickOutside = (event: MouseEvent) => {
  if (searchBoxRef.value && !searchBoxRef.value.contains(event.target as Node)) {
    dropdownOpen.value = false;
  }
};

onMounted(() => {
  document.addEventListener("mousedown", handleClickOutside);
});

onBeforeUnmount(() => {
  document.removeEventListener("mousedown", handleClickOutside);
  if (debounceTimer) clearTimeout(debounceTimer);
});
</script>

<template>
  <Teleport defer to="#header">
    <Breadcrumb>
      <BreadcrumbList>
        <BreadcrumbItem>
          <BreadcrumbLink as-child>
            <Link :href="backUrl">Pengguna</Link>
          </BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator />
        <BreadcrumbItem>
          <BreadcrumbPage>Tambah Baru</BreadcrumbPage>
        </BreadcrumbItem>
      </BreadcrumbList>
    </Breadcrumb>
  </Teleport>

  <div class="flex-1 max-w-5xl w-full space-y-6">
    <!-- Top Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold tracking-tight">Tambah Pengguna Baru</h1>
        <p class="text-sm text-muted-foreground">
          Daftarkan akun administrator atau panitia rekapitulasi. Akun pemilih dibuat otomatis saat mahasiswa di Daftar Pemilih login pertama kali.
        </p>
      </div>
      <Link :href="backUrl">
        <Button type="button" variant="outline" size="sm" class="gap-1.5">
          <ArrowLeft class="size-4" />
          <span>Kembali</span>
        </Button>
      </Link>
    </div>

    <form
      class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
      @submit.prevent="form.post(route('admin.users.store'))"
    >
      <!-- Kolom Kiri: Form Pengguna -->
      <Card class="lg:col-span-7">
        <CardHeader class="border-b pb-4">
          <div class="flex items-center gap-2.5">
            <div class="size-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
              <UserPlus class="size-4" />
            </div>
            <div>
              <CardTitle class="text-base">Data Akun Pengguna</CardTitle>
              <CardDescription>Gunakan email resmi mahasiswa (@student.upnjatim.ac.id) untuk login Google OAuth.</CardDescription>
            </div>
          </div>
        </CardHeader>
        <CardContent class="p-6 space-y-5">
          <!-- Cari NPM dari Whitelist -->
          <div ref="searchBoxRef" class="space-y-2 relative">
            <div class="flex items-center justify-between gap-2">
              <Label for="whitelist-search">Cari dari Daftar Pemilih (Whitelist)</Label>
              <span class="text-[11px] text-muted-foreground tabular-nums">
                {{ whitelistCount }} NPM terdaftar
              </span>
            </div>
            <div class="relative">
              <Search class="size-4 text-muted-foreground absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <Input
                id="whitelist-search"
                v-model="searchQuery"
                type="text"
                autocomplete="off"
                placeholder="Ketik NPM atau nama mahasiswa dari whitelist..."
                class="pl-9 pr-9"
                @focus="handleSearchFocus"
                @input="handleSearchInput"
                @keydown.escape="dropdownOpen = false"
              />
              <Loader2
                v-if="isSearching"
                class="size-4 text-muted-foreground animate-spin absolute right-3 top-1/2 -translate-y-1/2"
              />
              <button
                v-else-if="searchQuery"
                type="button"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-sm p-0.5 text-muted-foreground hover:text-foreground"
                aria-label="Hapus pencarian whitelist"
                @click="clearSearch"
              >
                <X class="size-3.5" />
              </button>
            </div>

            <div
              v-if="dropdownOpen"
              class="absolute z-30 left-0 right-0 mt-1 max-h-64 overflow-y-auto rounded-xl border bg-popover text-popover-foreground shadow-lg divide-y"
            >
              <div v-if="isSearching && !searchResults.length" class="px-3.5 py-3 text-xs text-muted-foreground">
                Mencari NPM di daftar pemilih...
              </div>
              <div v-else-if="!searchResults.length" class="px-3.5 py-3 text-xs text-muted-foreground">
                Tidak ada NPM whitelist yang cocok. Anda tetap bisa mengisi NPM secara manual di bawah.
              </div>
              <button
                v-for="item in searchResults"
                :key="item.npm"
                type="button"
                :disabled="isItemLocked(item)"
                class="w-full px-3.5 py-2.5 text-left flex items-center justify-between gap-3 transition-colors"
                :class="
                  isItemLocked(item)
                    ? 'opacity-55 cursor-not-allowed bg-muted/30'
                    : 'hover:bg-accent cursor-pointer'
                "
                @click="selectWhitelistItem(item)"
              >
                <div class="min-w-0">
                  <p class="font-mono text-xs font-semibold text-foreground">
                    {{ item.npm }}
                  </p>
                  <p class="text-xs text-muted-foreground truncate">
                    {{ item.name || "Belum pernah login (isi nama manual setelah dipilih)" }}
                  </p>
                </div>
                <span
                  class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                  :class="statusBadgeClass(item.existing_type)"
                >
                  {{ statusBadgeLabel(item.existing_type) }}
                </span>
              </button>
            </div>
          </div>

          <div
            v-if="selectedWhitelistItem && form.npm === selectedWhitelistItem.npm"
            class="rounded-xl border bg-muted/40 p-3 flex items-start gap-2.5 text-xs text-muted-foreground"
          >
            <Info class="size-4 text-primary shrink-0 mt-0.5" />
            <p v-if="selectedWhitelistItem.existing_type === 'voter'">
              NPM <span class="font-mono font-medium text-foreground">{{ selectedWhitelistItem.npm }}</span> sudah memiliki akun Pemilih. Menyimpan form ini akan meningkatkan perannya menjadi {{ form.type === "committee" ? "Panitia" : "Admin" }}.
            </p>
            <p v-else>
              NPM <span class="font-mono font-medium text-foreground">{{ selectedWhitelistItem.npm }}</span> dipilih dari whitelist. Silakan lengkapi nama lengkap jika mahasiswa belum pernah login.
            </p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-2">
              <Label>Peran</Label>
              <Select v-model="form.type">
                <SelectItem value="admin">Admin</SelectItem>
                <SelectItem value="committee">Panitia</SelectItem>
              </Select>
              <FormMessage v-if="form.errors.type" variant="error">
                {{ form.errors.type }}
              </FormMessage>
            </div>
            <div class="space-y-2">
              <Label for="user-npm">NPM</Label>
              <Input id="user-npm" v-model="form.npm" placeholder="Contoh: 25082010135" />
              <FormMessage v-if="form.errors.npm" variant="error">
                {{ form.errors.npm }}
              </FormMessage>
            </div>
          </div>

          <div class="space-y-2">
            <Label for="user-name">Nama Lengkap</Label>
            <Input id="user-name" ref="nameInputRef" v-model="form.name" placeholder="Sesuai data akademik mahasiswa" />
            <FormMessage v-if="form.errors.name" variant="error">
              {{ form.errors.name }}
            </FormMessage>
          </div>

          <div class="space-y-2">
            <Label for="user-email">Email Mahasiswa</Label>
            <Input
              id="user-email"
              v-model="form.email"
              type="email"
              placeholder="npm@student.upnjatim.ac.id"
            />
            <FormMessage v-if="form.errors.email" variant="error">
              {{ form.errors.email }}
            </FormMessage>
          </div>

          <div class="pt-4 border-t flex items-center justify-between gap-3">
            <Link :href="backUrl">
              <Button type="button" variant="outline">Batal</Button>
            </Link>
            <Button type="submit" :disabled="form.processing">
              {{
                form.processing
                  ? "Menyimpan..."
                  : selectedWhitelistItem?.existing_type === "voter" && form.npm === selectedWhitelistItem.npm
                    ? "Naikkan Peran"
                    : "Tambah Pengguna"
              }}
            </Button>
          </div>
        </CardContent>
      </Card>

      <!-- Kolom Kanan: Panduan Hak Akses Peran -->
      <Card class="lg:col-span-5">
        <CardHeader class="border-b pb-3.5">
          <CardTitle class="text-base">Panduan Hak Akses Peran</CardTitle>
          <CardDescription>Ringkasan kewenangan masing-masing peran sistem.</CardDescription>
        </CardHeader>
        <CardContent class="p-5 space-y-4 text-xs leading-relaxed">
          <div class="flex items-start gap-3">
            <div class="size-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
              <ShieldCheck class="size-4" />
            </div>
            <div>
              <p class="font-semibold text-sm text-foreground">Admin</p>
              <p class="text-muted-foreground">
                Akses penuh panel panitia: kelola verifikasi KTM, calon &amp; tipe, kandidat landing, kontrol sesi pemilihan, daftar pemilih, dan pengguna.
              </p>
            </div>
          </div>
          <div class="flex items-start gap-3 pt-3 border-t">
            <div class="size-8 rounded-lg bg-amber-500/15 text-amber-800 flex items-center justify-center shrink-0">
              <Vote class="size-4" />
            </div>
            <div>
              <p class="font-semibold text-sm text-foreground">Panitia (Committee)</p>
              <p class="text-muted-foreground">
                Mengakses panel organisasi untuk memantau sesi pemilihan serta melakukan rekapitulasi validasi surat suara.
              </p>
            </div>
          </div>
          <div class="flex items-start gap-3 pt-3 border-t rounded-lg bg-muted/40 p-3">
            <Info class="size-4 text-primary shrink-0 mt-0.5" />
            <div class="space-y-1.5">
              <p class="font-semibold text-xs text-foreground">Bagaimana dengan Pemilih (Voter)?</p>
              <p class="text-muted-foreground">
                Pemilih tidak perlu ditambahkan manual di sini. Semua mahasiswa yang NPM-nya ada di Daftar Pemilih otomatis terdaftar sebagai Pemilih saat login Google pertama kali.
              </p>
              <Link
                :href="route('admin.whitelists.index')"
                class="inline-flex items-center font-medium text-primary hover:underline"
              >
                Buka Daftar Pemilih
              </Link>
            </div>
          </div>
        </CardContent>
      </Card>
    </form>
  </div>
</template>
