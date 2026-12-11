<script setup lang="ts">
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import Flash from "@/components/Flash.vue";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Separator } from "@/components/ui/separator";
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarGroup,
  SidebarGroupLabel,
  SidebarHeader,
  SidebarInset,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarProvider,
  SidebarRail,
  SidebarTrigger,
} from "@/components/ui/sidebar";
import { PageProps } from "@/types";
import { Link, router, usePage } from "@inertiajs/vue3";
import {
  ChevronsUpDown,
  ExternalLink,
  IdCard,
  Layers,
  LayoutDashboard,
  LayoutGrid,
  ListChecks,
  LogOut,
  Users,
  Vote,
} from "lucide-vue-next";
import { computed } from "vue";

const page = usePage<PageProps>();
const user = computed(() => page.props.auth.user);

const currentPath = computed(() => {
  const raw = page.url || "/";
  return raw.split("?")[0].replace(/\/+$/, "") || "/";
});

const pathOf = (url: string) => {
  try {
    return new URL(url, window.location.origin).pathname.replace(/\/+$/, "") || "/";
  } catch {
    return url.split("?")[0].replace(/\/+$/, "") || "/";
  }
};

const matchesPath = (prefix: string) =>
  currentPath.value === prefix || currentPath.value.startsWith(`${prefix}/`);

const isActive = (item: { url: string; exact?: boolean; activePrefixes?: string[] }) => {
  const target = pathOf(item.url);
  if (item.exact || target === "/admin") {
    return currentPath.value === target;
  }
  if (item.activePrefixes?.some(matchesPath)) {
    return true;
  }
  return matchesPath(target);
};

interface MenuItem {
  name: string;
  url: string;
  icon: unknown;
  exact?: boolean;
  activePrefixes?: string[];
}

const menuGroups: { label: string; items: MenuItem[] }[] = [
  {
    label: "Utama",
    items: [
      {
        name: "Dashboard",
        url: route("admin.dashboard"),
        icon: LayoutDashboard,
        exact: true,
      },
      {
        name: "Verifikasi KTM",
        url: route("admin.verifications.index"),
        icon: IdCard,
      },
      {
        name: "Kontrol Pemilihan",
        url: route("admin.elections.index"),
        icon: Vote,
      },
    ],
  },
  {
    label: "Pengaturan",
    items: [
      {
        name: "Calon & Tipe",
        url: route("admin.candidates.index"),
        icon: Layers,
        activePrefixes: ["/admin/candidates", "/admin/organizations"],
      },
      {
        name: "Kandidat Landing",
        url: route("admin.landing-candidates.index"),
        icon: LayoutGrid,
      },
      {
        name: "Daftar Pemilih",
        url: route("admin.whitelists.index"),
        icon: ListChecks,
      },
      {
        name: "Pengguna",
        url: route("admin.users.index"),
        icon: Users,
        activePrefixes: ["/admin/users"],
      },
    ],
  },
];
</script>

