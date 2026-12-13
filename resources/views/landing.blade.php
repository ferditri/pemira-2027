<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PEMIRA FASILKOM 2027 - Pemilihan Umum Raya Mahasiswa</title>
  <meta
    name="description"
    content="Portal resmi pemungutan suara digital PEMIRA FASILKOM UPN Veteran Jawa Timur untuk memilih Ketua dan Wakil Ketua BEM serta Anggota BLM periode 2027/2028." />
  <meta property="og:type" content="website" />
  <meta property="og:title" content="PEMIRA FASILKOM 2027 - Pemilihan Umum Raya Mahasiswa" />
  <meta
    property="og:description"
    content="Portal resmi Pemilihan Umum Raya Mahasiswa (PEMIRA) Fakultas Ilmu Komputer UPN Veteran Jawa Timur. Cek kandidat dan gunakan hak suaramu." />
  <meta property="og:image" content="{{ asset('assets/images/landing/logo.webp') }}" />
  <link rel="icon" type="image/webp" href="{{ asset('assets/images/landing/logo.webp') }}" />

  <!-- Fonts: Switzer (UI & Body) x Cinzel Decorative (Royal Display) + My Soul (Gold Initial "P") -->
  <link rel="preconnect" href="https://api.fontshare.com" crossorigin />
  <link href="https://api.fontshare.com/v2/css?f[]=switzer@400,500,600,700&display=swap" rel="stylesheet" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=My+Soul&display=swap"
    rel="stylesheet" />

  <!-- Tailwind CSS (bundled via Vite) + Landing Styles -->
  @vite(['resources/css/app.css'])
<script>
  if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('pm-motion');
    setTimeout(function () { document.documentElement.classList.remove('pm-motion'); }, 4000);
  }
</script>

  <link href="{{ asset('assets/css/landing.css') }}?v={{ filemtime(public_path('assets/css/landing.css')) }}" rel="stylesheet" />
</head>

