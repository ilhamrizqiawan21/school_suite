@extends('public.layouts.madrasah')

@php
  $schoolName = ($profile['name'] ?? null) ?: 'Sekolah';
  $useTables = (bool) ($usesPublicTables ?? false);
  $heroSection = $useTables ? $publicSection('home', 'hero') : null;
  $welcomeSection = $useTables ? $publicSection('home', 'welcome') : null;
  $ziSection = $useTables ? $publicSection('home', 'zi') : null;
  $servicesSection = $useTables ? $publicSection('home', 'services') : null;
  $noticeSection = $useTables ? $publicSection('home', 'notice') : null;
  $programsSection = $useTables ? $publicSection('home', 'programs') : null;
  $facilitiesSection = $useTables ? $publicSection('home', 'facilities') : null;
  $newsSection = $useTables ? $publicSection('home', 'news') : null;
  $achievementsSection = $useTables ? $publicSection('home', 'achievements') : null;
  $gallerySection = $useTables ? $publicSection('home', 'gallery') : null;
  $ppdbSection = $useTables ? $publicSection('home', 'ppdb') : null;
  $contactSection = $useTables ? $publicSection('home', 'contact') : null;

  $heroBlock = $contentBlocks['home.hero'] ?? [];
  $welcomeBlock = $contentBlocks['home.welcome'] ?? [];
  $ziBlock = $contentBlocks['home.zi'] ?? [];
  $servicesBlock = $contentBlocks['home.services'] ?? [];
  $noticeBlock = $contentBlocks['home.notice'] ?? [];
  $programsBlock = $contentBlocks['home.programs'] ?? [];
  $facilitiesBlock = $contentBlocks['home.facilities'] ?? [];
  $newsBlock = $contentBlocks['home.news'] ?? [];
  $achievementsBlock = $contentBlocks['home.achievements'] ?? [];
  $galleryBlock = $contentBlocks['home.gallery'] ?? [];
  $ppdbBlock = $contentBlocks['home.ppdb'] ?? [];
  $contactBlock = $contentBlocks['home.contact'] ?? [];

  $badgePrimary = $heroSection['eyebrow'] ?? ($heroSection['options']['badge_primary'] ?? ($heroBlock['badge_primary'] ?? ''));
  $badgeSecondary = $heroSection['options']['badge_secondary'] ?? ($heroBlock['badge_secondary'] ?? '');
  $headlinePrefix = $heroSection['title'] ?? ($heroSection['options']['headline_prefix'] ?? ($heroBlock['headline_prefix'] ?? 'Mencetak Generasi'));
  $headlineHighlight = $heroSection['options']['headline_highlight'] ?? ($heroBlock['headline_highlight'] ?? 'Cerdas, Berkarakter');
  $headlineSuffix = $heroSection['options']['headline_suffix'] ?? ($heroBlock['headline_suffix'] ?? ', dan Berintegritas');
  $heroPitch = $heroSection['subtitle'] ?? ($heroSection['body'] ?? ($heroBlock['description'] ?? sprintf(
      'Selamat datang di situs %s. Temukan informasi sekolah, layanan administrasi, dan penerimaan siswa baru di sini.',
      $schoolName
  )));
  $ctaPpdbLabel = $heroSection['cta_label'] ?? ($heroBlock['cta_ppdb_label'] ?? 'Daftar PPDB');
  $ctaPpdbHref = isset($safeUrl) ? $safeUrl($heroSection['cta_url'] ?? ($contentBlocks['copy.blade_home']['href_252'] ?? '/ppdb'), '/ppdb') : '/ppdb';
  $ctaPtspLabel = $heroBlock['cta_ptsp_label'] ?? 'PTSP Online';
  $ctaLaporLabel = $heroBlock['cta_lapor_label'] ?? 'Siap Lapor';
  $ctaLacakLabel = $heroBlock['cta_lacak_label'] ?? 'Lacak Berkas';
  $activeTeacherCount = $useTables ? ($gtkCount ?? ($activeTeacherCount ?? 0)) : ($activeTeacherCount ?? 0);

  $today = \Carbon\CarbonImmutable::now($profile['timezone'] ?? config('app.timezone'))->toDateString();
  if ($useTables) {
      $noticeVisible = $noticeSection !== null;
      $noticeTitle = $noticeSection['title'] ?? 'Informasi terbaru untuk warga sekolah';
      $noticeEyebrow = $noticeSection['eyebrow'] ?? 'Pengumuman sekolah';
      $noticeMessage = $noticeSection['body'] ?? '';
      $noticeLink = isset($safeUrl) ? $safeUrl($noticeSection['cta_url'] ?? '', '') : '';
      $noticeLinkLabel = $noticeSection['cta_label'] ?? '';
      $noticeDismissible = (bool) ($noticeSection['options']['dismissible'] ?? true);
      $noticeKey = sha1($noticeTitle.'|'.$noticeMessage.'|'.($noticeSection['visible_from'] ?? '').'|'.($noticeSection['visible_until'] ?? ''));
  } else {
      $noticeVisible = ($noticeBlock['visible'] ?? false) !== false
          && (($noticeBlock['starts_at'] ?? '') === '' || $today >= $noticeBlock['starts_at'])
          && (($noticeBlock['ends_at'] ?? '') === '' || $today <= $noticeBlock['ends_at']);
      $noticeTitle = $noticeBlock['title'] ?? 'Informasi terbaru untuk warga sekolah';
      $noticeEyebrow = $noticeBlock['eyebrow'] ?? 'Pengumuman sekolah';
      $noticeMessage = $noticeBlock['message'] ?? '';
      $noticeLink = isset($safeUrl) ? $safeUrl($noticeBlock['link_url'] ?? '', '') : trim((string) ($noticeBlock['link_url'] ?? ''));
      $noticeLinkLabel = $noticeBlock['link_label'] ?? '';
      $noticeDismissible = ($noticeBlock['dismissible'] ?? true) !== false;
      $noticeKey = sha1($noticeTitle.'|'.$noticeMessage.'|'.($noticeBlock['starts_at'] ?? '').'|'.($noticeBlock['ends_at'] ?? ''));
  }
  $noticeLinkAllowed = $noticeLink !== '' && $noticeLink !== '#';
  $heroVisible = $useTables ? ($heroSection !== null) : (($heroBlock['visible'] ?? true) !== false);
@endphp