<template>
  <SidebarProvider>
    <Sidebar collapsible="icon">
      <SidebarHeader>
        <Flash />
        <SidebarMenu>
          <SidebarMenuItem>
            <SidebarMenuButton size="lg" as-child>
              <Link :href="route('admin.dashboard')">
                <div
                  class="flex aspect-square size-8 items-center justify-center rounded-lg bg-[#0D1D3E] p-1 border border-[#c8a35a]/40 shrink-0"
                >
                  <img
                    src="/assets/images/nav_logo_transparent.png"
                    alt="PEMIRA"
                    class="size-full object-contain"
                  />
                </div>
                <div class="grid flex-1 text-left text-sm leading-tight">
                  <span class="truncate font-display font-bold text-[#0D1D3E]">PEMIRA</span>
                  <span class="truncate text-[11px] font-medium text-muted-foreground">Panel Panitia Fasilkom</span>
                </div>
              </Link>
            </SidebarMenuButton>
          </SidebarMenuItem>
        </SidebarMenu>
      </SidebarHeader>

      <SidebarContent>
        <SidebarGroup v-for="group in menuGroups" :key="group.label">
          <SidebarGroupLabel class="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground/80">
            {{ group.label }}
          </SidebarGroupLabel>
          <SidebarMenu>
            <SidebarMenuItem v-for="item in group.items" :key="item.name">
              <SidebarMenuButton
                as-child
                :is-active="isActive(item)"
                :tooltip="item.name"
              >
                <Link :href="item.url">
                  <component :is="item.icon" />
                  <span>{{ item.name }}</span>
                </Link>
              </SidebarMenuButton>
            </SidebarMenuItem>
          </SidebarMenu>
        </SidebarGroup>
      </SidebarContent>

      <SidebarFooter>
        <SidebarMenu>
          <SidebarMenuItem>
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <SidebarMenuButton
                  size="lg"
                  class="data-[state=open]:bg-accent data-[state=open]:text-accent-foreground"
                >
                  <Avatar class="size-8 rounded-lg">
                    <AvatarImage
                      v-if="user.avatar"
                      :src="user.avatar"
                      :alt="user.name"
                      referrerpolicy="no-referrer"
                    />
                    <AvatarFallback class="rounded-lg bg-[#0D1D3E] text-[#fce7ba] text-xs font-bold">
                      {{ user.name?.[0]?.toUpperCase() ?? "A" }}
                    </AvatarFallback>
                  </Avatar>
                  <div class="grid flex-1 text-left text-sm leading-tight">
                    <span class="truncate font-semibold">
                      {{ user.name }}
                    </span>
                    <span class="truncate text-xs text-muted-foreground">
                      {{ user.email }}
                    </span>
                  </div>
                  <ChevronsUpDown class="ml-auto size-4" />
                </SidebarMenuButton>
              </DropdownMenuTrigger>
              <DropdownMenuContent
                class="w-[--radix-dropdown-menu-trigger-width] min-w-56 rounded-lg"
                side="bottom"
                align="end"
                :side-offset="4"
              >
                <DropdownMenuLabel class="p-0 font-normal">
                  <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                    <Avatar class="size-8 rounded-lg">
                      <AvatarImage
                        v-if="user.avatar"
                        :src="user.avatar"
                        :alt="user.name"
                        referrerpolicy="no-referrer"
                      />
                      <AvatarFallback class="rounded-lg bg-[#0D1D3E] text-[#fce7ba] text-xs font-bold">
                        {{ user.name?.[0]?.toUpperCase() ?? "A" }}
                      </AvatarFallback>
                    </Avatar>
                    <div class="grid flex-1 text-left text-sm leading-tight">
                      <span class="truncate font-semibold">{{ user.name }}</span>
                      <span class="truncate text-xs text-muted-foreground">{{ user.email }}</span>
                    </div>
                  </div>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem as-child class="cursor-pointer">
                  <a :href="route('landing')">
                    <ExternalLink />
                    <span>Lihat Landing Page</span>
                  </a>
                </DropdownMenuItem>
                <DropdownMenuItem
                  class="cursor-pointer"
                  @click="router.visit(route('index'))"
                >
                  <Vote />
                  <span>Halaman Pemilih</span>
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                  class="cursor-pointer text-destructive focus:text-destructive"
                  @click="router.post(route('logout'))"
                >
                  <LogOut />
                  <span>Keluar</span>
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </SidebarMenuItem>
        </SidebarMenu>
      </SidebarFooter>
      <SidebarRail />
    </Sidebar>

    <SidebarInset class="bg-background min-w-0 overflow-x-hidden">
      <header
        class="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-2 border-b bg-background/95 backdrop-blur-sm transition-[width,height] ease-linear group-has-[[data-collapsible=icon]]/sidebar-wrapper:h-12"
      >
        <div id="header" class="flex flex-1 min-w-0 items-center gap-2 px-4 md:px-6 overflow-hidden">
          <SidebarTrigger class="-ml-1 shrink-0" />
          <Separator orientation="vertical" class="mr-1 sm:mr-2 h-4 shrink-0" />
        </div>
      </header>
      <div class="flex flex-1 min-w-0 p-4 sm:p-5 md:p-6">
        <slot />
      </div>
    </SidebarInset>
  </SidebarProvider>
</template>
