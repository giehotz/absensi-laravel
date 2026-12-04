<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Manajemen Ujian') - {{ config('app.name', 'Sistem Ujian') }}</title>
    @php
        $schoolSetting = \App\Models\AttendanceSetting::first();
        $authUser = Auth::user();
        $isPanitiaOrAdmin = $authUser && ($authUser->isAdmin() || $authUser->isKepala() || $authUser->isPanitiaUjian());
        $canManageCbt = $authUser && ($authUser->isAdmin() || $authUser->isPanitiaUjian());
        $backRoute = ($authUser && ($authUser->isAdmin() || $authUser->isKepala())) ? route('admin.dashboard') : route('guru.dashboard');
        $backLabel = ($authUser && ($authUser->isAdmin() || $authUser->isKepala())) ? 'Panel Utama Admin' : 'Panel Utama Guru';
    @endphp
    @if(!empty($schoolSetting?->favicon) && \Illuminate\Support\Facades\Storage::disk('public')->exists($schoolSetting->favicon))
        <link rel="icon" href="{{ asset('storage/' . $schoolSetting->favicon) }}">
    @elseif(!empty($schoolSetting?->logo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($schoolSetting->logo))
        <link rel="icon" href="{{ asset('storage/' . $schoolSetting->logo) }}">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|space-grotesk:600,700" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('vendor/katex/katex.min.css') }}">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F0F3F8;
            background-image: radial-gradient(#CBD5E1 1.5px, transparent 1.5px);
            background-size: 24px 24px;
        }
        .font-heading {
            font-family: 'Space Grotesk', sans-serif;
        }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: #0F172A; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: #475569; }
        .cbt-prose img { max-width: 100%; height: auto; border-radius: 4px; }
        .cbt-prose table { border-collapse: collapse; }
        .cbt-prose table td, .cbt-prose table th { border: 1px solid #cbd5e1; padding: 0.35rem 0.5rem; }
        .cbt-prose p { margin: 0.25rem 0; }
        .cbt-clamp { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    </style>
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script>
        if (typeof Swal === 'undefined') {
            document.write('<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"><\/script>');
        }
    </script>
    @stack('styles')
</head>
<body class="min-h-screen text-slate-900 flex antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2.5 focus:bg-[#FFD43B] focus:text-black focus:font-black focus:border-2 focus:border-black focus:rounded-lg focus:shadow-[3px_3px_0px_0px_#000]">
        Lewati ke konten utama
    </a>

    <!-- Mobile Sidebar Backdrop -->
    <div id="mobileBackdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/70 z-40 hidden transition-opacity lg:hidden"></div>

    <!-- Sidebar Terpadu Portal Manajemen Ujian (SAS + CBT) -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0F172A] border-r-4 border-black flex flex-col justify-between transition-all duration-300 ease-in-out -translate-x-full lg:translate-x-0 shadow-[4px_0px_0px_0px_rgba(0,0,0,0.2)]">
        <div class="flex flex-col h-full overflow-hidden">
            <!-- Sidebar Header -->
            <div class="h-20 border-b-4 border-black px-5 flex items-center justify-between bg-[#1E293B] shrink-0">
                <a href="{{ $isPanitiaOrAdmin ? route('ujian.dashboard') : route('cbt.manage.index') }}" class="flex items-center gap-3 group">
                    @if(!empty($schoolSetting?->logo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($schoolSetting->logo))
                        <div class="w-10 h-10 rounded-lg border-2 border-black bg-white p-1 flex items-center justify-center shrink-0 shadow-[2px_2px_0px_0px_#000]">
                            <img src="{{ asset('storage/' . $schoolSetting->logo) }}" alt="Logo" class="max-w-full max-h-full object-contain">
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-lg border-2 border-black bg-[#5294FF] text-white flex items-center justify-center shrink-0 shadow-[2px_2px_0px_0px_#000]">
                            @include('partials._sidebar-icon', ['name' => 'academic-cap', 'sidebarIconClass' => 'w-5 h-5'])
                        </div>
                    @endif
                    <div class="min-w-0">
                        <span class="font-heading font-black text-sm text-white block truncate tracking-tight">PORTAL UJIAN</span>
                        <span class="text-[10px] font-bold text-[#FFD43B] uppercase tracking-wider block truncate">SAS &amp; CBT Terpadu</span>
                    </div>
                </a>
                <button type="button" onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation Links (6 Grup Kronologis) -->
            <nav id="sidebarNav" class="flex-1 overflow-y-auto sidebar-scroll px-3.5 py-4 space-y-4">
                {{-- Ringkasan --}}
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">Ringkasan</div>
                    <div class="space-y-1">
                        @if($isPanitiaOrAdmin)
                            <a href="{{ route('ujian.dashboard') }}"
                               class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                               {{ request()->routeIs('ujian.dashboard') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                @include('partials._sidebar-icon', ['name' => 'dashboard'])<span>Beranda Portal Ujian</span>
                            </a>
                        @endif
                        <a href="{{ route('cbt.manage.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.index') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'cbt'])<span>Command Center CBT</span>
                        </a>
                    </div>
                </div>

                @if($isPanitiaOrAdmin)
                {{-- 1. Persiapan & Master --}}
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">1. Persiapan &amp; Master</div>
                    <div class="space-y-1">
                        <a href="{{ route('ujian.jenis.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('ujian.jenis.*') || request()->routeIs('ujian.periode.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'tag'])<span>Jenis &amp; Periode Ujian</span>
                        </a>
                        <a href="{{ route('ujian.ruang.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('ujian.ruang.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'building'])<span>Master Ruang &amp; Sesi</span>
                        </a>
                        <a href="{{ route('ujian.kartu.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('ujian.kartu.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'id-card'])<span>Peserta &amp; Cetak Kartu</span>
                        </a>
                    </div>
                </div>
                @endif

                {{-- 2. Bank Soal (CBT) --}}
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">2. Bank Soal (CBT)</div>
                    <div class="space-y-1">
                        <a href="{{ route('cbt.manage.bank-soal.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.bank-soal.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'book'])<span>Bank Soal &amp; Import</span>
                        </a>
                    </div>
                </div>

                @if($isPanitiaOrAdmin)
                {{-- 3. Penjadwalan --}}
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">3. Penjadwalan</div>
                    <div class="space-y-1">
                        <a href="{{ route('ujian.jadwal.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('ujian.jadwal.*', 'cbt.manage.jadwal.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'calendar'])<span>Jadwal Ujian &amp; CBT</span>
                        </a>
                        <a href="{{ route('ujian.pengawas.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('ujian.pengawas.*') && !request()->routeIs('ujian.pengawas.presensi.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'shield'])<span>Jadwal Pengawas Ruang</span>
                        </a>
                    </div>
                </div>
                @endif

                {{-- 4. Pelaksanaan --}}
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">4. Pelaksanaan</div>
                    <div class="space-y-1">
                        @if($isPanitiaOrAdmin)
                            <a href="{{ route('cbt.manage.token.index') }}"
                               class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                               {{ request()->routeIs('cbt.manage.token.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                @include('partials._sidebar-icon', ['name' => 'key'])<span>Token Ujian</span>
                            </a>
                        @endif
                        <a href="{{ route('cbt.manage.monitoring.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.monitoring.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'signal'])<span>Monitoring &amp; Reset</span>
                        </a>
                        @if($isPanitiaOrAdmin)
                            <a href="{{ route('ujian.pengawas.presensi.index') }}"
                               class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                               {{ request()->routeIs('ujian.pengawas.presensi.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                @include('partials._sidebar-icon', ['name' => 'clipboard'])<span>Presensi Pengawas</span>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- 5. Penilaian & Arsip --}}
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">5. Penilaian &amp; Arsip</div>
                    <div class="space-y-1">
                        <a href="{{ route('cbt.manage.nilai.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.nilai.*', 'cbt.manage.koreksi.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'check'])<span>Nilai, Koreksi &amp; Katrol</span>
                        </a>
                        <a href="{{ route('cbt.manage.analisis.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.analisis.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'chart'])<span>Analisis Butir Soal</span>
                        </a>
                        <a href="{{ route('cbt.manage.rekap.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.rekap.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'archive'])<span>Rekap Nilai &amp; Excel</span>
                        </a>
                    </div>
                </div>

                @if($isPanitiaOrAdmin)
                {{-- 6. Administrasi & Cetak --}}
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">6. Administrasi &amp; Cetak</div>
                    <div class="space-y-1">
                        <a href="{{ route('ujian.pengaturan-ttd.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('ujian.pengaturan-ttd.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'pencil'])<span>Pengaturan Kop &amp; TTD</span>
                        </a>
                        <a href="{{ route('ujian.administrasi.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('ujian.administrasi.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            @include('partials._sidebar-icon', ['name' => 'folder'])<span>Administrasi &amp; Cetak</span>
                        </a>
                    </div>
                </div>
                @endif

                {{-- Kembali ke Dashboard Utama --}}
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">Navigasi</div>
                    <div class="space-y-1">
                        <a href="{{ $backRoute }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs font-bold text-slate-300 border-2 border-transparent hover:bg-slate-800/90 hover:text-white hover:border-slate-700 cursor-pointer">
                            <svg class="w-4 h-4 shrink-0 text-[#FFD43B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                            </svg>
                            <span>← {{ $backLabel }}</span>
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-3 border-t-4 border-black bg-[#1E293B] shrink-0 space-y-2.5">
                <div class="flex items-center gap-2.5 p-2 bg-[#0F172A] border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000]">
                    <div class="w-8 h-8 rounded-md bg-[#5294FF] border-2 border-black flex items-center justify-center font-bold text-xs text-white shrink-0 shadow-[1px_1px_0px_0px_#000]">
                        @include('partials._sidebar-icon', ['name' => 'academic-cap', 'sidebarIconClass' => 'w-4 h-4'])
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold text-white truncate">{{ $authUser?->name }}</div>
                        <div class="text-[10px] font-semibold text-[#FFD43B] flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#20C997]"></span>
                            <span class="truncate">{{ $authUser?->teacher?->activePanitiaUjianRole() ?: strtoupper($authUser?->role ?? 'USER') }}</span>
                        </div>
                    </div>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold text-xs border-2 border-black shadow-[2px_2px_0px_0px_#000] active:translate-x-0.5 active:translate-y-0.5 transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
        <!-- Topbar -->
        <header class="h-20 bg-white border-b-4 border-black px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30 shadow-[0_4px_0_0_rgba(0,0,0,0.06)]">
            <div class="flex items-center gap-4">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg border-2 border-black bg-white shadow-[2px_2px_0px_0px_#000] active:translate-x-0.5 active:translate-y-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline-block text-xl">🎓</span>
                    <div>
                        <h2 class="font-heading font-black text-sm sm:text-base text-slate-900 tracking-tight leading-tight">
                            @yield('heading', 'Portal Manajemen Ujian')
                        </h2>
                        <span class="text-[11px] font-semibold text-slate-500">
                            {{ $schoolSetting?->school_name ?? config('app.name', 'Madrasah') }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ $backRoute }}"
                   class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border-2 border-black bg-white hover:bg-slate-100 font-bold text-xs shadow-[2px_2px_0px_0px_#000] active:translate-x-0.5 active:translate-y-0.5 transition-all">
                    <span>←</span>
                    <span>{{ $backLabel }}</span>
                </a>
                <div class="flex items-center gap-2 pl-3 border-l-2 border-slate-200">
                    <div class="w-9 h-9 rounded-lg border-2 border-black bg-[#FFD43B] flex items-center justify-center font-black text-xs shadow-[1.5px_1.5px_0px_0px_#000]">
                        {{ strtoupper(substr($authUser?->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="hidden md:block text-left">
                        <div class="text-xs font-black text-slate-900 leading-none truncate max-w-[150px]">{{ $authUser?->name }}</div>
                        <div class="text-[10px] font-bold text-blue-600 mt-1">Portal Ujian</div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content Area -->
        <main id="main-content" tabindex="-1" class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto focus:outline-none">
            @include('partials._impersonation-banner')
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('vendor/katex/katex.min.js') }}"></script>
    <script src="{{ asset('vendor/katex/contrib/auto-render.min.js') }}"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('mobileBackdrop');
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }
        function toggleCbtSidebar() { toggleSidebar(); }

        function renderCbtMath(root) {
            if (typeof renderMathInElement !== 'function') return;
            renderMathInElement(root || document.body, {
                delimiters: [
                    {left: '$$', right: '$$', display: true},
                    {left: '$', right: '$', display: false},
                    {left: '\\(', right: '\\)', display: false},
                    {left: '\\[', right: '\\]', display: true}
                ],
                throwOnError: false
            });
        }

        document.addEventListener('DOMContentLoaded', function () { renderCbtMath(document.body); });

        @if(session('success'))
            if (typeof Swal !== 'undefined') {
                Swal.fire({icon: 'success', title: 'Berhasil!', text: @json(session('success')), confirmButtonColor: '#20C997', timer: 3200, timerProgressBar: true});
            }
        @endif

        @if(session('error'))
            if (typeof Swal !== 'undefined') {
                Swal.fire({icon: 'error', title: 'Gagal!', text: @json(session('error')), confirmButtonColor: '#FF6B6B'});
            }
        @endif

        @if($errors->any())
            if (typeof Swal !== 'undefined') {
                Swal.fire({icon: 'error', title: 'Periksa kembali', text: @json(implode("\n", $errors->all())), confirmButtonColor: '#FF6B6B'});
            }
        @endif
    </script>
    @include('partials._neo-dialogs')
    @stack('scripts')
</body>
</html>