<body class="pm selection:bg-amber-500 selection:text-slate-900">

  @php
    $endsAt = config('pemira.voting_deadline')
      ? \Illuminate\Support\Carbon::parse(config('pemira.voting_deadline'), 'Asia/Jakarta')
      : null;
    $votingOpen = $endsAt && now()->lt($endsAt);
    $endsLabel = config('pemira.voting_deadline_label')
      ?: ($endsAt ? $endsAt->copy()->locale('id')->translatedFormat('l, j F \p\u\k\u\l H.i') . ' WIB' : null);
    $endsShort = $endsAt
      ? $endsAt->copy()->locale('id')->translatedFormat('l, j F · H.i') . ' WIB'
      : null;

    $startsAt = config('pemira.voting_start')
      ? \Illuminate\Support\Carbon::parse(config('pemira.voting_start'), 'Asia/Jakarta')
      : null;
    $notOpenYet = $startsAt && now()->lt($startsAt);
    $startsLabel = $startsAt
      ? $startsAt->copy()->locale('id')->translatedFormat('l, j F \p\u\k\u\l H.i') . ' WIB'
      : null;

    $img = fn (string $file) => asset('assets/images/landing/' . $file);

    $steps = [
      ['I', 'Masuk dengan SSO', 'Gunakan akun @student.upnjatim.ac.id.'],
      ['II', 'Verifikasi KTM', 'Pastikan KTM asli dan terdaftar di DPT.'],
      ['III', 'Pilih kandidat', 'Tentukan Ketua & Wakil BEM serta anggota BLM.'],
      ['IV', 'Konfirmasi', 'Periksa pilihanmu, lalu kirim suara.'],
    ];

    // [nomor, judul, teks tanggal, deskripsi, tanggal mulai, tanggal selesai]
    $stages = [
      ['I', 'Pendaftaran Calon', '19 November - 11 Desember 2026', 'Pendaftaran calon dan verifikasi berkas persyaratan.', '2026-11-19', '2026-12-11'],
      ['II', 'Technical Meeting', '12 Desember 2026', 'Pertemuan teknis bersama para calon.', '2026-12-12', '2026-12-12'],
      ['III', 'Kampanye', '13 - 15 Desember 2026', 'Calon memaparkan visi dan misi kepada seluruh mahasiswa.', '2026-12-13', '2026-12-15'],
      ['IV', 'Masa Tenang', '16 Desember 2026', 'Seluruh kegiatan kampanye dihentikan.', '2026-12-16', '2026-12-16'],
      ['V', 'Uji Publik', '17 Desember 2026', 'Calon diuji secara terbuka di hadapan mahasiswa.', '2026-12-17', '2026-12-17'],
      ['VI', 'Pemungutan Suara', '17 - 18 Desember 2026', 'Bilik suara digital terbuka bagi pemilih terdaftar DPT.', '2026-12-17', '2026-12-18'],
      ['VII', 'Rekapitulasi', '19 Desember 2026', 'Penghitungan dan rekapitulasi hasil suara.', '2026-12-19', '2026-12-19'],
    ];

    // Kartu yang tampil di tengah: tahap pertama yang belum lewat
    $today = now('Asia/Jakarta')->toDateString();
    $activeStage = count($stages) - 1;
    foreach ($stages as $i => $stage) {
      if ($today <= $stage[5]) { $activeStage = $i; break; }
    }
    // Saat masa pemungutan suara, utamakan kartu Pemungutan Suara
    if ($today >= $stages[5][4] && $today <= $stages[5][5]) { $activeStage = 5; }

    $sparkles = [
      [12, 30], [26, 62], [40, 22], [66, 28], [80, 58], [90, 34],
    ];
    $waLink = 'https://wa.me/' . config('pemira.support_whatsapp');
  @endphp

  <!-- ================= NAVBAR ================= -->
  <nav id="main-navbar" class="pm-nav" aria-label="Navigasi utama">
    <a href="#hero" class="pm-brand" aria-label="PEMIRA 2027">
      <img src="{{ $img('logo.webp') }}" alt="" width="40" height="42" decoding="async" fetchpriority="high" />
      <span class="pm-brand__word">
        <span class="pm-brand__script">P</span><span class="pm-brand__emira">emira</span><span class="pm-brand__year">2027</span>
      </span>
    </a>

    <div class="pm-nav__links">
      <a href="#kandidat">Kandidat</a>
      <a href="#voting">Cara Memilih</a>
      <a href="#jadwal">Jadwal Pelaksanaan</a>
    </div>

    @auth
      <a href="{{ route('index') }}" class="pm-btn pm-btn--nav pm-nav__cta">
        <span>Masuk ke Voting</span>
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
        </svg>
      </a>
    @else
      <a href="{{ route('login') }}" class="pm-btn pm-btn--nav pm-nav__cta">
        <span>Masuk Portal</span>
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
        </svg>
      </a>
    @endauth

    <button id="mobile-menu-btn" type="button" class="pm-nav__burger" aria-label="Toggle Menu" aria-expanded="false" aria-controls="mobile-menu">
      <svg class="h-7 w-7" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <g id="hamburger-icon">
          <line x1="4" x2="20" y1="6" y2="6" />
          <line x1="4" x2="20" y1="12" y2="12" />
          <line x1="4" x2="20" y1="18" y2="18" />
        </g>
        <g id="close-icon" class="hidden">
          <path d="M18 6 6 18" />
          <path d="m6 6 12 12" />
        </g>
      </svg>
    </button>
  </nav>

  <div id="mobile-menu" class="pm-mobile hidden" role="dialog" aria-label="Menu navigasi">
    <a href="#hero" class="mobile-nav-link">Beranda</a>
    <a href="#kandidat" class="mobile-nav-link">Kandidat</a>
    <a href="#voting" class="mobile-nav-link">Cara Memilih</a>
    <a href="#jadwal" class="mobile-nav-link">Jadwal Pelaksanaan</a>
    @auth
      <a href="{{ route('index') }}" class="pm-btn gap-2">
        <span>Masuk ke Voting</span>
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
        </svg>
      </a>
    @else
      <a href="{{ route('login') }}" class="pm-btn gap-2">
        <span>Masuk Portal</span>
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
        </svg>
      </a>
    @endauth
  </div>

  <div class="pm-page">
    <main>
      <!-- ================= HERO ================= -->
      <section id="hero" class="pm-sec pm-hero" style="--bg:url('{{ $img('bg-hero.webp') }}'); --bg-o:.45">
        <div class="pm-sec__bg-clip" aria-hidden="true"><div class="pm-sec__bg"></div></div>
        <img class="pm-knight pm-knight--l" src="{{ $img('knight.webp') }}" width="597" height="1173" alt="" aria-hidden="true" decoding="async" fetchpriority="high" />
        <img class="pm-knight pm-knight--r" src="{{ $img('knight.webp') }}" width="597" height="1173" alt="" aria-hidden="true" decoding="async" fetchpriority="high" />

        @foreach ($sparkles as [$x, $y])
          <img
            class="pm-sparkle"
            src="{{ $img('sparkle.svg') }}"
            width="38"
            height="38"
            alt=""
            aria-hidden="true"
            style="left:{{ $x }}%;top:{{ $y }}%;animation-delay:{{ number_format($loop->index * 0.45, 2, '.', '') }}s" />
        @endforeach

        <div class="pm-hero__inner">
          <p class="pm-eyebrow">PEMUNGUTAN SUARA <span>/</span> <em>PERIODE 2027/2028</em></p>

          <h1 class="pm-hero__title">
            <span class="pm-hero__drop">P</span>emilihan Umum Raya Mahasiswa FASILKOM
          </h1>

          <p class="pm-hero__desc">
            Portal resmi pemungutan suara digital PEMIRA FASILKOM UPN “Veteran” Jawa Timur untuk memilih Ketua dan
            Wakil Ketua BEM serta Anggota BLM periode 2027/2028. Pemungutan suara dilakukan secara digital dengan
            mengutamakan kerahasiaan dan keamanan.
          </p>

          <div class="pm-hero__cta">
            @auth
              <a href="{{ route('index') }}" class="pm-btn pm-btn--shimmer pm-btn--magnetic gap-2">
                <span>Masuk untuk memilih</span>
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
                </svg>
              </a>
            @else
              <a href="{{ route('login') }}" class="pm-btn pm-btn--shimmer pm-btn--magnetic gap-2">
                <span>Masuk untuk memilih</span>
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
                </svg>
              </a>
            @endauth
            <a href="#kandidat" class="pm-btn-ghost">Lihat Profil Kandidat</a>
          </div>
          
          @if ($endsAt)
            <div class="pm-countdown glass" id="pmCountdown" data-deadline="{{ $endsAt->toIso8601String() }}"
                 data-start="{{ $startsAt?->toIso8601String() }}"
                 data-start-label="{{ $startsLabel }}" data-end-label="{{ $endsLabel }}">
              <div class="pm-countdown__deadline">
                <p class="pm-countdown__label" id="pmCountdownLabel">{{ $notOpenYet ? 'BILIK SUARA DIBUKA PADA' : 'BILIK SUARA DITUTUP PADA' }}</p>
                <p class="pm-countdown__date" id="pmCountdownDate">{{ $notOpenYet ? $startsLabel : $endsLabel }}</p>
              </div>
              <div class="pm-countdown__timer" role="timer" aria-live="off">
                @foreach (['days' => 'HARI', 'hours' => 'JAM', 'minutes' => 'MENIT', 'seconds' => 'DETIK'] as $key => $label)
                  <div class="pm-countdown__unit">
                    <span class="pm-countdown__value" data-unit="{{ $key }}">00</span>
                    <span class="pm-countdown__unit-label">{{ $label }}</span>
                  </div>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </section>

      <!-- ================= MARQUEE ================= -->
      <div class="pm-marquee" aria-hidden="true">
        <div class="pm-marquee__track">
          @for ($g = 0; $g < 2; $g++)
            <div class="pm-marquee__group">
              @for ($i = 0; $i < 4; $i++)
                <span>SATU SUARA</span><span class="w-1.5 h-1.5 rotate-45 bg-amber-300/80 inline-block"></span><span>SATU TAKDIR</span><span class="w-1.5 h-1.5 rotate-45 bg-amber-300/80 inline-block"></span><span>KERAJAAN KAMPUS</span><span class="w-1.5 h-1.5 rotate-45 bg-amber-300/80 inline-block"></span>
              @endfor
            </div>
          @endfor
        </div>
      </div>

      <!-- ================= KANDIDAT: KETUA & WAKIL BEM ================= -->
      <section id="kandidat" class="pm-sec pm-cand" style="--bg:url('{{ $img('bg-candidates.webp') }}')">
        <div class="pm-sec__bg-clip" aria-hidden="true"><div class="pm-sec__bg"></div></div>
        <div class="pm-ribbon-wrap pm-ribbon-wrap--wide">
          <img class="pm-ribbon__bg" src="{{ $img('ribbon-bem.svg') }}" width="717" height="131" alt="" aria-hidden="true" loading="lazy" decoding="async" />
          <div class="pm-ribbon pm-ribbon--wide">
            <span class="pm-ribbon__eyebrow">KANDIDAT</span>
            <h2 class="pm-ribbon__title" data-reveal-words>Calon Ketua &amp; Wakil BEM</h2>
          </div>
        </div>

        <div class="pm-cand__row pm-cand__row--duo">
          @forelse (($bemCandidates ?? collect()) as $item)
            @include('partials.landing-candidate-card', ['item' => $item])
          @empty
            <p class="pm-cand__empty">Belum ada data calon Ketua &amp; Wakil BEM.</p>
          @endforelse
        </div>
      </section>

      <!-- ================= KANDIDAT: ANGGOTA BLM ================= -->
      <section class="pm-sec pm-cand pm-cand--blm" style="--bg:url('{{ $img('bg-blm.webp') }}')">
        <div class="pm-sec__bg-clip" aria-hidden="true"><div class="pm-sec__bg"></div></div>
        <div class="pm-ribbon-wrap pm-ribbon-wrap--narrow">
          <img class="pm-ribbon__bg" src="{{ $img('ribbon-blm.svg') }}" width="610" height="131" alt="" aria-hidden="true" loading="lazy" decoding="async" />
          <div class="pm-ribbon pm-ribbon--narrow">
            <span class="pm-ribbon__eyebrow">KANDIDAT</span>
            <h2 class="pm-ribbon__title" data-reveal-words>Calon Anggota BLM</h2>
          </div>
        </div>

        <div class="pm-cand__row pm-cand__row--quad">
          @forelse (($blmCandidates ?? collect()) as $item)
            @include('partials.landing-candidate-card', ['item' => $item, 'small' => true])
          @empty
            <p class="pm-cand__empty">Belum ada data calon Anggota BLM.</p>
          @endforelse
        </div>
      </section>

      <!-- ================= CARA MEMILIH ================= -->
      <section id="voting" class="pm-sec pm-sec--pinned pm-how" style="--bg:url('{{ $img('bg-howto.webp') }}')">
        <div class="pm-sec__bg-clip" aria-hidden="true"><div class="pm-sec__bg"></div></div>
        <div class="pm-how__pin">
          <div class="pm-plate">
            <span class="pm-plate__eyebrow pm-plate__eyebrow--serif">TUTORIAL</span>
            <h2 class="pm-plate__title" data-reveal-words>Cara Memilih</h2>
          </div>

          <div class="pm-how__grid">
            <div class="pm-video glass">
              <button type="button" class="pm-btn pm-btn--shimmer pm-btn--magnetic gap-2.5" onclick="openVideoModal()">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <polygon points="6 3 20 12 6 21 6 3" />
                </svg>
                <span>Tonton Video</span>
              </button>
              <p>Tutorial voting singkat</p>
            </div>

            <div class="pm-steps-wrap glass">
              <div class="pm-steps-rail" aria-hidden="true">
                <span class="pm-steps-rail__fill" id="pmHowProgress"></span>
              </div>
              <ol class="pm-steps">
                @foreach ($steps as [$n, $title, $desc])
                  <li class="pm-step {{ $loop->first ? 'is-step-active' : '' }}"
                      data-step-index="{{ $loop->index }}"
                      data-step-num="{{ $n }}"
                      data-step-title="{{ $title }}"
                      data-step-desc="{{ $desc }}">
                    <span class="pm-step__num">{{ $n }}</span>
                    <div>
                      <h3>{{ $title }}</h3>
                      <p>{{ $desc }}</p>
                    </div>
                  </li>
                @endforeach
              </ol>
            </div>
          </div>
        </div>
      </section>

      <!-- ================= JADWAL PELAKSANAAN ================= -->
      <section id="jadwal" class="pm-sec pm-sec--pinned pm-sched" style="--bg:url('{{ $img('bg-schedule.webp') }}')">
        <div class="pm-sec__bg-clip" aria-hidden="true"><div class="pm-sec__bg"></div></div>
        <div class="pm-sched__pin">
          <div class="pm-sched__head">
            <div class="pm-plate">
              <span class="pm-plate__eyebrow">JADWAL</span>
              <h2 class="pm-plate__title" data-reveal-words>Jadwal Pelaksanaan</h2>
            </div>

            <ul class="pm-legend" aria-label="Keterangan warna">
              <li class="is-done inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                <span>Selesai</span>
              </li>
              <li class="is-live inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3" fill="currentColor"/></svg>
                <span>Sedang berlangsung</span>
              </li>
              <li class="is-next inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
                <span>Akan datang</span>
              </li>
            </ul>
          </div>

          <div class="pm-htrack-wrap" id="pmScheduleTrackWrap">
            <div class="pm-htrack-rail" aria-hidden="true">
              <span class="pm-htrack-rail__fill" id="pmScheduleProgress"></span>
            </div>
            <div class="pm-htrack" id="pmScheduleTrack" data-active="{{ $activeStage }}" tabindex="0" aria-label="Jadwal tahapan pemilihan">
              @foreach ($stages as $i => [$num, $title, $date, $desc, $start, $end])
                @php
                  [$state, $stateLabel] = $today > $end
                    ? ['is-done', 'Selesai']
                    : ($today >= $start ? ['is-live', 'Sedang berlangsung'] : ['is-next', 'Akan datang']);
                @endphp
                <article class="pm-hcard {{ $state }} {{ $i === $activeStage ? 'is-focused' : '' }}" data-index="{{ $i }}">
                  <div class="pm-hcard__top">
                    <p class="pm-hcard__num">{{ $num }}</p>
                    <span class="pm-badge inline-flex items-center gap-1.5">
                      @if ($state === 'is-done')
                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                      @elseif ($state === 'is-live')
                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3" fill="currentColor"/></svg>
                      @else
                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/></svg>
                      @endif
                      <span>{{ $stateLabel }}</span>
                    </span>
                  </div>
                  <h3>{{ $title }}</h3>
                  <p class="pm-hcard__date">{{ $date }}</p>
                  <p class="pm-hcard__desc">{{ $desc }}</p>
                </article>
              @endforeach
            </div>
          </div>
        </div>
      </section>

      <!-- ================= CTA ================= -->
      <section class="pm-sec pm-cta" style="--bg:url('{{ $img('bg-cta.webp') }}')">
        <div class="pm-sec__bg-clip" aria-hidden="true"><div class="pm-sec__bg"></div></div>
        <div class="pm-plate pm-plate--solid">
          <h2 class="pm-gold-text pm-cta__title" data-reveal-words>Suaramu Menentukan Takdir</h2>
        </div>
        @auth
          <a href="{{ route('index') }}" class="pm-btn pm-btn--shimmer pm-btn--magnetic gap-2">
            <span>Masuk untuk memilih</span>
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
            </svg>
          </a>
        @else
          <a href="{{ route('login') }}" class="pm-btn pm-btn--shimmer pm-btn--magnetic gap-2">
            <span>Masuk untuk memilih</span>
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
            </svg>
          </a>
        @endauth
      </section>
    </main>

    <!-- ================= FOOTER ================= -->
    <footer class="pm-sec pm-footer" style="--bg:url('{{ $img('bg-footer.webp') }}')">
      <div class="pm-footer__panel">
        <div class="pm-footer__top">
          <div class="pm-footer__brand">
            <a href="#hero" class="pm-brand" aria-label="PEMIRA 2027">
              <img src="{{ $img('logo.webp') }}" alt="" width="36" height="38" loading="lazy" decoding="async" />
              <span class="pm-brand__word">
                <span class="pm-brand__script">P</span><span class="pm-brand__emira">emira</span><span class="pm-brand__year">2027</span>
              </span>
            </a>
            <p class="pm-footer__tagline">Fakultas Ilmu Komputer UPN "Veteran" Jawa Timur</p>
          </div>

          <nav class="pm-footer__links" aria-label="Tautan footer">
            <a href="#kandidat">Kandidat</a>
            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer">Kontak Panitia</a>
            <a href="{{ route('privacy-policy') }}">Kebijakan Privasi</a>
          </nav>
        </div>

        <div class="pm-footer__copy">
          <span>&copy; 2027 PEMIRA FASILKOM UPN "Veteran" Jawa Timur</span>
          <span>Periode 2027/2028</span>
        </div>
      </div>
    </footer>
  </div>

  <!-- ================= MODAL: VISI & MISI ================= -->
  <div id="candidate-modal" class="royal-modal-backdrop" data-lenis-prevent onclick="closeCandidateModal(event)">
    <div class="royal-modal-content" onclick="event.stopPropagation()">
      <div class="royal-modal-topbar">
        <button type="button" class="royal-modal-close" onclick="closeCandidateModal()" aria-label="Tutup">
          <svg class="w-4 h-4 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 6 6 18" /><path d="m6 6 12 12" />
          </svg>
        </button>
      </div>
      <div id="modal-body" data-lenis-prevent></div>
    </div>
  </div>

  <!-- ================= MODAL: TUTORIAL VIDEO ================= -->
  <div id="video-modal" class="royal-modal-backdrop" data-lenis-prevent onclick="closeVideoModal(event)">
    <div class="relative w-full max-w-4xl bg-black rounded-xl overflow-hidden shadow-2xl p-2" onclick="event.stopPropagation()">
      <button type="button" class="royal-modal-close !top-3 !right-3 z-30" onclick="closeVideoModal()" aria-label="Tutup">
        <svg class="w-4 h-4 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M18 6 6 18" /><path d="m6 6 12 12" />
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
            'image' => $item->photo ?: '/assets/images/landing/logo.webp',
            'visi' => $item->vision,
            'misi' => is_array($item->mission) ? $item->mission : [],
          ],
        ];
      });
  @endphp
  <script>
    window.__LANDING_CANDIDATES__ = @json($landingCandidatesMap);
    window.__PEMIRA_TUTORIAL_VIDEO_ID__ = @json(config('pemira.tutorial_video_id', '_Zpm7Rbca1A'));
  </script>
  <script src="{{ asset('assets/js/landing.js') }}?v={{ filemtime(public_path('assets/js/landing.js')) }}"></script>
  @vite(['resources/js/landing-motion.ts'])
</body>

</html>