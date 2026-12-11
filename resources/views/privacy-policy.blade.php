<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kebijakan Privasi - PEMIRA FASILKOM 2027</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/nav_logo_transparent.png') }}" />
    <link rel="preconnect" href="https://api.fontshare.com" crossorigin />
    <link href="https://api.fontshare.com/v2/css?f[]=switzer@400,500,600,700&display=swap" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&display=swap"
      rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <link href="{{ asset('assets/css/landing.css') }}?v={{ filemtime(public_path('assets/css/landing.css')) }}" rel="stylesheet" />
  </head>

  <body class="bg-[#071124] text-slate-100 min-h-screen flex flex-col justify-between font-switzer">
    <!-- Floating Navbar -->
    <nav class="navbar-floating scrolled" aria-label="Navigasi kebijakan privasi">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 md:h-16 flex items-center justify-between gap-4">
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0">
          <img src="{{ asset('assets/images/nav_logo_transparent.png') }}" alt="Logo PEMIRA" class="h-8 md:h-9 w-auto" />
          <div class="flex flex-col leading-none">
            <span class="font-cinzel font-bold text-sm md:text-base text-amber-200 tracking-wider">PEMIRA</span>
            <span class="font-switzer font-semibold text-[10px] text-amber-400/85 tracking-[0.2em] mt-0.5">FASILKOM</span>
          </div>
        </a>
        <a href="{{ route('landing') }}" class="btn-royal-blue px-4 py-2 text-xs">
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m12 19-7-7 7-7" />
            <path d="M19 12H5" />
          </svg>
          <span>Kembali ke Beranda</span>
        </a>
      </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 pt-28 pb-16 flex-1 w-full">
      <div class="bg-[#faf4e6] border-2 border-[#bba070] rounded-2xl p-6 sm:p-10 md:p-12 text-[#2d2010] shadow-2xl">
        <div class="border-b border-[#bba070]/45 pb-6 mb-8 text-center">
          <h1 class="font-cinzel text-2xl sm:text-3xl md:text-4xl font-bold text-[#6e1324]">
            Kebijakan Privasi
          </h1>
          <p class="text-xs text-[#6d5331] mt-2 font-medium">Terakhir diperbarui: Desember 2026</p>
        </div>

        <div class="space-y-6 text-sm md:text-base leading-relaxed max-w-[68ch] mx-auto">
          <section>
            <h2 class="font-bold text-lg text-[#0d1b38] mb-2">1. Pengantar</h2>
            <p class="text-[#3f2f1b]">
              Kebijakan Privasi ini menjelaskan bagaimana Komisi Pemilihan Raya Mahasiswa (PEMIRA) Fakultas Ilmu Komputer mengumpulkan, menggunakan, dan melindungi data pribadi pemilih yang menggunakan sistem e-voting ini.
            </p>
          </section>

          <section>
            <h2 class="font-bold text-lg text-[#0d1b38] mb-2">2. Data yang Dikumpulkan</h2>
            <p class="text-[#3f2f1b]">Data yang digunakan untuk otentikasi dan validasi pemilih meliputi:</p>
            <ul class="list-disc pl-6 space-y-1.5 mt-2 text-[#4a361e]">
              <li>Nomor Pokok Mahasiswa (NPM)</li>
              <li>Nama Lengkap dan Program Studi</li>
              <li>Akun Email Mahasiswa resmi melalui Google OAuth</li>
              <li>Foto Kartu Tanda Mahasiswa (KTM) dan swafoto memegang KTM untuk verifikasi identitas</li>
            </ul>
          </section>

          <section>
            <h2 class="font-bold text-lg text-[#0d1b38] mb-2">3. Kerahasiaan Suara (Luber Jurdil)</h2>
            <p class="text-[#3f2f1b]">
              Pilihan surat suara Anda disimpan pada server internal yang terlindungi dan <strong class="text-[#0d1b38]">tidak ditampilkan secara individual</strong> di antarmuka panitia maupun administrator. Rekapitulasi hanya menghitung jumlah perolehan suara secara agregat setelah verifikasi keabsahan pemilih, serta sistem mencatat status partisipasi untuk mencegah pemilihan ganda.
            </p>
          </section>

          <section>
            <h2 class="font-bold text-lg text-[#0d1b38] mb-2">4. Keamanan Data</h2>
            <p class="text-[#3f2f1b]">
              Seluruh transmisi data dilindungi oleh enkripsi SSL/TLS standar industri. Berkas verifikasi identitas disimpan di direktori privat yang tidak dapat diakses publik dan hanya dapat dilihat oleh Panitia Pengawas Pemira yang berwenang.
            </p>
          </section>

          <section>
            <h2 class="font-bold text-lg text-[#0d1b38] mb-2">5. Hubungi Kami</h2>
            <p class="text-[#3f2f1b]">
              Jika ada pertanyaan mengenai kebijakan privasi atau kendala akun pemilih, silakan hubungi tim IT Pemira melalui Instagram resmi di
              <a href="{{ config('pemira.instagram_url') }}" target="_blank" rel="noopener noreferrer" class="text-[#6e1324] font-semibold underline hover:text-amber-800">@pemirafasilkom</a>.
            </p>
          </section>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <footer class="py-6 text-center text-xs text-amber-200/60 font-switzer border-t border-amber-500/15">
      &copy; 2026 PEMIRA Fasilkom 2027. Hak cipta dilindungi.
    </footer>
  </body>
</html>
