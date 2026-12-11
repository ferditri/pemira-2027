<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PEMIRA FASILKOM 2027 - Pemilihan Raya Mahasiswa</title>
  <meta
    name="description"
    content="Portal resmi Pemilihan Raya Mahasiswa (PEMIRA) Fakultas Ilmu Komputer UPN Veteran Jawa Timur. Gunakan hak suaramu secara langsung, bebas, rahasia, jujur, dan adil." />
  <meta property="og:type" content="website" />
  <meta property="og:title" content="PEMIRA FASILKOM 2027 - Pemilihan Raya Mahasiswa" />
  <meta
    property="og:description"
    content="Portal resmi Pemilihan Raya Mahasiswa (PEMIRA) Fakultas Ilmu Komputer UPN Veteran Jawa Timur. Cek kandidat dan gunakan hak suaramu." />
  <meta property="og:image" content="{{ asset('assets/images/nav_logo_transparent.png') }}" />
  <link rel="icon" type="image/png" href="{{ asset('assets/images/nav_logo_transparent.png') }}" />

  <!-- Fonts: Switzer (UI & Body) x Cinzel Decorative (Royal Display) -->
  <link rel="preconnect" href="https://api.fontshare.com" crossorigin />
  <link href="https://api.fontshare.com/v2/css?f[]=switzer@400,500,600,700&display=swap" rel="stylesheet" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&display=swap"
    rel="stylesheet" />

  <!-- Tailwind CSS (bundled via Vite) -->
  @vite(['resources/css/app.css'])
  <link href="{{ asset('assets/css/landing.css') }}?v={{ filemtime(public_path('assets/css/landing.css')) }}" rel="stylesheet" />
</head>

