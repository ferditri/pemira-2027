<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kebijakan Privasi - PEMIRA FASILKOM 2027</title>
    <link rel="icon" type="image/webp" href="{{ asset('assets/images/landing/logo.webp') }}" />
    <link rel="preconnect" href="https://api.fontshare.com" crossorigin />
    <link href="https://api.fontshare.com/v2/css?f[]=switzer@400,500,600,700&display=swap" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=My+Soul&display=swap"
      rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <link href="{{ asset('assets/css/landing.css') }}?v={{ filemtime(public_path('assets/css/landing.css')) }}" rel="stylesheet" />
  </head>

  <body class="pm bg-[#071124] text-slate-100 min-h-screen flex flex-col justify-between font-switzer">
    <!-- Floating Navbar -->
    <nav class="pm-nav scrolled" aria-label="Navigasi kebijakan privasi">
      <a href="{{ route('landing') }}" class="pm-brand" aria-label="PEMIRA 2027">
        <img src="{{ asset('assets/images/landing/logo.webp') }}" alt="Logo PEMIRA" width="40" height="42" />
        <span class="pm-brand__word">
          <span class="pm-brand__script">P</span><span class="pm-brand__emira">emira</span><span class="pm-brand__year">2027</span>
        </span>
      </a>
      <a href="{{ route('landing') }}" class="pm-btn pm-btn--nav gap-2">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="m12 19-7-7 7-7" />
          <path d="M19 12H5" />
        </svg>
        <span>Kembali ke Beranda</span>
      </a>
    </nav>

    <!-- Main Content -->
    <main class="max-w-4xl mx-auto px-4 pt-28 pb-14 w-full flex-grow">
      <div class="bg-[#fbf5e8] text-[#1e293b] border-2 border-[#bba070] rounded-2xl p-6 sm:p-10 shadow-2xl space-y-6">
        <div class="text-center border-b border-[#bba070]/45 pb-6">
          <h1 class="font-display text-2xl sm:text-4xl font-bold text-[#6e1324] tracking-wider uppercase">
            Kebijakan Privasi
          </h1>
          <p class="text-xs text-[#64748b] mt-2">
            Terakhir diperbarui: Desember 2026
          </p>
        </div>

        <section class="space-y-2.5 text-sm leading-relaxed">
          <h2 class="text-base sm:text-lg font-bold text-[#0d1b38]">1. Pengantar</h2>
          <p>
            Kebijakan Privasi ini menjelaskan bagaimana Komisi Pemilihan Raya Mahasiswa (PEMIRA) Fakultas Ilmu Komputer mengumpulkan, menggunakan, dan melindungi data pribadi pemilih yang menggunakan sistem e-voting ini.
          </p>
        </section>

        <section class="space-y-2.5 text-sm leading-relaxed">
          <h2 class="text-base sm:text-lg font-bold text-[#0d1b38]">2. Data yang Dikumpulkan</h2>
          <p>Data yang digunakan untuk otentikasi dan validasi pemilih meliputi:</p>
          <ul class="list-disc pl-6 space-y-1 text-[#334155]">
            <li>Nomor Pokok Mahasiswa (NPM)</li>
            <li>Nama Lengkap dan Program Studi</li>
            <li>Akun Email Mahasiswa resmi melalui Google OAuth</li>
            <li>Foto Kartu Tanda Mahasiswa (KTM) dan swafoto memegang KTM untuk verifikasi identitas</li>
          </ul>
        </section>

        <section class="space-y-2.5 text-sm leading-relaxed">
          <h2 class="text-base sm:text-lg font-bold text-[#0d1b38]">3. Kerahasiaan Suara (Luber Jurdil)</h2>
          <p>
            Pilihan surat suara Anda disimpan pada server internal yang terlindungi dan <strong>tidak ditampilkan secara individual</strong> di antarmuka panitia maupun administrator. Rekapitulasi hanya menghitung jumlah perolehan suara secara agregat setelah verifikasi keabsahan pemilih, serta sistem mencatat status partisipasi untuk mencegah pemilihan ganda.
          </p>
        </section>

        <section class="space-y-2.5 text-sm leading-relaxed">
          <h2 class="text-base sm:text-lg font-bold text-[#0d1b38]">4. Keamanan Data</h2>
          <p>
            Seluruh transmisi data dilindungi oleh enkripsi SSL/TLS standar industri. Berkas verifikasi identitas disimpan di direktori privat yang tidak dapat diakses publik dan hanya dapat dilihat oleh administrator serta panitia rekapitulasi yang berwenang.
          </p>
        </section>

        <section class="space-y-2.5 text-sm leading-relaxed">
          <h2 class="text-base sm:text-lg font-bold text-[#0d1b38]">5. Penghapusan Data</h2>
          <p>
            Setelah periode PEMIRA selesai dan hasil telah ditetapkan secara resmi, data sensitif verifikasi (foto KTM dan swafoto) dapat diarsipkan atau dimusnahkan sesuai ketentuan panitia.
          </p>
        </section>
      </div>
    </main>

    <!-- Footer -->
    <footer class="bg-[#071124] py-6 text-center border-t border-amber-500/20 text-xs text-slate-400">
      <div class="max-w-6xl mx-auto px-4">
        <p>&copy; 2026 PEMIRA Fasilkom 2027. Hak cipta dilindungi.</p>
      </div>
    </footer>
  </body>
</html>