@section('content')
  <main id="main-content">
  @if ($noticeVisible)
  <aside class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12 pt-4" aria-labelledby="home-notice-title">
    <div data-home-notice data-notice-key="{{ $noticeKey }}" class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-slate-800 shadow-sm">
      <div>
        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">{{ $noticeEyebrow }}</p>
        <h2 id="home-notice-title" class="mt-1 text-lg font-extrabold">{{ $noticeTitle }}</h2>
        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $noticeMessage }}</p>
      </div>
      <div class="flex shrink-0 items-center gap-3">
        @if ($noticeLinkAllowed && $noticeLinkLabel !== '')
          <a href="{{ $noticeLink }}" class="text-sm font-bold text-emerald-700 hover:text-emerald-900">{{ $noticeLinkLabel }} ↗</a>
        @endif
        @if ($noticeDismissible)
          <button type="button" data-dismiss-home-notice aria-label="Tutup pengumuman" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-emerald-100 hover:text-slate-800">×</button>
        @endif
      </div>
    </div>
  </aside>
  @endif
  <!-- Hero -->
  @if ($heroVisible)
  <section class="relative bg-gradient-to-br from-kemenag-950 via-kemenag-900 to-slate-950 text-white py-12 lg:py-16 overflow-hidden border-b border-emerald-900/60">
    <!-- Ambient Radial Glows & Grid Pattern -->
    <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#34d399_1px,transparent_1px)] [background-size:20px_20px]"></div>
    <div class="absolute -right-20 -top-20 w-96 h-96 rounded-full bg-emerald-500/15 blur-3xl pointer-events-none"></div>
    <div class="absolute -left-20 -bottom-20 w-96 h-96 rounded-full bg-accent-gold/15 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">

        <!-- LEFT COLUMN (7 COLS): Headline, Trust Badges, Direct Actions & Micro-Stats -->
        <div class="lg:col-span-7 space-y-5">

          <!-- Keterangan dari pengelola situs -->
          @if ($badgePrimary !== '' || $badgeSecondary !== '')
          <div class="flex flex-wrap items-center gap-2.5">
            @if ($badgePrimary !== '')
            <div class="inline-flex items-center gap-2 bg-emerald-950/90 border border-emerald-500/40 px-3.5 py-1.5 rounded-full text-xs font-semibold text-emerald-200 shadow-md">
              <span class="flex h-2 w-2 relative">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-accent-yellow opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-accent-yellow"></span>
              </span>
              <span>{{ $badgePrimary }}</span>
            </div>
            @endif
            @if ($badgeSecondary !== '')
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_251'] ?? '#zona-integritas', '#zona-integritas') }}" class="inline-flex items-center gap-1.5 bg-gradient-to-r from-emerald-900/90 to-kemenag-950/90 hover:from-emerald-800 hover:to-kemenag-900 border border-emerald-400/40 px-3 py-1.5 rounded-full text-xs font-semibold text-emerald-200 shadow-md transition group">
              <i class="fa-solid fa-shield-heart text-amber-400 group-hover:scale-110 transition-transform"></i>
              <span>{{ $badgeSecondary }}</span>
            </a>
            @endif
          </div>
          @endif

          <!-- Main Headline -->
          <h1 class="text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-extrabold font-sans leading-[1.15] tracking-tight text-white">
            {{ $headlinePrefix }} <span style="color: var(--portal-accent, #fbc128);">{{ $headlineHighlight }}</span>{{ $headlineSuffix }}
          </h1>

          <!-- School Pitch -->
          <p class="text-xs sm:text-sm lg:text-base text-emerald-100/90 max-w-2xl leading-relaxed font-normal">
            {{ $heroPitch }}
          </p>

          <!-- 4 Direct Action Buttons -->
          <div class="pt-2 flex flex-wrap items-center gap-3">
            <a href="{{ $ctaPpdbHref }}" class="bg-gradient-to-r from-accent-gold via-amber-400 to-accent-gold hover:from-amber-400 hover:to-amber-500 text-slate-950 font-extrabold px-5 py-2.5 rounded-xl shadow-lg shadow-amber-500/20 hover:scale-105 transition-all flex items-center gap-2 text-xs sm:text-sm">
              <i class="{{ $heroBlock['cta_ppdb_icon'] ?? 'fa-solid fa-graduation-cap' }}" aria-hidden="true"></i>
              <span>{{ $ctaPpdbLabel }}</span>
            </a>

            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_253'] ?? '/layanan/ptsp', '/layanan/ptsp') }}" class="bg-gradient-to-r from-kemenag-700 to-emerald-700 hover:from-kemenag-600 hover:to-emerald-600 border border-emerald-400/40 text-white font-bold px-5 py-2.5 rounded-xl hover:scale-105 transition-all flex items-center gap-2 text-xs sm:text-sm shadow-md">
              <i class="{{ $heroBlock['cta_ptsp_icon'] ?? 'fa-solid fa-stamp' }} text-accent-yellow" aria-hidden="true"></i>
              <span>{{ $ctaPtspLabel }}</span>
            </a>

            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_254'] ?? '/layanan/lapor', '/layanan/lapor') }}" class="bg-gradient-to-r from-rose-600 to-redbright-700 hover:from-rose-700 hover:to-redbright-800 border border-rose-400/40 text-white font-bold px-4 py-2.5 rounded-xl hover:scale-105 transition-all flex items-center gap-2 text-xs sm:text-sm shadow-md">
              <i class="{{ $heroBlock['cta_lapor_icon'] ?? 'fa-solid fa-shield-heart' }} text-white" aria-hidden="true"></i>
              <span>{{ $ctaLaporLabel }}</span>
            </a>

            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_255'] ?? '/lacak', '/lacak') }}" class="bg-slate-900/90 hover:bg-slate-800 border border-slate-700 text-slate-200 hover:text-white font-bold px-4 py-2.5 rounded-xl hover:scale-105 transition-all flex items-center gap-2 text-xs sm:text-sm shadow-sm">
              <i class="{{ $heroBlock['cta_lacak_icon'] ?? 'fa-solid fa-magnifying-glass' }} text-accent-yellow" aria-hidden="true"></i>
              <span>{{ $ctaLacakLabel }}</span>
            </a>
          </div>

          <!-- Data sekolah: tampil hanya bila terisi -->
          @if (!empty($profile['accreditation']) || $activeTeacherCount > 0)
          <div class="pt-5 grid grid-cols-2 sm:grid-cols-4 gap-2.5 border-t border-emerald-800/60 text-center">
            @if (!empty($profile['accreditation']))
            <div class="bg-kemenag-900/70 p-2.5 rounded-xl border border-emerald-500/20 backdrop-blur-sm">
              <span class="text-xl lg:text-2xl font-black text-accent-yellow block font-sans">{{ $profile['accreditation'] }}</span>
              <span class="text-[10px] text-emerald-200 uppercase font-medium">{{ ($contentBlocks['copy.blade_home']['text_001'] ?? 'Akreditasi') }}</span>
            </div>
            @endif
            @if ($activeTeacherCount > 0)
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_256'] ?? '/direktori-gtk', '/direktori-gtk') }}" class="bg-kemenag-900/70 p-2.5 rounded-xl border border-emerald-500/20 backdrop-blur-sm hover:border-accent-yellow/50 transition">
              <span class="text-xl lg:text-2xl font-black text-white block font-sans">{{ $activeTeacherCount }}</span>
              <span class="text-[10px] text-emerald-200 uppercase font-medium">{{ ($contentBlocks['copy.blade_home']['text_002'] ?? 'Guru & GTK') }}</span>
            </a>
            @endif
          </div>
          @endif

        </div>

        <!-- Gambar pembuka -->
        <div class="lg:col-span-5 relative">
          <div class="relative mx-auto max-w-md lg:max-w-none">
            <div class="rounded-3xl overflow-hidden shadow-2xl border-4 border-emerald-500/30 bg-kemenag-800 relative group">
              <img src="{{ $safeUrl(($contentBlocks['copy.blade_home']['src_257'] ?? '/madrasah-theme/images/lab.webp')) }}" alt="" class="w-full h-80 sm:h-96 object-cover group-hover:scale-105 transition-transform duration-700">
              <div class="absolute inset-0 bg-gradient-to-t from-kemenag-950 via-kemenag-950/20 to-transparent"></div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>
  @endif

  <!-- ================= 3. RUNNING CARDS: PINTASAN MODUL PENDUKUNG ================= -->
  <section class="relative bg-kemenag-950 py-3.5 overflow-hidden border-b border-emerald-800/40">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12 relative">

      <!-- Gradient Fade Edge Masks -->
      <div class="absolute left-4 sm:left-8 lg:left-12 top-0 bottom-0 w-16 sm:w-24 bg-gradient-to-r from-kemenag-950 via-kemenag-950/90 to-transparent z-10 pointer-events-none"></div>
      <div class="absolute right-4 sm:right-8 lg:right-12 top-0 bottom-0 w-16 sm:w-24 bg-gradient-to-l from-kemenag-950 via-kemenag-950/90 to-transparent z-10 pointer-events-none"></div>

      <!-- Lintasan Kartu Berjalan -->
      <div class="overflow-hidden rounded-2xl">
        <div class="flex animate-marquee-slow hover:pause-on-hover whitespace-nowrap">

                    <div class="flex space-x-3.5 px-2">
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_258'] ?? '/layanan/buku-tamu', '/layanan/buku-tamu') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-address-book text-emerald-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_013'] ?? 'Buku Tamu Digital') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_014'] ?? 'Resepsionis & Kunjungan Tamu') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_259'] ?? '/layanan/legalisir', '/layanan/legalisir') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-certificate text-amber-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_015'] ?? 'Legalisir Online') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_016'] ?? 'Pengesahan Ijazah Siswa') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_260'] ?? '/layanan/mutasi', '/layanan/mutasi') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-people-arrows text-teal-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_017'] ?? 'Mutasi Siswa') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_018'] ?? 'Pindah Masuk / Keluar') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_261'] ?? '/layanan/izin-siswa', '/layanan/izin-siswa') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-file-signature text-blue-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_019'] ?? 'Surat Izin Siswa') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_020'] ?? 'Izin Tidak Masuk Sekolah') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_262'] ?? '/piket/izin-keluar', '/piket/izin-keluar') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-door-open text-emerald-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_021'] ?? 'Izin Keluar-Masuk') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_022'] ?? 'Piket Siswa & Santri') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_263'] ?? '/pos-jaga', '/pos-jaga') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-shield-halved text-accent-yellow text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_023'] ?? 'Scan Pos Satpam') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_024'] ?? 'Pintu Gerbang Madrasah') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_264'] ?? '/bk/kasus', '/bk/kasus') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-qrcode text-amber-300 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_025'] ?? 'Scan Disiplin BK') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_026'] ?? 'Pencatatan Pelanggaran Siswa') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_265'] ?? '/perpustakaan', '/perpustakaan') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-book-bookmark text-emerald-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_027'] ?? 'Perpustakaan Digital') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_028'] ?? 'Katalog Buku & E-Book') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_266'] ?? '/alumni', '/alumni') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-user-graduate text-accent-yellow text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_029'] ?? 'Ikatan Alumni') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_030'] ?? 'Tracer Study & Karir') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_267'] ?? '/layanan/kelulusan', '/layanan/kelulusan') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-award text-amber-300 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_031'] ?? 'Kelulusan Siswa') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_032'] ?? 'Cek SKL & Nilai Ujian') }}</span>
              </div>
            </a>
          </div>
                    <div class="flex space-x-3.5 px-2">
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_258'] ?? '/layanan/buku-tamu', '/layanan/buku-tamu') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-address-book text-emerald-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_013'] ?? 'Buku Tamu Digital') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_014'] ?? 'Resepsionis & Kunjungan Tamu') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_259'] ?? '/layanan/legalisir', '/layanan/legalisir') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-certificate text-amber-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_015'] ?? 'Legalisir Online') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_016'] ?? 'Pengesahan Ijazah Siswa') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_260'] ?? '/layanan/mutasi', '/layanan/mutasi') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-people-arrows text-teal-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_017'] ?? 'Mutasi Siswa') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_018'] ?? 'Pindah Masuk / Keluar') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_261'] ?? '/layanan/izin-siswa', '/layanan/izin-siswa') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-file-signature text-blue-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_019'] ?? 'Surat Izin Siswa') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_020'] ?? 'Izin Tidak Masuk Sekolah') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_262'] ?? '/piket/izin-keluar', '/piket/izin-keluar') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-door-open text-emerald-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_021'] ?? 'Izin Keluar-Masuk') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_022'] ?? 'Piket Siswa & Santri') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_263'] ?? '/pos-jaga', '/pos-jaga') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-shield-halved text-accent-yellow text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_023'] ?? 'Scan Pos Satpam') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_024'] ?? 'Pintu Gerbang Madrasah') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_264'] ?? '/bk/kasus', '/bk/kasus') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-qrcode text-amber-300 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_025'] ?? 'Scan Disiplin BK') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_026'] ?? 'Pencatatan Pelanggaran Siswa') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_265'] ?? '/perpustakaan', '/perpustakaan') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-book-bookmark text-emerald-400 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_027'] ?? 'Perpustakaan Digital') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_028'] ?? 'Katalog Buku & E-Book') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_266'] ?? '/alumni', '/alumni') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-user-graduate text-accent-yellow text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_029'] ?? 'Ikatan Alumni') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_030'] ?? 'Tracer Study & Karir') }}</span>
              </div>
            </a>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_267'] ?? '/layanan/kelulusan', '/layanan/kelulusan') }}" class="inline-flex items-center gap-3 bg-kemenag-900/90 border border-emerald-500/30 px-3.5 py-2 rounded-xl hover:border-accent-yellow transition text-white shadow-sm">
              <i class="fa-solid fa-award text-amber-300 text-sm"></i>
              <div class="text-left">
                <span class="text-xs font-bold block">{{ ($contentBlocks['copy.blade_home']['text_031'] ?? 'Kelulusan Siswa') }}</span>
                <span class="text-[10px] text-emerald-300">{{ ($contentBlocks['copy.blade_home']['text_032'] ?? 'Cek SKL & Nilai Ujian') }}</span>
              </div>
            </a>
          </div>

        </div>
      </div>

    </div>
  </section>

  <!-- ================= SAMBUTAN KEPALA MADRASAH ================= -->
  @php
    $principalPhoto = trim((string) ($contentBlocks['copy.blade_home']['src_268'] ?? ''));
    $principalMessage = trim((string) (($profile['principal_message'] ?? null) ?: ($welcomeBlock['lead'] ?? '')));
  @endphp
  @if (($welcomeBlock['visible'] ?? true) !== false && $principalMessage !== '')
  <section id="sambutan" class="py-7 lg:py-8 bg-white border-b border-slate-200">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="grid lg:grid-cols-12 gap-6 items-center">

        <div class="lg:col-span-4 flex flex-col items-center text-center">
          <div class="relative w-56 h-64 sm:w-64 sm:h-72 rounded-2xl overflow-hidden shadow-xl border-4 border-kemenag-700 bg-kemenag-800">
            @if ($principalPhoto !== '')
              <img src="{{ $safeUrl($principalPhoto) }}" alt="Kepala {{ $schoolName }}" class="w-full h-full object-cover">
            @else
              <span class="w-full h-full flex items-center justify-center text-white text-5xl" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
            @endif
          </div>
          <h3 class="font-extrabold text-slate-900 text-base mt-3">{{ ($profile['principal_name'] ?? null) ?: 'Pimpinan Madrasah' }}</h3>
          <p class="text-xs text-kemenag-700 font-semibold">Kepala {{ $schoolName }}</p>
        </div>

        <div class="lg:col-span-8 space-y-4">
          <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-kemenag-800">
            <i class="fa-solid fa-quote-left"></i> {{ $welcomeBlock['badge'] ?? 'Sambutan Kepala Madrasah' }}
          </div>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
            {{ $welcomeBlock['title'] ?? 'Sambutan Kepala Madrasah' }}
          </h2>

          <!-- Konten Teks Sambutan (2 Paragraf Awal + Sisanya Bisa Buka-Tutup) -->
          <div class="text-slate-600 text-sm sm:text-base leading-relaxed space-y-3 relative">
            <p>{{ $welcomeBlock['greeting'] ?? 'Assalamu\'alaikum Warahmatullahi Wabarakatuh.' }}</p>
              <p>{{ $principalMessage }}</p>          </div>

          <!-- Tombol Aksi Buka/Tutup & Link Visi Misi -->
          <div class="pt-2 relative">

            <div class="flex flex-wrap items-center gap-3">

              <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_269'] ?? '/profil-sekolah#arah', '/profil-sekolah#arah') }}" class="inline-flex items-center gap-2 bg-white hover:bg-emerald-50 text-slate-700 hover:text-kemenag-800 font-bold px-4 py-2.5 rounded-xl text-xs sm:text-sm shadow-sm border border-slate-200 hover:border-emerald-300 transition-all">
                <i class="fa-solid fa-compass text-amber-500"></i>
                <span>{{ ($contentBlocks['copy.blade_home']['text_033'] ?? 'Visi & Misi Madrasah') }}</span>
                <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
              </a>

              <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_256'] ?? '/direktori-gtk', '/direktori-gtk') }}" class="inline-flex items-center gap-2 bg-white hover:bg-emerald-50 text-slate-700 hover:text-kemenag-800 font-bold px-4 py-2.5 rounded-xl text-xs sm:text-sm shadow-sm border border-slate-200 hover:border-emerald-300 transition-all">
                <i class="fa-solid fa-chalkboard-user text-emerald-600"></i>
                <span>{{ ($contentBlocks['copy.blade_home']['text_034'] ?? 'Direktori Guru & Tendik') }}</span>
                <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
              </a>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>
  @endif

  <!-- ================= ZONA INTEGRITAS & MAKLUMAT PELAYANAN ================= -->
  @php
    $ziVisible = $useTables ? ($ziSection !== null) : (($ziBlock['visible'] ?? true) !== false);
  @endphp
  @if ($ziVisible)
    <section id="zona-integritas" class="py-10 lg:py-14 bg-gradient-to-b from-slate-50 via-white to-slate-50 border-b border-slate-200 relative overflow-hidden">
    <!-- Ambient Blur Glows -->
    <div class="absolute -top-24 -right-24 w-80 h-80 bg-emerald-100/50 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-amber-100/50 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12 relative">

      <!-- Section Header -->
      <div class="text-center max-w-3xl mx-auto mb-8 sm:mb-10">
        <div class="inline-flex items-center gap-2 bg-emerald-100 border border-emerald-300/80 px-3.5 py-1 rounded-full text-xs font-extrabold text-emerald-900 mb-2 shadow-xs">
          <i class="fa-solid fa-shield-halved text-amber-500"></i>
          <span>{{ $ziSection['eyebrow'] ?? ($contentBlocks['copy.blade_home']['text_035'] ?? 'Pelayanan publik') }}</span>
        </div>
        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold font-sans text-slate-900 tracking-tight leading-tight">
          @if (!empty($ziSection['title']))
            {{ $ziSection['title'] }}
          @else
            {{ ($contentBlocks['copy.blade_home']['text_036'] ?? 'Penilaian Layanan') }} <span class="text-kemenag-700">{{ ($contentBlocks['copy.blade_home']['text_037'] ?? 'dan Pengaduan') }}</span>
          @endif
        </h2>
        <p class="text-slate-600 text-xs sm:text-sm mt-2 leading-relaxed">
          {{ $ziSection['body'] ?? ($ziSection['subtitle'] ?? 'Nilai layanan yang Anda terima atau sampaikan pengaduan. Hasil penilaian dihitung dari tanggapan yang masuk.') }}
        </p>
      </div>

      <div class="grid lg:grid-cols-12 gap-4 items-stretch">
          <div class="lg:col-span-6">
          <!-- Survei kepuasan -->
          <div class="bg-gradient-to-r from-emerald-50 via-teal-50/70 to-white p-4 sm:p-5 rounded-2xl border border-emerald-200 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
            <div class="flex items-center gap-3.5 text-center sm:text-left">
              <div class="w-12 h-12 rounded-2xl bg-white text-amber-500 border border-amber-200 flex items-center justify-center text-2xl shadow-xs shrink-0">
                <i class="fa-solid fa-star"></i>
              </div>
              <div>
                <div class="flex items-center gap-2 justify-center sm:justify-start">
                  <span class="text-xs font-black text-slate-900 uppercase">{{ ($contentBlocks['copy.blade_home']['text_079'] ?? 'Indeks Kepuasan Masyarakat (IKM)') }}</span>
                  <span class="text-[10px] font-bold bg-emerald-600 text-white px-2 py-0.5 rounded-full">{{ $ikm['total_responses'] > 0 ? number_format($ikm['average_rating'], 2, ',', '.') . ' / 5' : 'Belum ada nilai' }}</span>
                </div>
                <p class="text-[11px] text-slate-600 mt-0.5">{{ ($contentBlocks['copy.blade_home']['text_080'] ?? 'Beri penilaian untuk layanan administrasi yang Anda terima.') }}</p>
              </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
              <button type="button" data-open-dialog="ziModal" aria-haspopup="dialog" class="bg-gradient-to-r from-emerald-700 to-kemenag-800 hover:from-emerald-800 hover:to-kemenag-900 text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow-md hover:shadow-emerald-900/20 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-regular fa-star-half-stroke text-accent-yellow"></i>
                <span>{{ ($contentBlocks['copy.blade_home']['text_081'] ?? 'Beri Rating IKM') }}</span>
              </button>
            </div>
          </div>
          </div>
          <div class="lg:col-span-6">
          <!-- Pengaduan -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200 hover:border-rose-500 hover:shadow-md transition duration-300 flex items-start gap-3">
              <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-bullhorn"></i>
              </div>
              <div class="min-w-0">
                <div class="flex items-center justify-between gap-1">
                  <h4 class="text-xs font-extrabold text-slate-900 truncate">{{ ($contentBlocks['copy.blade_home']['text_063'] ?? 'Pengaduan') }}</h4>
                  <span class="bg-rose-100 text-rose-800 text-[9px] font-black px-1.5 py-0.2 rounded-full">{{ ($contentBlocks['copy.blade_home']['text_064'] ?? 'BISA ANONIM') }}</span>
                </div>
                <p class="text-[11px] text-slate-500 leading-tight mt-0.5">{{ ($contentBlocks['copy.blade_home']['text_065'] ?? 'Sampaikan pengaduan dengan nama atau tanpa nama, lalu pantau tindak lanjutnya dengan nomor tiket.') }}</p>
                <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_254'] ?? '/layanan/lapor', '/layanan/lapor') }}" class="text-[11px] font-bold text-rose-600 hover:underline mt-1 inline-flex items-center gap-1">
                  <span>{{ ($contentBlocks['copy.blade_home']['text_066'] ?? 'Lapor Kendala') }}</span> <i class="fa-solid fa-arrow-right text-[9px]"></i>
                </a>
              </div>
            </div>
          </div>
      </div>

    </div>
  </section>
  @endif

  <!-- ================= PTSP & LAYANAN DIGITAL TERINTEGRASI ================= -->
  @php
    $servicesVisible = $useTables ? ($servicesSection !== null) : (($servicesBlock['visible'] ?? true) !== false);
  @endphp
  @if ($servicesVisible)
  <section id="layanan" class="py-7 lg:py-8 bg-gradient-to-br from-kemenag-800 via-kemenag-900 to-kemenag-950 text-white border-b border-kemenag-700/60">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">

      <!-- Section Header -->
      <div class="text-center max-w-4xl mx-auto mb-5">
        <span class="text-accent-yellow text-xs font-extrabold uppercase tracking-widest block mb-1">
          {{ $servicesSection['eyebrow'] ?? ($contentBlocks['copy.blade_home']['text_098'] ?? 'Layanan daring') }}
        </span>
        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold font-sans text-white tracking-tight leading-tight">
          {{ $servicesSection['title'] ?? ($contentBlocks['copy.blade_home']['text_099'] ?? 'Layanan Terpadu Satu Pintu (PTSP)') }}
        </h2>
        <p class="text-emerald-100 text-xs sm:text-sm mt-1.5 max-w-2xl mx-auto font-normal">
          {{ $servicesSection['subtitle'] ?? ($contentBlocks['copy.blade_home']['text_100'] ?? 'Ajukan dan pantau urusan administrasi siswa, orang tua, dan alumni secara daring.') }}
        </p>
      </div>

      <!-- Kartu layanan -->
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
        @if ($servicesSection && !empty($servicesSection['items']))
          @foreach ($servicesSection['items'] as $serviceItem)
            @php
              $serviceHref = $safeUrl($serviceItem['link_url'] ?? '/layanan/ptsp', '/layanan/ptsp');
            @endphp
            <div class="bg-kemenag-900/90 rounded-2xl p-5 border border-emerald-500/40 hover:border-accent-yellow shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
              <div>
                <div class="w-10 h-10 rounded-xl bg-kemenag-800 border border-emerald-500/40 flex items-center justify-center text-accent-yellow text-lg mb-3">
                  <i class="{{ $serviceItem['icon'] ?? 'fa-solid fa-circle-check' }}"></i>
                </div>
                <h3 class="text-base font-bold text-white mb-1.5">{{ $serviceItem['title'] ?? '' }}</h3>
                <p class="text-xs text-emerald-50 leading-relaxed font-normal">
                  {{ $serviceItem['subtitle'] ?? ($serviceItem['body'] ?? '') }}
                </p>
              </div>
              <div class="pt-4 border-t border-emerald-800/80 mt-4 flex items-center justify-between">
                <span class="text-[11px] text-accent-yellow font-medium flex items-center gap-1">
                  {{ $serviceItem['badge'] ?? '' }}
                </span>
                <a href="{{ $serviceHref }}" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow transition flex items-center gap-1">
                  <span>{{ $serviceItem['meta']['cta_label'] ?? __('public.common.open_service') }}</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
              </div>
            </div>
          @endforeach
        @else

        <!-- Card 1: Legalisir Ijazah Online -->
        <div class="bg-kemenag-900/90 rounded-2xl p-5 border border-emerald-500/40 hover:border-accent-yellow shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
          <div>
            <div class="w-10 h-10 rounded-xl bg-kemenag-800 border border-emerald-500/40 flex items-center justify-center text-accent-yellow text-lg mb-3">
              <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <h3 class="text-base font-bold text-white mb-1.5">{{ ($contentBlocks['copy.blade_home']['text_107'] ?? 'Legalisir Ijazah Online') }}</h3>
            <p class="text-xs text-emerald-50 leading-relaxed font-normal">
              Khusus alumni {{ $schoolName }} yang membutuhkan pengesahan fotokopi ijazah dan transkrip nilai untuk keperluan kuliah atau dinas.
            </p>
          </div>
          <div class="pt-4 border-t border-emerald-800/80 mt-4 flex items-center justify-between">
            <span class="text-[11px] text-accent-yellow font-medium flex items-center gap-1">
              <i class="fa-regular fa-clock"></i> {{ ($contentBlocks['copy.blade_home']['text_108'] ?? 'Pantau dengan nomor registrasi') }}
            </span>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_259'] ?? '/layanan/legalisir', '/layanan/legalisir') }}" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow transition flex items-center gap-1">
              <span>{{ ($contentBlocks['copy.blade_home']['text_109'] ?? 'Buka Layanan') }}</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
          </div>
        </div>

        <!-- Card 2: Surat Izin Siswa Online -->
        <div class="bg-kemenag-900/90 rounded-2xl p-5 border border-emerald-500/40 hover:border-accent-yellow shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
          <div>
            <div class="w-10 h-10 rounded-xl bg-kemenag-800 border border-emerald-500/40 flex items-center justify-center text-accent-yellow text-lg mb-3">
              <i class="fa-solid fa-file-signature"></i>
            </div>
            <h3 class="text-base font-bold text-white mb-1.5">{{ ($contentBlocks['copy.blade_home']['text_110'] ?? 'Surat Izin Siswa Online') }}</h3>
            <p class="text-xs text-emerald-50 leading-relaxed font-normal">
              {{ ($contentBlocks['copy.blade_home']['text_111'] ?? 'Permohonan izin tidak masuk sekolah karena sakit atau keperluan keluarga, lengkap dengan unggahan surat pendukung.') }}
            </p>
          </div>
          <div class="pt-4 border-t border-emerald-800/80 mt-4 flex items-center justify-between">
            <span class="text-[11px] text-accent-yellow font-medium flex items-center gap-1">
              <i class="fa-solid fa-bolt"></i> {{ ($contentBlocks['copy.blade_home']['text_112'] ?? 'Diperiksa petugas sekolah') }}
            </span>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_261'] ?? '/layanan/izin-siswa', '/layanan/izin-siswa') }}" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow transition flex items-center gap-1">
              <span>{{ ($contentBlocks['copy.blade_home']['text_113'] ?? 'Buat Izin') }}</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
          </div>
        </div>

        <!-- Card 3: Permohonan Mutasi Siswa -->
        <div class="bg-kemenag-900/90 rounded-2xl p-5 border border-emerald-500/40 hover:border-accent-yellow shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
          <div>
            <div class="w-10 h-10 rounded-xl bg-kemenag-800 border border-emerald-500/40 flex items-center justify-center text-accent-yellow text-lg mb-3">
              <i class="fa-solid fa-people-arrows"></i>
            </div>
            <h3 class="text-base font-bold text-white mb-1.5">{{ ($contentBlocks['copy.blade_home']['text_114'] ?? 'Permohonan Mutasi Siswa') }}</h3>
            <p class="text-xs text-emerald-50 leading-relaxed font-normal">
              {{ ($contentBlocks['copy.blade_home']['text_115'] ?? 'Permohonan surat rekomendasi untuk siswa yang pindah masuk atau pindah keluar.') }}
            </p>
          </div>
          <div class="pt-4 border-t border-emerald-800/80 mt-4 flex items-center justify-between">
            <span class="text-[11px] text-accent-yellow font-medium flex items-center gap-1">
              <i class="fa-solid fa-network-wired"></i> {{ ($contentBlocks['copy.blade_home']['text_116'] ?? 'Masuk dan keluar') }}
            </span>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_260'] ?? '/layanan/mutasi', '/layanan/mutasi') }}" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow transition flex items-center gap-1">
              <span>{{ ($contentBlocks['copy.blade_home']['text_117'] ?? 'Ajukan Mutasi') }}</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
          </div>
        </div>

        <!-- Card 4: Tracking Status Berkas & Tiket -->
        <div class="bg-kemenag-900/90 rounded-2xl p-5 border border-emerald-500/40 hover:border-accent-yellow shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
          <div>
            <div class="w-10 h-10 rounded-xl bg-kemenag-800 border border-emerald-500/40 flex items-center justify-center text-accent-yellow text-lg mb-3">
              <i class="fa-solid fa-magnifying-glass-location"></i>
            </div>
            <h3 class="text-base font-bold text-white mb-1.5">{{ ($contentBlocks['copy.blade_home']['text_118'] ?? 'Lacak Status Berkas (Tracking)') }}</h3>
            <p class="text-xs text-emerald-50 leading-relaxed font-normal">
              {{ ($contentBlocks['copy.blade_home']['text_119'] ?? 'Pantau progres surat permohonan, legalisir, atau mutasi dengan nomor tiket.') }}
            </p>
          </div>
          <div class="pt-4 border-t border-emerald-800/80 mt-4 flex items-center justify-between">
            <span class="text-[11px] text-accent-yellow font-medium flex items-center gap-1">
              <i class="fa-solid fa-timeline"></i> {{ ($contentBlocks['copy.blade_home']['text_120'] ?? 'Dengan nomor tiket') }}
            </span>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_255'] ?? '/lacak', '/lacak') }}" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow transition flex items-center gap-1">
              <span>{{ ($contentBlocks['copy.blade_home']['text_121'] ?? 'Lacak Berkas') }}</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
          </div>
        </div>

        <!-- Card 5: Perpustakaan Digital SLiMS -->
        <div class="bg-kemenag-900/90 rounded-2xl p-5 border border-emerald-500/40 hover:border-accent-yellow shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
          <div>
            <div class="w-10 h-10 rounded-xl bg-kemenag-800 border border-emerald-500/40 flex items-center justify-center text-accent-yellow text-lg mb-3">
              <i class="fa-solid fa-book-bookmark"></i>
            </div>
            <h3 class="text-base font-bold text-white mb-1.5">{{ ($contentBlocks['copy.blade_home']['text_122'] ?? 'Perpustakaan & Katalog Digital') }}</h3>
            <p class="text-xs text-emerald-50 leading-relaxed font-normal">
              {{ ($contentBlocks['copy.blade_home']['text_123'] ?? 'Cari judul buku dan e-book yang tersedia di perpustakaan sekolah.') }}
            </p>
          </div>
          <div class="pt-4 border-t border-emerald-800/80 mt-4 flex items-center justify-between">
            <span class="text-[11px] text-accent-yellow font-medium flex items-center gap-1">
              <i class="fa-solid fa-book-open-reader"></i> {{ ($contentBlocks['copy.blade_home']['text_124'] ?? 'Katalog daring') }}
            </span>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_265'] ?? '/perpustakaan', '/perpustakaan') }}" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow transition flex items-center gap-1">
              <span>{{ ($contentBlocks['copy.blade_home']['text_125'] ?? 'Katalog Buku') }}</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
          </div>
        </div>

        <!-- Card 6: Portal Pengaduan Publik & Lapor -->
        <div class="bg-kemenag-900/90 rounded-2xl p-5 border border-emerald-500/40 hover:border-accent-yellow shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
          <div>
            <div class="w-10 h-10 rounded-xl bg-kemenag-800 border border-emerald-500/40 flex items-center justify-center text-accent-yellow text-lg mb-3">
              <i class="fa-solid fa-headset"></i>
            </div>
            <h3 class="text-base font-bold text-white mb-1.5">{{ ($contentBlocks['copy.blade_home']['text_126'] ?? 'Layanan Pengaduan (Lapor)') }}</h3>
            <p class="text-xs text-emerald-50 leading-relaxed font-normal">
              {{ ($contentBlocks['copy.blade_home']['text_127'] ?? 'Sampaikan aspirasi, saran, atau pengaduan. Anda dapat memilih mengirim tanpa nama.') }}
            </p>
          </div>
          <div class="pt-4 border-t border-emerald-800/80 mt-4 flex items-center justify-between">
            <span class="text-[11px] text-accent-yellow font-medium flex items-center gap-1">
              <i class="fa-solid fa-user-shield"></i> {{ ($contentBlocks['copy.blade_home']['text_128'] ?? 'Dengan nama atau anonim') }}
            </span>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_254'] ?? '/layanan/lapor', '/layanan/lapor') }}" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow transition flex items-center gap-1">
              <span>{{ ($contentBlocks['copy.blade_home']['text_129'] ?? 'Sampaikan Laporan') }}</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
          </div>
        </div>

        <!-- Card 7: Presensi Siswa Mandiri (RFID & QR) -->
        <div class="bg-kemenag-900/90 rounded-2xl p-5 border-2 border-emerald-400 hover:border-accent-yellow shadow-lg hover:-translate-y-1 transition duration-300 flex flex-col justify-between relative overflow-hidden">
          <div class="absolute -right-6 -top-6 w-20 h-20 bg-emerald-500/20 rounded-full blur-xl pointer-events-none"></div>
          <div>
            <div class="flex items-center justify-between mb-3">
              <div class="w-10 h-10 rounded-xl bg-emerald-800 border border-emerald-400/60 flex items-center justify-center text-accent-yellow text-lg">
                <i class="fa-solid fa-id-card-clip"></i>
              </div>
              <span class="bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 text-[10px] font-black px-2 py-0.5 rounded-full shadow-xs uppercase tracking-wider">
                {{ ($contentBlocks['copy.blade_home']['text_130'] ?? 'PRESENSI') }}
              </span>
            </div>
            <h3 class="text-base font-bold text-white mb-1.5">{{ ($contentBlocks['copy.blade_home']['text_131'] ?? 'Presensi Siswa Mandiri') }}</h3>
            <p class="text-xs text-emerald-50 leading-relaxed font-normal">
              {{ ($contentBlocks['copy.blade_home']['text_132'] ?? 'Presensi kehadiran di gerbang sekolah dengan kartu pelajar RFID, barcode, atau QR.') }}
            </p>
          </div>
          <div class="pt-4 border-t border-emerald-800/80 mt-4 flex items-center justify-between">
            <span class="text-[11px] text-accent-yellow font-medium flex items-center gap-1">
              <i class="fa-solid fa-wifi"></i> {{ ($contentBlocks['copy.blade_home']['text_133'] ?? 'RFID, barcode, atau QR') }}
            </span>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_281'] ?? '/kios-presensi', '/kios-presensi') }}" class="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow transition flex items-center gap-1">
              <span>{{ ($contentBlocks['copy.blade_home']['text_134'] ?? 'Buka Kios') }}</span> <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
          </div>
        </div>
        @endif

      </div>

    </div>
  </section>
  @endif

  <!-- ================= PENDIDIK & TENAGA KEPENDIDIKAN (TEASER RINGKAS KE GURU.PHP) ================= -->
  <section class="py-7 lg:py-8 bg-slate-50 border-b border-slate-200">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="bg-gradient-to-r from-emerald-900 via-kemenag-900 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-lg border border-emerald-500/30 flex flex-col md:flex-row items-center justify-between gap-6 relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-44 h-44 bg-accent-gold/15 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex items-center gap-4 sm:gap-5 text-center md:text-left flex-col md:flex-row">
          <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white/10 text-accent-yellow border border-white/20 flex items-center justify-center text-2xl sm:text-3xl shrink-0 shadow-inner">
            <i class="fa-solid fa-chalkboard-user"></i>
          </div>
          <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-[10px] font-extrabold uppercase mb-1">
              {{ ($contentBlocks['copy.blade_home']['text_135'] ?? 'Guru dan staf') }}
            </div>
            <h3 class="text-base sm:text-xl font-extrabold text-white tracking-tight">
              {{ ($contentBlocks['copy.blade_home']['text_136'] ?? 'Direktori Guru & Tenaga Kependidikan') }}
            </h3>
            <p class="text-xs sm:text-sm text-emerald-100/90 mt-0.5 max-w-2xl">
              {{ ($contentBlocks['copy.blade_home']['text_137'] ?? 'Kenali guru dan tenaga kependidikan yang bertugas di sekolah.') }}
            </p>
          </div>
        </div>

        <div class="shrink-0 w-full md:w-auto text-center">
          <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_256'] ?? '/direktori-gtk', '/direktori-gtk') }}" class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-accent-gold via-amber-400 to-accent-gold hover:from-amber-400 hover:to-amber-500 text-slate-950 font-extrabold px-5 py-3 rounded-xl shadow-lg hover:scale-105 transition-all text-xs sm:text-sm w-full md:w-auto">
            <span>{{ ($contentBlocks['copy.blade_home']['text_138'] ?? 'Direktori Lengkap Dewan Guru') }}</span>
            <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= PEMINATAN & KURIKULUM MERDEKA ================= -->
  @php
    $programItems = $programsSection['items'] ?? [];
    $programsVisible = $programItems !== [];
  @endphp
  @if ($programsVisible)
  <section id="akademik" class="py-7 lg:py-8 bg-white border-b border-slate-200">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="text-center max-w-2xl mx-auto mb-5">
        <span class="text-xs font-bold text-kemenag-700 uppercase tracking-widest">{{ $programsSection['eyebrow'] ?? ($contentBlocks['copy.blade_home']['text_139'] ?? 'Program belajar') }}</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $programsSection['title'] ?? ($contentBlocks['copy.blade_home']['text_140'] ?? 'Program Sekolah') }}</h2>
        <p class="text-slate-600 text-xs sm:text-sm mt-1">{{ $programsSection['subtitle'] ?? ($contentBlocks['copy.blade_home']['text_141'] ?? 'Program yang diterbitkan sekolah.') }}</p>
      </div>

      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                  @foreach ($programItems as $program)
            <div class="bg-white rounded-2xl p-5 border border-slate-200 hover:border-emerald-500 shadow-sm hover:shadow-md transition flex flex-col justify-between">
              <div>
                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg mb-3">
                  <i class="{{ $program['icon'] ?? 'fa-solid fa-graduation-cap' }}"></i>
                </div>
                @if (!empty($program['badge']))
                  <span class="text-[10px] font-bold uppercase text-emerald-700 tracking-wider">{{ $program['badge'] }}</span>
                @endif
                <h3 class="text-base font-bold text-slate-900 mt-0.5 mb-2">{{ $program['title'] ?? '' }}</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                  {{ $program['subtitle'] ?? ($program['body'] ?? '') }}
                </p>
              </div>
              @if (!empty($program['link_url']))
                <div class="pt-4 border-t border-slate-100 mt-4 text-[11px] text-slate-700">
                  <a href="{{ $safeUrl($program['link_url'], '#akademik') }}" class="font-bold text-kemenag-700 hover:text-kemenag-800 inline-flex items-center gap-1">
                    {{ __('public.common.learn_more') }} <i class="fa-solid fa-arrow-right text-[10px]"></i>
                  </a>
                </div>
              @endif
            </div>
          @endforeach
      </div>
    </div>
  </section>
  @endif

  <!-- ================= SARANA & PRASARANA ================= -->
  @php

    $facilityItems = $facilitiesSection['items'] ?? [];
  @endphp
  @if ($facilityItems !== [])
  <section id="fasilitas" class="py-7 lg:py-8 bg-white border-b border-slate-200">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="text-center max-w-2xl mx-auto mb-5">
        <span class="text-xs font-bold text-kemenag-700 uppercase tracking-widest">{{ $facilitiesSection['eyebrow'] ?? ($contentBlocks['copy.blade_home']['text_162'] ?? 'Fasilitas') }}</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $facilitiesSection['title'] ?? ($contentBlocks['copy.blade_home']['text_163'] ?? 'Sarana & Prasarana Madrasah') }}</h2>
      </div>

      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        @foreach ($facilityItems as $facility)
          @php
            $facilityUrl = isset($safeUrl) ? $safeUrl($facility['link_url'] ?? '', '') : trim((string) ($facility['link_url'] ?? ''));
          @endphp
          @if ($facilityUrl !== '' && $facilityUrl !== '#')
            <a href="{{ $facilityUrl }}" class="bg-slate-50 p-5 rounded-2xl border border-slate-200 hover:border-kemenag-600 transition block group">
              <div class="w-10 h-10 rounded-xl bg-emerald-100 text-kemenag-700 flex items-center justify-center text-lg mb-3 group-hover:bg-kemenag-700 group-hover:text-white transition">
                <i class="{{ $facility['icon'] ?? 'fa-solid fa-building' }}"></i>
              </div>
              <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-kemenag-700 transition flex items-center justify-between">
                <span>{{ $facility['title'] ?? '' }}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-xs text-slate-400"></i>
              </h3>
              <p class="text-xs text-slate-600 leading-relaxed">{{ $facility['subtitle'] ?? ($facility['body'] ?? '') }}</p>
            </a>
          @else
            <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200 hover:border-kemenag-600 transition">
              <div class="w-10 h-10 rounded-xl bg-emerald-100 text-kemenag-700 flex items-center justify-center text-lg mb-3">
                <i class="{{ $facility['icon'] ?? 'fa-solid fa-building' }}"></i>
              </div>
              <h3 class="font-bold text-slate-900 text-base mb-1">{{ $facility['title'] ?? '' }}</h3>
              <p class="text-xs text-slate-600 leading-relaxed">{{ $facility['subtitle'] ?? ($facility['body'] ?? '') }}</p>
            </div>
          @endif
        @endforeach
      </div>
    </div>
  </section>
  @endif

  <!-- ================= WARTA & BERITA TERKINI ================= -->
  @php
    $newsVisible = $useTables ? ($newsSection !== null) : (($newsBlock['visible'] ?? true) !== false);
  @endphp
  @if ($newsVisible)
  <section id="berita" class="py-7 lg:py-8 bg-slate-50 border-b border-slate-200">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-5 gap-3">
        <div>
          <span class="text-xs font-bold text-kemenag-700 uppercase tracking-widest">{{ $newsSection['eyebrow'] ?? ($contentBlocks['copy.blade_home']['text_171'] ?? 'Kabar Madrasah') }}</span>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $newsSection['title'] ?? ($contentBlocks['copy.blade_home']['text_172'] ?? 'Warta & Agenda Terkini') }}</h2>
        </div>
        <a href="{{ $safeUrl($newsSection['cta_url'] ?? ($contentBlocks['copy.blade_home']['href_282'] ?? '/berita'), '/berita') }}" class="text-xs font-bold text-kemenag-700 hover:text-kemenag-800 flex items-center gap-1">
          {{ $newsSection['cta_label'] ?? ($contentBlocks['copy.blade_home']['text_173'] ?? 'Semua Berita') }} <i class="fa-solid fa-arrow-right"></i>
        </a>
      </div>

      <div class="grid md:grid-cols-3 gap-5">
        @forelse ($news as $article)
          <article class="bg-white rounded-2xl overflow-hidden shadow-sm border border-slate-200 hover:border-kemenag-500 hover:shadow-md transition flex flex-col justify-between">
            <div>
              @if ($photo = $article['photos'][0] ?? null)
                <div class="h-44 overflow-hidden relative">
                  <img src="{{ $safeUrl($photo['url']) }}" alt="{{ $photo['caption'] ?: $article['title'] }}" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition duration-500">
                </div>
              @endif
              <div class="p-5">
                <time datetime="{{ $article['published_at'] }}" class="text-[11px] text-slate-500">
                  <i class="fa-regular fa-calendar text-kemenag-600" aria-hidden="true"></i>
                  {{ \Illuminate\Support\Carbon::parse($article['published_at'])->locale('id')->translatedFormat('j M Y') }}
                </time>
                <h3 class="font-bold text-slate-900 text-base leading-snug">{{ $article['title'] }}</h3>
                <p class="text-xs text-slate-600 mt-2 line-clamp-2">{{ $article['excerpt'] }}</p>
              </div>
            </div>
            <div class="px-5 pb-5">
              <a href="{{ route('core.news.public.show', $article['slug']) }}" class="text-xs font-bold text-kemenag-700 hover:text-kemenag-800 flex items-center gap-1">
                {{ ($contentBlocks['copy.blade_home']['text_174'] ?? 'Baca Selengkapnya') }} <i class="fa-solid fa-angle-right" aria-hidden="true"></i>
              </a>
            </div>
          </article>
        @empty
            <p class="col-span-full text-sm text-slate-500">{{ $newsSection['options']['empty_message'] ?? ($newsSection['empty_message'] ?? ($newsBlock['empty_message'] ?? __('public.common.empty_news'))) }}</p>
        @endforelse
      </div>
    </div>
  </section>
  @endif

  <!-- ================= PRESTASI SISWA MADRASAH ================= -->
  @php
    $achievementsVisible = $useTables ? ($achievementsSection !== null) : (($achievementsBlock['visible'] ?? true) !== false);
  @endphp
  @if ($achievementsVisible)
  <section id="prestasi" class="py-7 lg:py-8 bg-white border-b border-slate-200">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="text-center max-w-2xl mx-auto mb-5">
        <span class="text-xs font-bold text-kemenag-700 uppercase tracking-widest">{{ $achievementsSection['eyebrow'] ?? ($contentBlocks['copy.blade_home']['text_190'] ?? 'Prestasi') }}</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $achievementsSection['title'] ?? (($contentBlocks['copy.blade_home']['text_191'] ?? 'Prestasi Siswa') . ' ' . ($contentBlocks['copy.blade_home']['text_192'] ?? 'Madrasah')) }}</h2>
        <p class="text-slate-600 text-xs sm:text-sm mt-1">{{ $achievementsSection['subtitle'] ?? ($contentBlocks['copy.blade_home']['text_193'] ?? 'Capaian siswa yang diterbitkan sekolah.') }}</p>
      </div>

      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        @forelse (($achievements ?? []) as $achievement)
          <a href="{{ route('core.news.public.show', $achievement['slug']) }}" class="bg-slate-50 rounded-2xl p-5 border border-slate-200 hover:border-amber-400 shadow-sm transition flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between mb-3">
                <i class="fa-solid fa-medal text-amber-500" aria-hidden="true"></i>
                <time class="text-[11px] font-bold text-slate-400" datetime="{{ $achievement['published_at'] }}">{{ \Illuminate\Support\Carbon::parse($achievement['published_at'])->format('Y') }}</time>
              </div>
              @if ($achievement['photo_url'])
                <div class="h-32 rounded-xl overflow-hidden mb-3 border border-slate-200/60 bg-white"><img src="{{ $safeUrl($achievement['photo_url']) }}" alt="{{ $achievement['title'] }}" loading="lazy" class="w-full h-full object-cover"></div>
              @endif
              <h3 class="font-bold text-slate-900 text-base">{{ $achievement['title'] }}</h3>
              <p class="text-xs text-slate-600 mt-2">{{ $achievement['excerpt'] }}</p>
            </div>
          </a>
        @empty
            <p class="col-span-full text-sm text-slate-500">{{ $achievementsSection['options']['empty_message'] ?? ($achievementsSection['empty_message'] ?? ($achievementsBlock['empty_message'] ?? __('public.common.empty_achievements'))) }}</p>
        @endforelse
      </div>
    </div>
  </section>
  @endif

  <!-- ================= GALERI & KEGIATAN MADRASAH ================= -->
  @php
    $galleryVisible = $useTables ? ($gallerySection !== null) : (($galleryBlock['visible'] ?? true) !== false);
  @endphp
  @if ($galleryVisible)
  <section id="galeri" class="pt-7 lg:pt-8 pb-4 bg-slate-50">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="text-center max-w-2xl mx-auto mb-5">
        <span class="text-xs font-bold text-kemenag-700 uppercase tracking-widest">{{ $gallerySection['eyebrow'] ?? ($contentBlocks['copy.blade_home']['text_210'] ?? 'Galeri') }}</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $gallerySection['title'] ?? ($contentBlocks['copy.blade_home']['text_211'] ?? 'Galeri & Kegiatan Madrasah') }}</h2>
        <p class="text-slate-600 text-xs sm:text-sm mt-1">{{ $gallerySection['subtitle'] ?? ($contentBlocks['copy.blade_home']['text_212'] ?? 'Foto kegiatan yang diterbitkan sekolah.') }}</p>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @forelse ($gallery as $album)
          <button type="button" class="group relative rounded-2xl overflow-hidden shadow-sm h-48 sm:h-56 cursor-pointer text-left" data-open-dialog="lightboxModal" aria-haspopup="dialog" data-image="{{ $safeUrl($album['url']) }}" data-caption="{{ $album['caption'] ?: $album['title'] }}">
            <img src="{{ $safeUrl($album['url']) }}" alt="{{ $album['title'] }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
            <span class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-3">
              <span class="text-white text-xs font-semibold line-clamp-1">{{ $album['title'] }}</span>
            </span>
          </button>
        @empty
            <p class="col-span-full text-sm text-slate-500">{{ $gallerySection['options']['empty_message'] ?? ($gallerySection['empty_message'] ?? ($galleryBlock['empty_message'] ?? 'Belum ada foto kegiatan yang diterbitkan.')) }}</p>
        @endforelse
      </div>
    </div>
  </section>
  @endif

  <!-- ================= FORMULIR & PENDAFTARAN PPDB ================= -->
  @php
    $ppdbVisible = $useTables ? ($ppdbSection !== null) : (($ppdbBlock['visible'] ?? true) !== false);
    $spmbBadgeLabel = __('public.home.spmb_' . ($spmbSummary['status'] ?? 'closed'));
  @endphp
  @if ($ppdbVisible)
  <section id="ppdb" class="pt-6 lg:pt-8 pb-10 lg:pb-12 bg-gradient-to-br from-kemenag-950 via-kemenag-900 to-kemenag-950 text-white border-b border-kemenag-800">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="grid lg:grid-cols-12 gap-8 items-center">

        <!-- Info PPDB Left -->
        <div class="lg:col-span-6 space-y-4">
                      <div class="inline-flex items-center gap-2 bg-amber-500 text-slate-950 text-xs font-extrabold px-3.5 py-1.5 rounded-full uppercase tracking-wider shadow-sm">
              <i class="fa-solid fa-graduation-cap"></i> {{ $ppdbSection['eyebrow'] ?? ($contentBlocks['copy.blade_home']['text_225'] ?? 'Penerimaan Peserta Didik Baru') }} · {{ $spmbBadgeLabel }}
            </div>
            <h2 class="text-lg sm:text-xl md:text-2xl lg:text-[22px] xl:text-[25px] font-extrabold font-sans text-white tracking-tight leading-snug">
              {{ $ppdbSection['title'] ?? ('Penerimaan Siswa Baru ' . $schoolName) }}            </h2>
            <p class="text-emerald-100 text-xs sm:text-sm leading-relaxed">
              {{ $ppdbSection['subtitle'] ?? ($contentBlocks['copy.blade_home']['text_226'] ?? 'Lihat jadwal dan jalur pendaftaran, pantau hasil seleksi, atau periksa informasi daftar ulang di portal PPDB.') }}
            </p>

          <!-- Tautan alumni -->
          <div class="p-3.5 rounded-2xl bg-kemenag-900/90 border border-emerald-500/40 flex items-center justify-between gap-3 shadow-inner">
            <div class="flex items-center gap-3">
              <div class="w-9 h-9 rounded-xl bg-accent-gold text-slate-900 flex items-center justify-center font-bold text-base shrink-0">
                <i class="fa-solid fa-user-graduate"></i>
              </div>
              <div>
                <span class="text-xs font-bold text-white block">{{ ($contentBlocks['copy.blade_home']['text_227'] ?? 'Jejaring Alumni Madrasah') }}</span>
                <span class="text-[11px] text-emerald-200">{{ ($contentBlocks['copy.blade_home']['text_228'] ?? 'Direktori dan tracer study alumni') }}</span>
              </div>
            </div>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_266'] ?? '/alumni', '/alumni') }}" class="text-accent-yellow hover:text-white text-xs font-bold underline shrink-0">
              {{ ($contentBlocks['copy.blade_home']['text_229'] ?? 'Lihat Alumni') }}
            </a>
          </div>
        </div>

        <!-- Informasi pendaftaran -->
        <div class="lg:col-span-6">
            <div class="bg-white text-slate-800 p-6 sm:p-7 rounded-3xl shadow-2xl border border-amber-400/40 relative overflow-hidden">
              <div class="flex items-center gap-3.5 mb-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 text-xl font-bold shrink-0 shadow-sm">
                  <i class="fa-solid fa-clipboard-check"></i>
                </div>
                <div>
                  <h3 class="text-base sm:text-lg font-extrabold text-slate-900 leading-snug">{{ ($contentBlocks['copy.blade_home']['text_233'] ?? 'Pendaftaran PPDB') }}</h3>
                  <p class="text-xs text-slate-500">{{ ($contentBlocks['copy.blade_home']['text_234'] ?? 'Informasi & Layanan Calon Siswa Baru') }}</p>
                </div>
              </div>

              <!-- Banner Notice -->
              <div class="p-3.5 rounded-2xl bg-amber-50/90 border border-amber-200/90 mb-4">
                <div class="flex items-start gap-2.5">
                  <i class="fa-solid fa-circle-info text-amber-600 text-sm mt-0.5 shrink-0"></i>
                  <p class="text-xs text-amber-950 leading-relaxed font-medium">
                    {{ ($contentBlocks['copy.blade_home']['text_235'] ?? 'Lihat periode, jalur, kuota, dan status pendaftaran pada') }} <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_252'] ?? '/ppdb', '/ppdb') }}" class="font-extrabold underline">{{ ($contentBlocks['copy.blade_home']['text_236'] ?? 'portal PPDB') }}</a>.
                  </p>
                </div>
              </div>

              <!-- Quick Action Links -->
              <div class="space-y-2.5">
                <!-- Cek Pengumuman Kelulusan -->
                <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_267'] ?? '/layanan/kelulusan', '/layanan/kelulusan') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition group">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs font-bold group-hover:scale-105 transition">
                      <i class="fa-solid fa-award"></i>
                    </div>
                    <div>
                      <span class="text-xs font-bold text-slate-900 group-hover:text-emerald-800 block">{{ ($contentBlocks['copy.blade_home']['text_237'] ?? 'Pengumuman Kelulusan Seleksi') }}</span>
                      <span class="text-[11px] text-slate-500">{{ ($contentBlocks['copy.blade_home']['text_238'] ?? 'Cek status penerimaan berkas & hasil seleksi') }}</span>
                    </div>
                  </div>
                  <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition"></i>
                </a>

                <!-- Portal Login Siswa Terdaftar -->
                <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_302'] ?? '/login', '/login') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition group">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs font-bold group-hover:scale-105 transition">
                      <i class="fa-solid fa-right-to-bracket"></i>
                    </div>
                    <div>
                      <span class="text-xs font-bold text-slate-900 group-hover:text-emerald-800 block">{{ ($contentBlocks['copy.blade_home']['text_239'] ?? 'Portal Login Siswa Terdaftar') }}</span>
                      <span class="text-[11px] text-slate-500">{{ ($contentBlocks['copy.blade_home']['text_240'] ?? 'Cetak bukti pendaftaran, konfirmasi & daftar ulang') }}</span>
                    </div>
                  </div>
                  <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition"></i>
                </a>

                <!-- Helpdesk Bantuan PPDB -->
                <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_279'] ?? '/kontak', '/kontak') }}" class="flex items-center justify-between p-3 rounded-xl bg-gradient-to-r from-emerald-700 to-emerald-800 hover:from-emerald-800 hover:to-emerald-900 text-white font-bold transition shadow-md shadow-emerald-800/20">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-white/20 text-white flex items-center justify-center text-sm font-bold">
                      <i class="fa-solid fa-comments text-base"></i>
                    </div>
                    <div>
                      <span class="text-xs font-extrabold text-white block">{{ ($contentBlocks['copy.blade_home']['text_241'] ?? 'Layanan Konsultasi & Helpdesk PPDB') }}</span>
                      <span class="text-[11px] text-emerald-100">{{ ($contentBlocks['copy.blade_home']['text_242'] ?? 'Lihat kanal bantuan pendaftaran') }}</span>
                    </div>
                  </div>
                  <i class="fa-solid fa-arrow-up-right-from-square text-xs text-emerald-200"></i>
                </a>
              </div>

              <!-- Footer Info -->
              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span>{{ ($contentBlocks['copy.blade_home']['text_243'] ?? 'Informasi Pendaftaran Mendatang:') }}</span>
                <button type="button" data-open-dialog="downloadModal" aria-haspopup="dialog" class="text-kemenag-700 hover:underline font-semibold flex items-center gap-1">
                  <i class="fa-solid fa-file-pdf"></i> {{ ($contentBlocks['copy.blade_home']['text_244'] ?? 'Unduh Brosur') }}
                </button>
              </div>
            </div>
                  </div>

      </div>
    </div>
  </section>
  @endif

  <!-- ================= KONTAK & PETA LOKASI ================= -->
  @if (($contactBlock['visible'] ?? true) !== false)
  <section id="kontak" class="py-7 lg:py-8 bg-white border-b border-slate-200">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-8 lg:px-12">
      <div class="grid lg:grid-cols-12 gap-6">

        <div class="lg:col-span-5 space-y-4">
          <span class="text-xs font-bold text-kemenag-700 uppercase tracking-widest">{{ ($contentBlocks['copy.blade_home']['text_245'] ?? 'Hubungi Kami') }}</span>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $schoolName }}</h2>
          <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
            {{ ($contentBlocks['copy.blade_home']['text_246'] ?? 'Kami siap melayani kebutuhan informasi pendidikan putra-putri Anda. Silakan berkunjung pada hari dan jam kerja madrasah.') }}
          </p>

          <div class="space-y-3 text-xs text-slate-700 pt-2">
            <div class="flex items-start gap-3">
              <div class="w-8 h-8 rounded-lg bg-emerald-100 text-kemenag-700 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-map-location-dot"></i>
              </div>
              <div>
                <strong class="block text-slate-900 font-bold">{{ ($contentBlocks['copy.blade_home']['text_247'] ?? 'Alamat Lengkap:') }}</strong>
                <span>{{ ($profile['address'] ?? null) ?: 'Alamat madrasah belum tersedia' }}</span>
              </div>
            </div>

            <div class="flex items-start gap-3">
              <div class="w-8 h-8 rounded-lg bg-emerald-100 text-kemenag-700 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-phone"></i>
              </div>
              <div>
                <strong class="block text-slate-900 font-bold">{{ ($contentBlocks['copy.blade_home']['text_248'] ?? 'Telepon & PTSP:') }}</strong>
                <span>{{ ($profile['phone'] ?? null) ?: 'Telepon madrasah belum tersedia' }}</span>
              </div>
            </div>

            <div class="flex items-start gap-3">
              <div class="w-8 h-8 rounded-lg bg-emerald-100 text-kemenag-700 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-clock"></i>
              </div>
              <div>
                <strong class="block text-slate-900 font-bold">{{ ($contentBlocks['copy.blade_home']['text_249'] ?? 'Jam Layanan Kantor:') }}</strong>
                <span>{{ ($profile['service_hours'] ?? null) ?: 'Jam layanan belum tersedia' }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Google Maps setempat -->
        <div class="lg:col-span-7 rounded-3xl overflow-hidden shadow-sm border border-slate-200 h-80 sm:h-96 bg-slate-100 relative group flex flex-col">
          <div class="absolute top-3 left-3 right-3 z-10 flex items-center justify-between pointer-events-none">
            <span class="bg-white/95 backdrop-blur-md px-3 py-1.5 rounded-xl shadow-md text-xs font-bold text-slate-800 border border-slate-200 flex items-center gap-1.5 pointer-events-auto">
              <i class="fa-solid fa-map-pin text-kemenag-600"></i> Lokasi {{ $schoolName }}            </span>
            <a href="{{ $safeUrl($contentBlocks['copy.blade_home']['href_279'] ?? '/kontak', '/kontak') }}" class="bg-kemenag-700 hover:bg-kemenag-800 text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-md transition flex items-center gap-1.5 pointer-events-auto">
              <span>{{ ($contentBlocks['copy.blade_home']['text_250'] ?? 'Informasi Kontak') }}</span>
              <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
          </div>
          <img src="{{ $safeUrl(($contentBlocks['copy.blade_home']['src_270'] ?? '/madrasah-theme/images/campus.webp')) }}" alt="{{ ($contentBlocks['copy.blade_home']['alt_303'] ?? 'Ilustrasi lingkungan madrasah, dibuat dengan AI') }}" class="w-full h-full object-cover" loading="lazy">
        </div>

      </div>
    </div>
  </section>
  @endif

  </main>
@endsection