<body class="bg-[#071124] text-slate-100 overflow-x-hidden font-switzer">

  <!-- ================= FLOATING NAVBAR ================= -->
  <nav id="main-navbar" class="navbar-floating" aria-label="Navigasi utama">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
      <div class="flex items-center justify-between h-14 md:h-16 gap-3 lg:gap-6">

        <!-- Brand Logo -->
        <a href="#hero" class="flex items-center gap-2.5 group shrink-0">
          <img
            src="{{ asset('assets/images/nav_logo_transparent.png') }}"
            alt="Logo PEMIRA"
            class="h-8 md:h-10 w-auto drop-shadow-[0_2px_8px_rgba(223,158,56,0.45)] group-hover:scale-105 transition-transform duration-200" />
          <div class="flex flex-col leading-none">
            <span class="font-cinzel font-bold text-sm md:text-base text-amber-200 tracking-wider">PEMIRA</span>
            <span class="font-switzer font-semibold text-[10px] md:text-[11px] text-amber-400/85 tracking-[0.2em] mt-0.5">FASILKOM</span>
          </div>
        </a>

        <!-- Desktop Menu Navigation -->
        <div class="hidden md:flex items-center gap-1 lg:gap-2">
          <a href="#hero" class="nav-link">Beranda</a>
          <a href="#tentang" class="nav-link">Tentang</a>
          <a href="#kandidat" class="nav-link">Kandidat</a>
          <a href="#voting" class="nav-link">Cara Memilih</a>
          <a href="#jadwal" class="nav-link">Jadwal</a>
        </div>

        <!-- Action Button -->
        <div class="hidden md:flex items-center shrink-0">
          @auth
          <a href="{{ route('index') }}" class="btn-gold px-5 py-2 text-xs uppercase">
            <span>Masuk ke Voting</span>
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
            </svg>
          </a>
          @else
          <a href="{{ route('login') }}" class="btn-gold px-5 py-2 text-xs uppercase">
            <span>Memilih</span>
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
            </svg>
          </a>
          @endauth
        </div>

        <!-- Mobile Hamburger Toggle (Lucide Menu / X) -->
        <div class="md:hidden flex items-center">
          <button id="mobile-menu-btn" type="button" class="text-amber-200 hover:text-white p-2 rounded-lg hover:bg-white/10 transition-colors focus:outline-none" aria-label="Toggle Menu" aria-expanded="false">
            <svg id="hamburger-icon" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="4" x2="20" y1="12" y2="12" />
              <line x1="4" x2="20" y1="6" y2="6" />
              <line x1="4" x2="20" y1="18" y2="18" />
            </svg>
            <svg id="close-icon" class="hidden h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 6 6 18" />
              <path d="m6 6 12 12" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Dropdown Floating Panel -->
    <div id="mobile-menu" class="hidden md:hidden mobile-floating-drawer px-5 pt-2 pb-5 space-y-1">
      <a href="#hero" class="mobile-nav-link flex items-center min-h-[44px] py-2 border-b border-amber-500/15 text-slate-100 font-switzer font-medium text-sm hover:text-amber-300">Beranda</a>
      <a href="#tentang" class="mobile-nav-link flex items-center min-h-[44px] py-2 border-b border-amber-500/15 text-slate-100 font-switzer font-medium text-sm hover:text-amber-300">Tentang</a>
      <a href="#kandidat" class="mobile-nav-link flex items-center min-h-[44px] py-2 border-b border-amber-500/15 text-slate-100 font-switzer font-medium text-sm hover:text-amber-300">Kandidat</a>
      <a href="#voting" class="mobile-nav-link flex items-center min-h-[44px] py-2 border-b border-amber-500/15 text-slate-100 font-switzer font-medium text-sm hover:text-amber-300">Cara Memilih</a>
      <a href="#jadwal" class="mobile-nav-link flex items-center min-h-[44px] py-2 text-slate-100 font-switzer font-medium text-sm hover:text-amber-300">Jadwal</a>
      <div class="pt-3">
        @auth
        <a href="{{ route('index') }}" class="btn-gold w-full py-3 text-center text-xs uppercase">
          <span>Masuk ke Voting</span>
        </a>
        @else
        <a href="{{ route('login') }}" class="btn-gold w-full py-3 text-center text-xs uppercase">
          <span>Memilih</span>
        </a>
        @endauth
      </div>
    </div>
  </nav>

  <!-- ================= HERO SECTION + COUNTDOWN ================= -->
  <header id="hero" class="relative bg-[#071124]">
    <div class="hero-layered-container">
      <!-- Responsive hero artwork -->
      <picture>
        <source
          media="(max-width: 767px)"
          srcset="{{ asset('assets/images/me/bg-mobile-hero.png') }}?v=1" />
        <img
          src="{{ asset('assets/images/me/bg-hero-section.webp') }}?v=2"
          alt="Kastil PEMIRA FASILKOM 2027"
          decoding="async"
          fetchpriority="high"
          class="hero-bg-img" />
      </picture>

      <!-- Interactive Layered Content -->
      <div class="hero-layered-overlay">
        <img
          src="{{ asset('assets/images/me/teks-pemira-hero-trimmed.webp') }}"
          alt="PEMIRA FASILKOM 2027"
          class="hero-title-graphic" />
        <p class="hero-tagline-text">
          Satu suara menentukan arah kepemimpinan mahasiswa Fakultas Ilmu Komputer UPN Veteran Jawa Timur.
        </p>

        <div class="flex flex-col sm:flex-row flex-wrap items-center justify-center gap-3 sm:gap-4 w-full max-w-[280px] sm:max-w-none mx-auto">
          @auth
          <a href="{{ route('index') }}" class="btn-gold w-full sm:w-auto px-7 py-3 text-xs md:text-sm uppercase shadow-2xl">
            <span>Masuk ke Voting</span>
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
            </svg>
          </a>
          @else
          <a href="{{ route('login') }}" class="btn-gold w-full sm:w-auto px-7 py-3 text-xs md:text-sm uppercase shadow-2xl">
            <span>Mulai Memilih</span>
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
            </svg>
          </a>
          @endauth
          <a href="#kandidat" class="btn-royal-blue w-full sm:w-auto px-7 py-3 text-xs md:text-sm uppercase shadow-2xl">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            <span>Lihat Kandidat</span>
          </a>
        </div>

        <!-- Live Countdown Banner -->
        <div id="pemira-countdown" class="countdown-shell mt-5 sm:mt-6 px-4 py-3 sm:px-6 sm:py-3.5 inline-flex flex-col sm:flex-row items-center gap-3 sm:gap-5 text-left">
          <div class="flex items-center gap-2 text-amber-200">
            <span id="countdown-live-dot" class="hidden size-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
            <svg id="countdown-clock-icon" class="w-4 h-4 text-amber-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10" />
              <polyline points="12 6 12 12 16 14" />
            </svg>
            <span id="countdown-label-text" class="text-xs font-semibold tracking-wide text-amber-100">
              {{ $countdown['isVotingOpen'] ?? false ? 'Pemungutan Suara Sedang Berlangsung' : ($countdown['label'] ?? 'Pemungutan Suara Dimulai Dalam') }}
            </span>
          </div>
          <div class="flex items-center gap-2 tabular-nums">
            <div class="countdown-unit-box px-2.5 py-1.5 text-center">
              <div id="cd-days" class="text-base sm:text-xl font-bold text-amber-200 leading-none">00</div>
              <div class="text-[10px] font-medium text-amber-100/70 mt-1 uppercase tracking-wider">Hari</div>
            </div>
            <div class="countdown-unit-box px-2.5 py-1.5 text-center">
              <div id="cd-hours" class="text-base sm:text-xl font-bold text-amber-200 leading-none">00</div>
              <div class="text-[10px] font-medium text-amber-100/70 mt-1 uppercase tracking-wider">Jam</div>
            </div>
            <div class="countdown-unit-box px-2.5 py-1.5 text-center">
              <div id="cd-minutes" class="text-base sm:text-xl font-bold text-amber-200 leading-none">00</div>
              <div class="text-[10px] font-medium text-amber-100/70 mt-1 uppercase tracking-wider">Menit</div>
            </div>
            <div class="countdown-unit-box px-2.5 py-1.5 text-center">
              <div id="cd-seconds" class="text-base sm:text-xl font-bold text-amber-200 leading-none">00</div>
              <div class="text-[10px] font-medium text-amber-100/70 mt-1 uppercase tracking-wider">Detik</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- ================= SECTION: TENTANG PEMIRA (EDITORIAL 2-KOLOM) ================= -->
  <section id="tentang" class="section-parchment pt-12 pb-16 md:pt-20 md:pb-24 px-4 sm:px-6 lg:px-8">

    <!-- Sparkle stars -->
    <svg class="sparkle-star top-10 left-4 md:top-16 md:left-12 w-5 h-5 md:w-7 md:h-7 text-amber-600/45" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M12 0 C12 6 6 12 0 12 C6 12 12 18 12 24 C12 18 18 12 24 12 C18 12 12 6 12 0 Z" />
    </svg>
    <svg class="sparkle-star bottom-8 right-4 md:top-48 md:right-16 w-5 h-5 md:w-8 md:h-8 text-amber-600/45" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M12 0 C12 6 6 12 0 12 C6 12 12 18 12 24 C12 18 18 12 24 12 C18 12 12 6 12 0 Z" />
    </svg>

    <div class="max-w-5xl mx-auto">
      <h2 class="section-heading-dark mb-10 md:mb-14" data-reveal-words>
        Tentang PEMIRA 2027
      </h2>

      <div class="tentang-editorial-grid grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        <div class="lg:col-span-7 space-y-4 text-left">
          <p class="font-cinzel font-bold text-lg sm:text-xl text-[#0d1b38] leading-snug">
            Pesta demokrasi mahasiswa untuk memilih pemimpin eksekutif dan legislatif Fakultas Ilmu Komputer.
          </p>
          <p class="text-sm sm:text-base leading-relaxed text-[#463621] max-w-[62ch]">
            PEMIRA FASILKOM 2027 diselenggarakan bagi seluruh sivitas akademika aktif Fakultas Ilmu Komputer UPN Veteran Jawa Timur. Melalui sistem pemungutan suara elektronik yang terverifikasi, setiap mahasiswa memiliki kesempatan setara untuk mengenal visi, misi, serta menentukan calon Ketua dan Wakil Ketua BEM maupun anggota BLM periode mendatang.
          </p>
        </div>

        <div class="lg:col-span-5 border-y border-amber-900/20 divide-y divide-amber-900/20 text-left">
          <div class="py-4 flex items-start gap-3.5">
            <div class="size-9 rounded-lg bg-[#0d1b38] text-amber-200 flex items-center justify-center shrink-0 mt-0.5">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                <path d="m9 12 2 2 4-4" />
              </svg>
            </div>
            <div>
              <h3 class="font-bold text-sm text-[#0d1b38]">Luber dan Jurdil</h3>
              <p class="text-xs text-[#4f3d26] leading-relaxed mt-0.5">Pilihan suara mahasiswa tercatat rahasia dan tidak ditampilkan secara individual di panel panitia.</p>
            </div>
          </div>

          <div class="py-4 flex items-start gap-3.5">
            <div class="size-9 rounded-lg bg-[#0d1b38] text-amber-200 flex items-center justify-center shrink-0 mt-0.5">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 10h2" />
                <path d="M16 14h2" />
                <path d="M6.17 15a3 3 0 0 1 5.66 0" />
                <circle cx="9" cy="11" r="2" />
                <rect x="2" y="5" width="20" height="14" rx="2" />
              </svg>
            </div>
            <div>
              <h3 class="font-bold text-sm text-[#0d1b38]">Verifikasi KTM Terpadu</h3>
              <p class="text-xs text-[#4f3d26] leading-relaxed mt-0.5">Login wajib email resmi mahasiswa, dicocokkan dengan daftar pemilih aktif serta foto KTM.</p>
            </div>
          </div>

          <div class="py-4 flex items-start gap-3.5">
            <div class="size-9 rounded-lg bg-[#0d1b38] text-amber-200 flex items-center justify-center shrink-0 mt-0.5">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3v18h18" />
                <path d="M18 17V9" />
                <path d="M13 17V5" />
                <path d="M8 17v-3" />
              </svg>
            </div>
            <div>
              <h3 class="font-bold text-sm text-[#0d1b38]">Rekapitulasi Akuntabel</h3>
              <p class="text-xs text-[#4f3d26] leading-relaxed mt-0.5">Penghitungan suara sah teraudit setelah seluruh sesi pemungutan suara ditutup resmi.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= SECTION: CALON KETUA & WAKIL BEM + CALON BLM ================= -->
  <section id="kandidat" class="section-parchment pt-6 pb-20 md:pt-10 md:pb-32 px-3 sm:px-6 lg:px-8">
    <div class="max-w-6xl mx-auto candidate-frame-box">

      <!-- Golden L-Bracket Ornaments (4 Corners) -->
      <svg class="corner-ornament corner-tl text-amber-700/60" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true">
        <path d="M15,90 L15,15 L90,15" stroke-width="2.5" />
        <path d="M25,85 L25,25 L85,25" stroke-width="1.5" />
        <circle cx="15" cy="15" r="4" fill="currentColor" />
      </svg>
      <svg class="corner-ornament corner-tr text-amber-700/60" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true">
        <path d="M15,90 L15,15 L90,15" stroke-width="2.5" />
        <path d="M25,85 L25,25 L85,25" stroke-width="1.5" />
        <circle cx="15" cy="15" r="4" fill="currentColor" />
      </svg>
      <svg class="corner-ornament corner-bl text-amber-700/60" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true">
        <path d="M15,90 L15,15 L90,15" stroke-width="2.5" />
        <path d="M25,85 L25,25 L85,25" stroke-width="1.5" />
        <circle cx="15" cy="15" r="4" fill="currentColor" />
      </svg>
      <svg class="corner-ornament corner-br text-amber-700/60" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true">
        <path d="M15,90 L15,15 L90,15" stroke-width="2.5" />
        <path d="M25,85 L25,25 L85,25" stroke-width="1.5" />
        <circle cx="15" cy="15" r="4" fill="currentColor" />
      </svg>

      <h2 class="section-heading-dark mb-10 md:mb-14" data-reveal-words>
        Calon Ketua dan Wakil BEM
      </h2>

      <!-- Candidate Cards Grid (Dynamic from Admin -> Kandidat Landing) -->
      <div class="motion-card-grid flex flex-wrap justify-center gap-8 md:gap-12 mx-auto">
        @forelse (($bemCandidates ?? collect()) as $item)
        <div class="blm-card motion-card w-full max-w-[280px] min-h-[390px] flex flex-col items-center">
          <div class="w-32 h-32 mx-auto mb-4 mt-3 rounded-full overflow-hidden border-2 border-amber-600/60 shadow-md bg-amber-100 flex items-center justify-center relative shrink-0">
            @if ($item->photo)
            <img
              src="{{ $item->photo }}"
              alt="{{ $item->name }}"
              loading="lazy"
              decoding="async"
              class="w-full h-full object-cover"
              onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';" />
            @endif
            <div class="w-full h-full {{ $item->photo ? 'hidden' : 'flex' }} items-center justify-center bg-amber-900/10 text-amber-950 font-cinzel font-bold text-3xl select-none">
              {{ strtoupper(substr(trim($item->name), 0, 1)) }}
            </div>
          </div>
          <div class="space-y-2 px-1">
            <span class="inline-block rounded-full bg-[#5c1624]/10 border border-[#5c1624]/20 px-3 py-0.5 text-[11px] font-bold text-[#5c1624] uppercase tracking-wider">
              {{ $item->role_label }}
            </span>
            <h3 class="font-bold text-[#0d1b38] text-base leading-snug">
              {{ $item->name }}
            </h3>
          </div>
          <button
            type="button"
            onclick="openCandidateModal('bem-{{ $item->id }}')"
            class="btn-crimson mt-auto mb-4 px-5 py-2.5 text-xs uppercase">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
              <path d="M14 2v4a2 2 0 0 0 2 2h4" />
              <path d="M10 9H8" />
              <path d="M16 13H8" />
              <path d="M16 17H8" />
            </svg>
            <span>Visi &amp; Misi</span>
          </button>
        </div>
        @empty
        <p class="w-full text-center text-sm text-amber-950/75 font-medium">
          Belum ada data calon Ketua &amp; Wakil BEM.
        </p>
        @endforelse
      </div>
    </div>

    <!-- ================= CALON BLM ================= -->
    <div class="max-w-6xl mx-auto candidate-frame-box mt-12">

      <svg class="corner-ornament corner-tl text-amber-700/60" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true">
        <path d="M15,90 L15,15 L90,15" stroke-width="2.5" />
        <path d="M25,85 L25,25 L85,25" stroke-width="1.5" />
        <circle cx="15" cy="15" r="4" fill="currentColor" />
      </svg>
      <svg class="corner-ornament corner-tr text-amber-700/60" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true">
        <path d="M15,90 L15,15 L90,15" stroke-width="2.5" />
        <path d="M25,85 L25,25 L85,25" stroke-width="1.5" />
        <circle cx="15" cy="15" r="4" fill="currentColor" />
      </svg>
      <svg class="corner-ornament corner-bl text-amber-700/60" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true">
        <path d="M15,90 L15,15 L90,15" stroke-width="2.5" />
        <path d="M25,85 L25,25 L85,25" stroke-width="1.5" />
        <circle cx="15" cy="15" r="4" fill="currentColor" />
      </svg>
      <svg class="corner-ornament corner-br text-amber-700/60" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true">
        <path d="M15,90 L15,15 L90,15" stroke-width="2.5" />
        <path d="M25,85 L25,25 L85,25" stroke-width="1.5" />
        <circle cx="15" cy="15" r="4" fill="currentColor" />
      </svg>

      <h2 class="section-heading-dark mb-10 md:mb-14" data-reveal-words>
        Calon BLM
      </h2>

      <!-- Calon BLM Cards (Dynamic from Admin -> Kandidat Landing) -->
      <div class="motion-card-grid flex flex-wrap justify-center gap-8 md:gap-12 mx-auto">
        @forelse (($blmCandidates ?? collect()) as $item)
        <div class="blm-card motion-card w-full max-w-[280px] min-h-[390px] flex flex-col items-center">
          <div class="w-32 h-32 mx-auto mb-4 mt-3 rounded-full overflow-hidden border-2 border-amber-600/60 shadow-md bg-amber-100 flex items-center justify-center relative shrink-0">
            @if ($item->photo)
            <img
              src="{{ $item->photo }}"
              alt="{{ $item->name }}"
              loading="lazy"
              decoding="async"
              class="w-full h-full object-cover"
              onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';" />
            @endif
            <div class="w-full h-full {{ $item->photo ? 'hidden' : 'flex' }} items-center justify-center bg-amber-900/10 text-amber-950 font-cinzel font-bold text-3xl select-none">
              {{ strtoupper(substr(trim($item->name), 0, 1)) }}
            </div>
          </div>
          <div class="space-y-2 px-1">
            <span class="inline-block rounded-full bg-[#5c1624]/10 border border-[#5c1624]/20 px-3 py-0.5 text-[11px] font-bold text-[#5c1624] uppercase tracking-wider">
              {{ $item->role_label }}
            </span>
            <h3 class="font-bold text-[#0d1b38] text-base leading-snug">
              {{ $item->name }}
            </h3>
          </div>
          <button
            type="button"
            onclick="openCandidateModal('blm-{{ $item->id }}')"
            class="btn-crimson mt-auto mb-4 px-5 py-2.5 text-xs uppercase">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
              <path d="M14 2v4a2 2 0 0 0 2 2h4" />
              <path d="M10 9H8" />
              <path d="M16 13H8" />
              <path d="M16 17H8" />
            </svg>
            <span>Visi &amp; Misi</span>
          </button>
        </div>
        @empty
        <p class="w-full text-center text-sm text-amber-950/75 font-medium">
          Belum ada data calon BLM.
        </p>
        @endforelse
      </div>
    </div>
  </section>

  <!-- ================= SECTION: TUTORIAL VOTING ================= -->
  <section id="voting" class="section-tutorial">
    <div class="max-w-5xl mx-auto px-4 text-center">

      <h2 class="font-cinzel text-2xl sm:text-3xl md:text-5xl font-bold text-amber-100 tracking-wide mb-3" data-reveal-words>
        Tutorial Voting
      </h2>
      <p class="text-amber-100/80 font-switzer text-sm sm:text-base max-w-xl mx-auto mb-8 md:mb-12">
        Panduan langkah demi langkah verifikasi KTM dan pemungutan suara elektronik.
      </p>

      <!-- Ornate Golden Video Frame Container -->
      <div class="video-ornate-container">
        <div class="relative w-full aspect-video group">

          <!-- Video Thumbnail strictly fitted inside the golden frame inner window -->
          <div class="video-inner-window">
            <img
              src="{{ asset('assets/images/me/thumbnail_yt.png') }}"
              alt="Thumbnail Tutorial Voting"
              loading="lazy"
              decoding="async"
              class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
          </div>

          <!-- Carved Golden Picture Frame Overlay -->
          <img
            src="{{ asset('assets/images/me/kotak-tutorialvoting.webp') }}"
            alt="Bingkai Emas Ornamen"
            loading="lazy"
            decoding="async"
            class="absolute inset-0 w-full h-full object-fill pointer-events-none z-10" />
        </div>

        <div class="mt-5 sm:mt-0 sm:absolute sm:-bottom-6 sm:inset-x-0 z-20 flex items-center justify-center">
          <button
            type="button"
            onclick="openVideoModal()"
            class="btn-gold px-8 py-3 text-xs sm:text-sm uppercase rounded-full shadow-2xl">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true">
              <polygon points="6 3 20 12 6 21 6 3" />
            </svg>
            <span>Tonton Video Panduan</span>
          </button>
        </div>
      </div>

    </div>
  </section>

  <!-- ================= SECTION: JADWAL PELAKSANAAN ================= -->
  <section id="jadwal" class="relative bg-[#0d1c3f] overflow-hidden">

    <!-- Desktop Timeline Display -->
    <div class="hidden md:block timeline-layered-container">
      <img
        src="{{ asset('assets/images/me/bg-jadwalpelaksanaan.webp') }}?v=3"
        alt="Latar Jadwal Pelaksanaan"
        loading="lazy"
        decoding="async"
        class="timeline-bg-img" />

      <div class="timeline-overlay-content">
        <h2 class="font-cinzel text-3xl lg:text-4xl font-bold text-white tracking-wide drop-shadow-[0_2px_10px_rgba(0,0,0,0.8)] mb-10" data-reveal-words>
          Jadwal Pelaksanaan
        </h2>

        <!-- Horizontal Timeline Line + 4 Cards Grid -->
        <div class="relative w-full max-w-5xl mx-auto">
          <div class="absolute top-6 left-[10%] right-[10%] h-[2px] bg-gradient-to-r from-transparent via-amber-200/80 to-transparent z-0"></div>

          <div class="motion-card-grid grid grid-cols-4 gap-5 lg:gap-6 relative z-10">
            <!-- Tahap 1 -->
            <div class="flex flex-col items-center">
              <div class="timeline-badge-circle mb-5">I</div>
              <div class="timeline-scroll-card motion-card w-full h-full">
                <span class="font-bold text-amber-900 text-xs tracking-wider uppercase block mb-1">Tahap 1</span>
                <h4 class="font-bold text-[#5c1624] text-sm mb-2 leading-snug">Pendaftaran &amp; Berkas</h4>
                <p class="text-xs text-[#4a3720] leading-relaxed">
                  Sosialisasi pemilu, pendaftaran calon ketua dan wakil BEM, serta verifikasi berkas calon anggota BLM.
                </p>
              </div>
            </div>

            <!-- Tahap 2 -->
            <div class="flex flex-col items-center">
              <div class="timeline-badge-circle mb-5">II</div>
              <div class="timeline-scroll-card motion-card w-full h-full">
                <span class="font-bold text-amber-900 text-xs tracking-wider uppercase block mb-1">Tahap 2</span>
                <h4 class="font-bold text-[#5c1624] text-sm mb-2 leading-snug">Uji Kelayakan</h4>
                <p class="text-xs text-[#4a3720] leading-relaxed">
                  Pemeriksaan berkas, uji kelayakan, wawancara panelis independen, dan pengundian nomor urut.
                </p>
              </div>
            </div>

            <!-- Tahap 3 -->
            <div class="flex flex-col items-center">
              <div class="timeline-badge-circle mb-5">III</div>
              <div class="timeline-scroll-card motion-card w-full h-full">
                <span class="font-bold text-amber-900 text-xs tracking-wider uppercase block mb-1">Tahap 3</span>
                <h4 class="font-bold text-[#5c1624] text-sm mb-2 leading-snug">Masa Kampanye</h4>
                <p class="text-xs text-[#4a3720] leading-relaxed">
                  Penyampaian visi &amp; misi, pameran program kerja, uji publik, dan debat terbuka kandidat.
                </p>
              </div>
            </div>

            <!-- Tahap 4 -->
            <div class="flex flex-col items-center">
              <div class="timeline-badge-circle mb-5">IV</div>
              <div class="timeline-scroll-card motion-card w-full h-full">
                <span class="font-bold text-amber-900 text-xs tracking-wider uppercase block mb-1">Tahap 4</span>
                <h4 class="font-bold text-[#5c1624] text-sm mb-2 leading-snug">Pemungutan Suara</h4>
                <p class="text-xs text-[#4a3720] leading-relaxed">
                  Pelaksanaan E-Voting serentak sivitas akademika Fasilkom dan pengumuman rekapitulasi suara.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile Timeline Display -->
    <div class="md:hidden pt-12 pb-10 px-4 text-center">
      <h2 class="font-cinzel text-2xl font-bold text-amber-100 tracking-wide mb-6" data-reveal-words>
        Jadwal Pelaksanaan
      </h2>
      <div class="motion-card-grid space-y-4 max-w-sm mx-auto">
        <div class="timeline-scroll-card motion-card">
          <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-amber-400 text-slate-900 font-cinzel font-bold text-sm mb-2">I</span>
          <h4 class="font-bold text-[#5c1624] text-base mb-1">Tahap 1: Pendaftaran &amp; Berkas</h4>
          <p class="text-xs text-[#4a3720]">Sosialisasi dan pendaftaran calon ketua &amp; wakil BEM serta anggota BLM.</p>
        </div>
        <div class="timeline-scroll-card motion-card">
          <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-amber-400 text-slate-900 font-cinzel font-bold text-sm mb-2">II</span>
          <h4 class="font-bold text-[#5c1624] text-base mb-1">Tahap 2: Uji Kelayakan</h4>
          <p class="text-xs text-[#4a3720]">Verifikasi berkas, uji kelayakan, dan penetapan nomor urut calon.</p>
        </div>
        <div class="timeline-scroll-card motion-card">
          <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-amber-400 text-slate-900 font-cinzel font-bold text-sm mb-2">III</span>
          <h4 class="font-bold text-[#5c1624] text-base mb-1">Tahap 3: Masa Kampanye</h4>
          <p class="text-xs text-[#4a3720]">Penyampaian visi &amp; misi, pameran program, dan debat kandidat.</p>
        </div>
        <div class="timeline-scroll-card motion-card">
          <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-amber-400 text-slate-900 font-cinzel font-bold text-sm mb-2">IV</span>
          <h4 class="font-bold text-[#5c1624] text-base mb-1">Tahap 4: Pemungutan Suara</h4>
          <p class="text-xs text-[#4a3720]">E-Voting serentak sivitas akademika Fasilkom dan pengumuman hasil sah.</p>
        </div>
      </div>
    </div>

  </section>

  <!-- ================= FOOTER ================= -->
  <footer class="footer-royal">

    <div class="max-w-4xl mx-auto px-4 pb-2">
      <div class="flex justify-center">
        <img
          src="{{ asset('assets/images/me/teks-pemira-footer-trimmed.webp') }}"
          alt="PEMIRA FASILKOM 2027"
          class="h-20 md:h-24 lg:h-28 w-auto drop-shadow-[0_4px_18px_rgba(223,158,56,0.6)]" />
      </div>
    </div>

    <div class="footer-rectangle-panel">
      <div class="max-w-4xl mx-auto">

        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2.5 md:gap-10 mb-5">
          <a href="#tentang" class="footer-link uppercase">Tentang</a>
          <a href="#kandidat" class="footer-link uppercase">Kandidat</a>
          <a href="#voting" class="footer-link uppercase">Tutorial</a>
          <a href="#jadwal" class="footer-link uppercase">Jadwal</a>
          <a href="{{ route('privacy-policy') }}" class="footer-link uppercase">Privacy Policy</a>
        </div>

        <!-- Social Icons (Lucide strokes) -->
        <div class="flex justify-center gap-4 mb-5">
          <a
            href="{{ config('pemira.instagram_url') }}"
            target="_blank"
            rel="noopener noreferrer"
            class="social-circle-btn"
            aria-label="Instagram PEMIRA Fasilkom">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
              <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
              <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
            </svg>
          </a>
          <a
            href="{{ config('pemira.youtube_url') }}"
            target="_blank"
            rel="noopener noreferrer"
            class="social-circle-btn"
            aria-label="YouTube PEMIRA Fasilkom">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17" />
              <path d="m10 15 5-3-5-3v6Z" />
            </svg>
          </a>
        </div>

        <p class="text-xs text-amber-200/60 font-switzer">
          &copy; 2026 PEMIRA Fasilkom 2027. Hak cipta dilindungi.
        </p>

      </div>
    </div>
  </footer>

  <!-- ================= MODAL: VISI & MISI ================= -->
  <div id="candidate-modal" class="royal-modal-backdrop" data-lenis-prevent onclick="closeCandidateModal(event)">
    <div class="royal-modal-content" onclick="event.stopPropagation()">
      <div class="royal-modal-topbar">
        <button type="button" class="royal-modal-close" onclick="closeCandidateModal()" aria-label="Tutup modal kandidat">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
          </svg>
        </button>
      </div>
      <div id="modal-body" data-lenis-prevent></div>
    </div>
  </div>

  <!-- ================= MODAL: TUTORIAL VIDEO ================= -->
  <div id="video-modal" class="royal-modal-backdrop" data-lenis-prevent onclick="closeVideoModal(event)">
    <div class="relative w-full max-w-4xl bg-black rounded-xl overflow-hidden shadow-2xl p-2" onclick="event.stopPropagation()">
      <button type="button" class="royal-modal-close !top-3 !right-3 z-30" onclick="closeVideoModal()" aria-label="Tutup modal video">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M18 6 6 18" />
          <path d="m6 6 12 12" />
        </svg>
      </button>
      <div class="relative w-full aspect-video">
        <iframe
          id="youtube-player"
          class="w-full h-full rounded-lg"
          src=""
          title="Tutorial Voting Pemira"
          frameborder="0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen></iframe>
      </div>
    </div>
  </div>

  <!-- ================= JAVASCRIPT ================= -->
  @php
  $landingCandidatesMap = collect($bemCandidates ?? [])
  ->merge($blmCandidates ?? [])
  ->mapWithKeys(function ($item) {
  return [
  $item->section . '-' . $item->id => [
  'title' => $item->role_label,
  'name' => $item->name,
  'image' => $item->photo ?: '/assets/images/nav_logo_transparent.png',
  'visi' => $item->vision,
  'misi' => is_array($item->mission) ? $item->mission : [],
  ],
  ];
  });
  @endphp
  <script>
    window.__LANDING_CANDIDATES__ = @json($landingCandidatesMap);
    window.__PEMIRA_TUTORIAL_VIDEO_ID__ = @json(config('pemira.tutorial_video_id', '_Zpm7Rbca1A'));
    window.__PEMIRA_COUNTDOWN__ = @json($countdown ?? []);
  </script>
  <script src="{{ asset('assets/js/landing.js') }}"></script>
  @vite(['resources/js/landing-motion.ts'])
</body>

</html>
