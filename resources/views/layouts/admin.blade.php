<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') - Absensi Siswa</title>
    @if(!empty($schoolSetting->favicon) && \Illuminate\Support\Facades\Storage::disk('public')->exists($schoolSetting->favicon))
        <link rel="icon" href="{{ asset('storage/' . $schoolSetting->favicon) }}">
    @elseif(!empty($schoolSetting->logo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($schoolSetting->logo))
        <link rel="icon" href="{{ asset('storage/' . $schoolSetting->logo) }}">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|space-grotesk:600,700" rel="stylesheet" />
    @vite(['resources/css/app.css'])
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
        .sidebar-scroll::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }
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
    <!-- Mobile Sidebar Backdrop -->
    <div id="mobileBackdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/70 z-40 hidden transition-opacity"></div>

    <!-- Hidden utilities for Tailwind compiler -->
    <div class="hidden lg:-translate-x-full lg:translate-x-0 lg:pl-0 lg:pl-64 translate-x-0 -translate-x-full"></div>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0F172A] border-r-4 border-black flex flex-col justify-between transition-all duration-300 ease-in-out -translate-x-full lg:translate-x-0 shadow-[4px_0px_0px_0px_rgba(0,0,0,0.2)]">
        <div class="flex flex-col h-full overflow-hidden">
            <!-- Sidebar Header -->
            <div class="h-20 border-b-4 border-black px-5 flex items-center justify-between bg-[#1E293B] shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                    @if(!empty($schoolSetting->logo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($schoolSetting->logo))
                        <div class="w-10 h-10 bg-white rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000000] overflow-hidden flex items-center justify-center p-0.5 shrink-0 group-hover:translate-x-0.5 group-hover:translate-y-0.5 group-hover:shadow-none transition-all">
                            <img src="{{ asset('storage/' . $schoolSetting->logo) }}" alt="Logo {{ $schoolSetting->school_name ?? 'Sekolah' }}" class="w-full h-full object-contain">
                        </div>
                    @else
                        <div class="w-10 h-10 bg-[#FFD43B] text-black font-heading font-black text-xl flex items-center justify-center rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000000] group-hover:translate-x-0.5 group-hover:translate-y-0.5 group-hover:shadow-none transition-all shrink-0">
                            {{ !empty($schoolSetting->school_name) ? strtoupper(substr($schoolSetting->school_name, 0, 1)) : 'A' }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="font-heading font-bold text-base tracking-tight leading-none text-white flex items-center gap-1.5">
                            ABSENSI<span class="bg-[#FF6B6B] text-white px-1.5 py-0.5 text-[10px] font-black rounded border border-black uppercase shadow-[1px_1px_0px_0px_#000]">Admin</span>
                        </div>
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mt-1 truncate" title="{{ $schoolSetting->school_name ?? 'Panel Sekolah' }}">
                            {{ $schoolSetting->school_name ?? 'Panel Sekolah' }}
                        </div>
                    </div>
                </a>
                <button onclick="toggleSidebar()" class="lg:hidden text-white font-black text-lg p-1.5 hover:bg-white/10 rounded border border-slate-600 transition-colors">✕</button>
            </div>

            <!-- Navigation Links -->
            @php
                $isKepalaUser = Auth::user()?->isKepala() ?? false;
            @endphp
            <nav id="sidebarNav" class="flex-1 overflow-y-auto sidebar-scroll p-4 space-y-4">
                <!-- Group 1: Menu Utama -->
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">
                        Menu Utama
                    </div>
                    <div class="space-y-1">
                        <!-- Dashboard -->
                        <a href="{{ route('admin.dashboard') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.dashboard') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    </div>
                </div>

                <!-- Group 2: Kesiswaan -->
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">
                        Kesiswaan
                    </div>
                    <div class="space-y-1">
                        <!-- Data Siswa & QR -->
                        <a href="{{ route('admin.students.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ (request()->routeIs('admin.students.*') && !request()->routeIs('admin.students.promotion.*') && !request()->routeIs('admin.students.cards*'))
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ (request()->routeIs('admin.students.*') && !request()->routeIs('admin.students.promotion.*') && !request()->routeIs('admin.students.cards*')) ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a10.973 10.973 0 00-.074 1.949v2.5a1 1 0 00.553.894l4 2a1 1 0 00.894 0l4-2a1 1 0 00.553-.894V10c0-.663-.025-1.317-.074-1.949l2.644-1.131a1 1 0 000-1.84l-7-3zM4.77 7.02L10 9.26l5.23-2.24L10 4.78 4.77 7.02z"/>
                            </svg>
                            <span>Data Siswa & QR</span>
                        </a>

                        <!-- Data Kelas & Rombel -->
                        <a href="{{ route('admin.classes.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.classes.*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.classes.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
                            </svg>
                            <span>Data Kelas & Rombel</span>
                        </a>

                        @if(! $isKepalaUser)
                            <!-- Kenaikan Kelas & Kelulusan -->
                            <a href="{{ route('admin.students.promotion.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                               {{ request()->routeIs('admin.students.promotion.*') 
                                    ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                    : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.students.promotion.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                                </svg>
                                <span>Kenaikan Kelas</span>
                            </a>
                        @endif

                        <!-- Studio Kartu Pelajar -->
                        <a href="{{ route('admin.students.cards') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.students.cards*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.students.cards*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                            </svg>
                            <span>Kartu Pelajar & QR</span>
                        </a>
                    </div>
                </div>

                <!-- Group 3: Akademik & Guru -->
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">
                        Akademik & Guru
                    </div>
                    <div class="space-y-1">
                        <!-- Data Guru & Tendik -->
                        <a href="{{ route('admin.teachers.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.teachers.*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.teachers.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/>
                            </svg>
                            <span>Data Guru & Tendik</span>
                        </a>

                        <!-- Mata Pelajaran -->
                        <a href="{{ route('admin.subjects.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.subjects.*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.subjects.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9 4.804A7.968 7.968 0 005.5 4c-1.255 0-2.443.29-3.5.804v10A7.969 7.969 0 015.5 14c1.669 0 3.218.51 4.5 1.385A7.962 7.962 0 0114.5 14c1.255 0 2.443.29 3.5.804v-10A7.968 7.968 0 0014.5 4c-1.255 0-2.443.29-3.5.804V12a1 1 0 11-2 0V4.804z"/>
                            </svg>
                            <span>Mata Pelajaran</span>
                        </a>

                        <!-- Jadwal Pelajaran -->
                        <a href="{{ route('admin.schedules.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.schedules.*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.schedules.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                            </svg>
                            <span>Jadwal Pelajaran</span>
                        </a>

                        <!-- Jurnal Kegiatan Guru -->
                        <a href="{{ route('admin.teaching-journals.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.teaching-journals.*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.teaching-journals.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span>Jurnal Kegiatan Guru</span>
                        </a>

                        <!-- Penilaian Sumatif -->
                        <a href="{{ route('admin.penilaian.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.penilaian.*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.penilaian.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                            <span>Penilaian Sumatif</span>
                        </a>

                        <!-- Menu Manajemen Ujian (Accordion Dropdown) -->
                        @php
                            $isUjianActive = request()->routeIs('ujian.*');
                        @endphp
                        <div class="space-y-1">
                            <button type="button" 
                                    onclick="toggleUjianMenu()" 
                                    id="ujianMenuBtn"
                                    class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                                    {{ $isUjianActive 
                                        ? 'bg-slate-800 text-white font-black border-2 border-slate-700' 
                                        : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <div class="flex items-center gap-3">
                                    <span class="text-sm">📝</span>
                                    <span class="font-heading">Manajemen Ujian</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[9px] font-black bg-[#FFD43B] text-black px-1.5 py-0.5 rounded border border-black shadow-[1px_1px_0px_0px_#000]">SAS</span>
                                    <svg id="ujianChevron" class="w-3.5 h-3.5 shrink-0 transition-transform duration-200 text-slate-400 group-hover:text-white {{ $isUjianActive ? 'rotate-180 text-[#FFD43B]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                            </button>
                            <div id="ujianSubmenu" class="pl-3 pr-1 py-1 space-y-1 {{ $isUjianActive ? '' : 'hidden' }}">
                                <a href="{{ route('ujian.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.dashboard') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.dashboard') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Dashboard & Panitia</span>
                                </a>
                                <a href="{{ route('ujian.jenis.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.jenis.*') || request()->routeIs('ujian.periode.*') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.jenis.*') || request()->routeIs('ujian.periode.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Jenis & Periode Ujian</span>
                                </a>
                                @if(! $isKepalaUser)
                                    <a href="{{ route('ujian.pengaturan-ttd.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.pengaturan-ttd.*') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.pengaturan-ttd.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                        <span>Pengaturan Kop &amp; TTD</span>
                                    </a>
                                @endif
                                <a href="{{ route('ujian.ruang.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.ruang.*') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.ruang.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Master Ruang & Sesi</span>
                                </a>
                                <a href="{{ route('ujian.kartu.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.kartu.*') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.kartu.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Peserta & Cetak Kartu</span>
                                </a>
                                <a href="{{ route('ujian.jadwal.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.jadwal.*') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.jadwal.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Jadwal Ujian</span>
                                </a>
                                <a href="{{ route('ujian.pengawas.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.pengawas.*') && !request()->routeIs('ujian.pengawas.presensi.*') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.pengawas.*') && !request()->routeIs('ujian.pengawas.presensi.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Jadwal Pengawas Ruang</span>
                                </a>
                                <a href="{{ route('ujian.administrasi.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.administrasi.*') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.administrasi.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Administrasi Ujian</span>
                                </a>
                                <a href="{{ route('ujian.pengawas.presensi.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group {{ request()->routeIs('ujian.pengawas.presensi.*') ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('ujian.pengawas.presensi.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Presensi Pengawas</span>
                                </a>
                            </div>
                        </div>

                        <!-- Modul CBT (Uji Coba) -->
                        <div>
                            <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">
                                Modul CBT
                            </div>
                            <div class="space-y-1">
                                <a href="{{ route('cbt.manage.bank-soal.index') }}"
                                   {{ request()->routeIs('cbt.manage.*') ? 'aria-current="page"' : '' }}
                                   class="flex items-center justify-between px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                                   {{ request()->routeIs('cbt.manage.*')
                                        ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1'
                                        : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm">🧪</span>
                                        <span class="font-heading">Bank Soal CBT</span>
                                    </div>
                                    <span class="text-[9px] font-black {{ request()->routeIs('cbt.manage.*') ? 'bg-black text-yellow-300' : 'bg-[#20C997] text-black' }} px-1.5 py-0.5 rounded border border-black shadow-[1px_1px_0px_0px_#000]">Uji Coba</span>
                                </a>
                            </div>
                        </div>

                        <!-- Modul Supervisi Guru -->
                        <a href="{{ route('supervisi.dashboard') }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('supervisi.*')
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1'
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <div class="flex items-center gap-3">
                                <span class="text-sm">📋</span>
                                <span class="font-heading">Supervisi Guru</span>
                            </div>
                            <span class="text-[9px] font-black {{ request()->routeIs('supervisi.*') ? 'bg-black text-yellow-300' : 'bg-[#20C997] text-black' }} px-1.5 py-0.5 rounded border border-black shadow-[1px_1px_0px_0px_#000]">Modul</span>
                        </a>

                        <!-- Menu Kalender (Accordion Dropdown) -->
                        @php
                            $isCalendarActive = request()->routeIs('admin.holidays.*') || request()->routeIs('admin.academic-calendar.*') || request()->routeIs('admin.effective-weeks.*');
                        @endphp
                        <div class="space-y-1">
                            <button type="button" 
                                    onclick="toggleCalendarMenu()" 
                                    id="calendarMenuBtn"
                                    class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                                    {{ $isCalendarActive 
                                        ? 'bg-slate-800 text-white font-black border-2 border-slate-700' 
                                        : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4 shrink-0 {{ $isCalendarActive ? 'text-[#FFD43B]' : 'text-slate-400 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="font-heading">Kalender</span>
                                </div>
                                <svg id="calendarChevron" class="w-3.5 h-3.5 shrink-0 transition-transform duration-200 text-slate-400 group-hover:text-white {{ $isCalendarActive ? 'rotate-180 text-[#FFD43B]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div id="calendarSubmenu" class="pl-3 pr-1 py-1 space-y-1 {{ $isCalendarActive ? '' : 'hidden' }}">
                                <!-- Sub-menu 1: Kalender Libur -->
                                <a href="{{ route('admin.holidays.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                                   {{ request()->routeIs('admin.holidays.*') 
                                        ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' 
                                        : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.holidays.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Kalender Libur</span>
                                </a>

                                <!-- Sub-menu 2: Kalender Pendidikan -->
                                <a href="{{ route('admin.academic-calendar.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                                   {{ request()->routeIs('admin.academic-calendar.*') 
                                        ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' 
                                        : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.academic-calendar.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Kalender Pendidikan</span>
                                </a>

                                <!-- Sub-menu 3: Analisis Minggu Efektif -->
                                <a href="{{ route('admin.effective-weeks.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                                   {{ request()->routeIs('admin.effective-weeks.*') 
                                        ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[2px_2px_0px_0px_#000000] translate-x-1' 
                                        : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.effective-weeks.*') ? 'bg-black' : 'bg-slate-400 group-hover:bg-[#FFD43B]' }}"></span>
                                    <span>Minggu Efektif</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Group 4: Presensi & Laporan -->
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">
                        Presensi & Laporan
                    </div>
                    <div class="space-y-1">
                        @if(! $isKepalaUser)
                            <!-- Presensi Manual -->
                            <a href="{{ route('admin.attendances.manual') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                               {{ request()->routeIs('admin.attendances.manual*') 
                                    ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                    : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.attendances.manual*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6 2a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V7.414A2 2 0 0015.414 6L12 2.586A2 2 0 0010.586 2H6zm5 2l3 3h-3V4zm-4 7a1 1 0 011-1h4a1 1 0 110 2H8a1 1 0 01-1-1zm0 4a1 1 0 011-1h4a1 1 0 110 2H8a1 1 0 01-1-1z" clip-rule="evenodd"/>
                                </svg>
                                <span>Presensi Manual</span>
                            </a>
                        @endif

                        <!-- Laporan Presensi -->
                        <a href="{{ route('admin.reports.attendance') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('admin.reports.*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.reports.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M2 10a8 8 0 018-8v8h8a8 8 0 11-16 0z"/>
                                <path d="M12 2.252A8.014 8.014 0 0117.748 8H12V2.252z"/>
                            </svg>
                            <span>Laporan Presensi</span>
                        </a>
                    </div>
                </div>

                @if(! $isKepalaUser)
                    <!-- Group 5: Keuangan -->
                    <div>
                        <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">
                            Keuangan
                        </div>
                        <div class="space-y-1">
                            <!-- Tabungan Siswa -->
                            <a href="{{ route('admin.savings.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                               {{ request()->routeIs('admin.savings.*') 
                                    ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                    : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.savings.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4z"/>
                                    <path fill-rule="evenodd" d="M18 9H2v5a2 2 0 002 2h12a2 2 0 002-2V9zM4 13a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z" clip-rule="evenodd"/>
                                </svg>
                                <span>Tabungan Siswa</span>
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Group: Makan Bergizi Gratis (MBG) -->
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">
                        Makan Bergizi Gratis (MBG)
                    </div>
                    <div class="space-y-1">
                        @if(! $isKepalaUser)
                            <!-- Monitoring & Distribusi MBG -->
                            <a href="{{ route('mbg.dashboard') }}" 
                               class="flex items-center justify-between px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                               {{ request()->routeIs('mbg.dashboard') || request()->routeIs('mbg.distributions.*') 
                                    ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                    : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <div class="flex items-center gap-3">
                                    <span class="text-sm">🍱</span>
                                    <span>Distribusi & Catat</span>
                                </div>
                                <span class="text-[9px] font-black bg-[#20C997] text-black px-1.5 py-0.5 rounded border border-black shadow-[1px_1px_0px_0px_#000]">MBG</span>
                            </a>
                        @endif

                        <!-- Rekapitulasi Laporan MBG -->
                        <a href="{{ route('mbg.rekap.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                           {{ request()->routeIs('mbg.rekap.*') 
                                ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <span class="text-sm">📊</span>
                            <span>Rekapitulasi MBG</span>
                        </a>

                        @if(! $isKepalaUser)
                            <!-- Kelola Petugas MBG -->
                            <a href="{{ route('admin.petugas-mbg.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                               {{ request()->routeIs('admin.petugas-mbg.*') 
                                    ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                    : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <span class="text-sm">👥</span>
                                <span>Kelola Petugas MBG</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if(! $isKepalaUser)
                    <!-- Group 6: Sistem & Utilitas -->
                    <div>
                        <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">
                            Sistem &amp; Utilitas
                        </div>
                        <div class="space-y-1">
                            <!-- QR Generator -->
                            <a href="{{ route('admin.qr-generator.index') }}" 
                               class="flex items-center justify-between px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                               {{ request()->routeIs('admin.qr-generator.*') 
                                    ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                    : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.qr-generator.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                                    </svg>
                                    <span>QR Generator</span>
                                </div>
                                <span class="text-[9px] font-black bg-[#5294FF] text-white px-1.5 py-0.5 rounded border border-black shadow-[1px_1px_0px_0px_#000]">NEW</span>
                            </a>


                            <!-- Pengaturan -->
                            <a href="{{ route('admin.settings.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                               {{ request()->routeIs('admin.settings.*') 
                                    ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                    : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.settings.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287.947c.379 1.561 2.6 1.561 2.978 0a1.533 1.533 0 012.287-.947c1.372.836 2.942-.734 2.106-2.106a1.533 1.533 0 01.947-2.287c1.561-.379 1.561-2.6 0-2.978a1.532 1.532 0 01-.947-2.287c.836-1.372-.734-2.942-2.106-2.106a1.532 1.532 0 01-2.287-.947zM10 13a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/>
                                </svg>
                                <span>Pengaturan</span>
                            </a>

                            <!-- API & Integrasi -->
                            <a href="{{ route('admin.api-clients.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all duration-150 cursor-pointer group
                               {{ request()->routeIs('admin.api-clients.*') 
                                    ? 'bg-[#FFD43B] text-black border-2 border-black font-black shadow-[3px_3px_0px_0px_#000000] translate-x-1' 
                                    : 'text-slate-300 border-2 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.api-clients.*') ? 'text-black' : 'text-slate-400 group-hover:text-white' }}" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M12.586 4.586a2 2 0 112.828 2.828l-3 3a2 2 0 01-2.828 0 1 1 0 00-1.414 1.414 4 4 0 005.656 0l3-3a4 4 0 00-5.656-5.656l-1.5 1.5a1 1 0 101.414 1.414l1.5-1.5zm-5 5a2 2 0 012.828 0 1 1 0 101.414-1.414 4 4 0 00-5.656 0l-3 3a4 4 0 105.656 5.656l1.5-1.5a1 1 0 10-1.414-1.414l-1.5 1.5a2 2 0 11-2.828-2.828l3-3z" clip-rule="evenodd"/>
                                </svg>
                                <span>API &amp; Integrasi</span>
                            </a>
                        </div>
                    </div>
                @endif
            </nav>

            <!-- Sidebar Footer: High Contrast User Profile Card -->
            <div class="p-3 border-t-4 border-black bg-[#1E293B] shrink-0 space-y-2.5">
                <div class="flex items-center gap-2.5 p-2 bg-[#0F172A] border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000]">
                    <div class="w-8 h-8 rounded-md bg-[#FFD43B] border-2 border-black flex items-center justify-center font-bold text-xs shrink-0 shadow-[1px_1px_0px_0px_#000]">
                        {{ $isKepalaUser ? '🏛️' : '👑' }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold text-white truncate">{{ Auth::user()->name }}</div>
                        <div class="text-[10px] font-semibold text-[#FFD43B] flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#20C997]"></span>
                            <span>{{ $isKepalaUser ? 'Kepala Madrasah' : 'Administrator' }}</span>
                        </div>
                    </div>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-xs font-bold border-2 border-black text-slate-200 bg-[#0F172A] hover:bg-[#FF6B6B] hover:text-white shadow-[2px_2px_0px_0px_#000] hover:translate-x-0.5 hover:translate-y-0.5 hover:shadow-none transition-all cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div id="mainContent" class="flex-1 flex flex-col min-w-0 transition-all duration-300 ease-in-out lg:pl-64">
        <!-- Topbar -->
        <header class="h-20 bg-white border-b-4 border-black px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30 shadow-[0_4px_0px_0px_rgba(0,0,0,0.05)]">
            <div class="flex items-center gap-3.5">
                <button onclick="toggleSidebar()" class="neo-btn bg-[#FFD43B] p-2 text-black cursor-pointer hover:bg-yellow-400" title="Toggle Sidebar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div>
                    <div class="hidden sm:flex items-center gap-1.5 text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">
                        <span class="text-black font-black">{{ (Auth::user()?->isKepala() ?? false) ? 'Panel Kepala' : 'Panel Admin' }}</span>
                        <span>/</span>
                        <span>{{ (Auth::user()?->isKepala() ?? false) ? 'Mode Monitoring' : 'Navigasi' }}</span>
                    </div>
                    <h1 class="font-heading font-black text-lg sm:text-xl text-black leading-tight">
                        @yield('page-title', 'Panel Admin')
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-2.5">
                <!-- Date & Live Clock (Waktu Indonesia) -->
                @include('partials._header-clock')
                
                <!-- Online Status Indicator (Perfect Square) -->
                <div class="w-8 h-8 sm:w-9 sm:h-9 aspect-square rounded-lg border-2 border-black bg-[#20C997] text-white flex items-center justify-center shadow-[2px_2px_0px_0px_#000] shrink-0" title="Status: Online" aria-label="Status: Online">
                    <span class="relative flex h-2.5 w-2.5 sm:h-3 sm:w-3">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 sm:h-3 sm:w-3 bg-white"></span>
                    </span>
                </div>
            </div>
        </header>

        <!-- Page Body -->
        <main class="flex-1 p-4 sm:p-8 max-w-7xl w-full mx-auto">
            @if(session()->has(\App\Http\Controllers\ImpersonationController::SESSION_ADMIN_ID))
                <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-xl border-2 border-black bg-[#A5D8FF] px-4 py-3 text-xs font-bold text-black shadow-[4px_4px_0px_0px_#000]">
                    <div>
                        Anda sedang masuk menggunakan akun <strong class="font-black">{{ Auth::user()?->name }}</strong> (Impersonasi Admin: {{ session(\App\Http\Controllers\ImpersonationController::SESSION_ADMIN_NAME) }}).
                    </div>
                    <form action="{{ route('impersonation.stop') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border-2 border-black bg-[#FFD43B] px-3.5 py-1.5 text-xs font-black uppercase text-black shadow-[2px_2px_0px_0px_#000] hover:bg-yellow-300">
                            Kembali ke Admin
                        </button>
                    </form>
                </div>
            @endif

            @if(Auth::user()?->isKepala())
                <div class="mb-5 flex items-center gap-2.5 rounded-xl border-2 border-black bg-[#E7F5FF] px-4 py-2.5 text-xs font-semibold text-slate-900 shadow-[3px_3px_0px_0px_#000]">
                    <span class="inline-flex items-center rounded border border-black bg-[#FFD43B] px-2 py-0.5 text-[10px] font-black uppercase text-black">Mode Monitoring</span>
                    <span>Akun Kepala Madrasah hanya dapat melihat, mencetak, dan mengekspor laporan (tanpa akses ubah data, pengaturan sistem, maupun Tabungan Siswa).</span>
                </div>
            @endif

            <!-- Flash Alerts via SweetAlert2 -->
            @if(session('success'))
            <script>
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: @json(session('success')),
                        confirmButtonColor: '#20C997',
                        timer: 3000,
                        timerProgressBar: true,
                    });
                } else {
                    alert(@json(session('success')));
                }
            </script>
            @endif

            @if(session('error'))
            <script>
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: @json(session('error')),
                        confirmButtonColor: '#FF6B6B',
                    });
                } else {
                    alert(@json(session('error')));
                }
            </script>
            @endif

            @if(session('warning'))
            <script>
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian!',
                        text: @json(session('warning')),
                        confirmButtonColor: '#FFD43B',
                        confirmButtonTextColor: '#000000',
                    });
                } else {
                    alert(@json(session('warning')));
                }
            </script>
            @endif

            @if(session('conflict_error'))
            <script>
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Jadwal Bentrok!',
                        text: @json(session('conflict_error')),
                        confirmButtonColor: '#FF6B6B',
                    });
                } else {
                    alert(@json(session('conflict_error')));
                }
            </script>
            @endif

            @if($errors->any())
            <div class="mb-6 bg-[#FFE3E3] border-3 border-black p-4 neo-box text-rose-950 space-y-1">
                <div class="font-black flex items-center gap-2 text-sm">
                    <span>⚠</span> Terjadi kesalahan pengisian data:
                </div>
                <ul class="list-disc list-inside text-xs font-semibold pl-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Modal & Sidebar Helper Scripts -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const backdrop = document.getElementById('mobileBackdrop');
            const isDesktop = window.innerWidth >= 1024;

            if (isDesktop) {
                // Desktop Mode: Toggle between expanded and collapsed
                const isCollapsed = sidebar.classList.contains('lg:-translate-x-full');
                if (isCollapsed) {
                    sidebar.classList.remove('lg:-translate-x-full');
                    sidebar.classList.add('lg:translate-x-0');
                    mainContent.classList.remove('lg:pl-0');
                    mainContent.classList.add('lg:pl-64');
                    localStorage.setItem('sidebar_desktop_collapsed', 'false');
                } else {
                    sidebar.classList.remove('lg:translate-x-0');
                    sidebar.classList.add('lg:-translate-x-full');
                    mainContent.classList.remove('lg:pl-64');
                    mainContent.classList.add('lg:pl-0');
                    localStorage.setItem('sidebar_desktop_collapsed', 'true');
                }
            } else {
                // Mobile Mode: Toggle drawer overlay
                const isOpen = sidebar.classList.contains('translate-x-0');
                if (isOpen) {
                    sidebar.classList.remove('translate-x-0');
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                } else {
                    sidebar.classList.remove('-translate-x-full');
                    sidebar.classList.add('translate-x-0');
                    backdrop.classList.remove('hidden');
                    document.body.classList.add('overflow-hidden');
                }
            }
        }

        // Restore desktop preference on load
        document.addEventListener('DOMContentLoaded', () => {
            if (window.innerWidth >= 1024 && localStorage.getItem('sidebar_desktop_collapsed') === 'true') {
                const sidebar = document.getElementById('sidebar');
                const mainContent = document.getElementById('mainContent');
                if (sidebar && mainContent) {
                    sidebar.classList.remove('lg:translate-x-0');
                    sidebar.classList.add('lg:-translate-x-full');
                    mainContent.classList.remove('lg:pl-64');
                    mainContent.classList.add('lg:pl-0');
                }
            }
        });

        // Clean up mobile state when resizing to desktop
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                const backdrop = document.getElementById('mobileBackdrop');
                if (backdrop) backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        });

        function openModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function toggleCalendarMenu() {
            const submenu = document.getElementById('calendarSubmenu');
            const chevron = document.getElementById('calendarChevron');
            if (submenu) {
                submenu.classList.toggle('hidden');
            }
            if (chevron) {
                chevron.classList.toggle('rotate-180');
            }
        }

        function toggleUjianMenu() {
            const submenu = document.getElementById('ujianSubmenu');
            const chevron = document.getElementById('ujianChevron');
            if (submenu) {
                submenu.classList.toggle('hidden');
            }
            if (chevron) {
                chevron.classList.toggle('rotate-180');
            }
        }
    </script>
    @include('partials._sidebar-scroll-persistence', ['portalKey' => 'admin'])
    @stack('scripts')
</body>
</html>

