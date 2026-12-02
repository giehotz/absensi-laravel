<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Manajemen CBT') - {{ config('app.name', 'Absensi Madrasah') }}</title>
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
        .cbt-prose img { max-width: 100%; height: auto; border-radius: 4px; }
        .cbt-prose table { border-collapse: collapse; }
        .cbt-prose table td, .cbt-prose table th { border: 1px solid #cbd5e1; padding: 0.35rem 0.5rem; }
        .cbt-prose p { margin: 0.25rem 0; }
        .cbt-clamp { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    </style>
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    @stack('styles')
</head>
<body class="min-h-screen text-slate-900 flex antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2.5 focus:bg-[#FFD43B] focus:text-black focus:font-black focus:border-2 focus:border-black focus:rounded-lg focus:shadow-[3px_3px_0px_0px_#000]">
        Lewati ke konten utama
    </a>
    <div id="mobileBackdrop" onclick="toggleCbtSidebar()" class="fixed inset-0 bg-black/70 z-40 hidden transition-opacity lg:hidden"></div>

    <aside id="cbtSidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0F172A] border-r-4 border-black flex flex-col justify-between transition-all duration-300 ease-in-out -translate-x-full lg:translate-x-0 shadow-[4px_0px_0px_0px_rgba(0,0,0,0.2)]">
        <div class="flex flex-col h-full overflow-hidden">
            <div class="h-20 border-b-4 border-black px-5 flex items-center justify-between bg-[#1E293B] shrink-0">
                <a href="{{ route('cbt.manage.index') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-lg border-2 border-black bg-[#5294FF] flex items-center justify-center text-white font-black shrink-0 shadow-[2px_2px_0px_0px_#000]">
                        CB
                    </div>
                    <div class="min-w-0">
                        <span class="font-heading font-black text-sm text-white block truncate tracking-tight">CBT MADRASAH</span>
                        <span class="text-[10px] font-bold text-[#FFD43B] uppercase tracking-wider block truncate">Manajemen Ujian</span>
                    </div>
                </a>
                <button type="button" onclick="toggleCbtSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto sidebar-scroll px-3.5 py-4 space-y-4">
                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">Menu CBT</div>
                    <div class="space-y-1">
                        <a href="{{ route('cbt.manage.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.index') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12h18M3 6h18M3 18h18"/></svg>
                            <span>Portal CBT</span>
                        </a>
                        <a href="{{ route('cbt.manage.bank-soal.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.bank-soal.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Bank Soal</span>
                        </a>
                        <a href="{{ route('cbt.manage.jadwal.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.jadwal.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Jadwal CBT</span>
                        </a>
                        <a href="{{ route('cbt.manage.token.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.token.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                            <span>Token Ujian</span>
                        </a>
                        <a href="{{ route('cbt.manage.monitoring.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.monitoring.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span>Monitoring</span>
                        </a>
                        <a href="{{ route('cbt.manage.nilai.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.nilai.*', 'cbt.manage.koreksi.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            <span>Nilai & Koreksi</span>
                        </a>
                        <a href="{{ route('cbt.manage.analisis.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.analisis.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                            <span>Analisis Butir</span>
                        </a>
                        <a href="{{ route('cbt.manage.rekap.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs transition-all border-2
                           {{ request()->routeIs('cbt.manage.rekap.*') ? 'bg-[#FFD43B] text-black border-black font-black shadow-[3px_3px_0px_0px_#000] translate-x-1' : 'text-slate-300 border-transparent font-bold hover:bg-slate-800/90 hover:text-white hover:border-slate-700' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                            <span>Rekap Nilai</span>
                        </a>
                    </div>
                </div>

                <div>
                    <div class="px-2 mb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 font-heading">Navigasi Keluar</div>
                    <a href="{{ Auth::user()->isGuru() ? route('guru.dashboard') : route('admin.dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs font-bold text-slate-300 border-2 border-transparent hover:bg-slate-800/90 hover:text-white hover:border-slate-700">
                        <svg class="w-4 h-4 shrink-0 text-[#FFD43B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                        <span>{{ Auth::user()->isGuru() ? 'Panel Guru' : 'Dashboard Admin' }}</span>
                    </a>
                </div>
            </nav>

            <div class="p-3 border-t-4 border-black bg-[#1E293B] shrink-0 space-y-2.5">
                <div class="flex items-center gap-2.5 p-2 bg-[#0F172A] border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000]">
                    <div class="w-8 h-8 rounded-md bg-[#FFD43B] border-2 border-black flex items-center justify-center font-black text-xs shrink-0 shadow-[1px_1px_0px_0px_#000]">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold text-white truncate">{{ Auth::user()->name }}</div>
                        <div class="text-[10px] font-semibold text-[#FFD43B] truncate">{{ ucfirst(Auth::user()->role) }}</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold text-xs border-2 border-black shadow-[2px_2px_0px_0px_#000] active:translate-x-0.5 active:translate-y-0.5 transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
        <header class="h-20 bg-white border-b-4 border-black px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30 shadow-[0_4px_0_0_rgba(0,0,0,0.06)]">
            <div class="flex items-center gap-4">
                <button type="button" onclick="toggleCbtSidebar()" class="lg:hidden p-2 rounded-lg border-2 border-black bg-white shadow-[2px_2px_0px_0px_#000] active:translate-x-0.5 active:translate-y-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <h2 class="font-heading font-black text-sm sm:text-base text-slate-900 tracking-tight leading-tight">@yield('heading', 'Manajemen Computer Based Test')</h2>
                    <span class="text-[11px] font-semibold text-slate-500">{{ $schoolSetting?->school_name ?? config('app.name', 'Madrasah') }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2 pl-3 border-l-2 border-slate-200">
                <div class="w-9 h-9 rounded-lg border-2 border-black bg-[#FFD43B] flex items-center justify-center font-black text-xs shadow-[1.5px_1.5px_0px_0px_#000]">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div class="hidden md:block text-left">
                    <div class="text-xs font-black text-slate-900 leading-none truncate max-w-[150px]">{{ Auth::user()->name }}</div>
                    <div class="text-[10px] font-bold text-blue-600 mt-1">Manajemen CBT</div>
                </div>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto focus:outline-none">
            @include('partials._impersonation-banner')
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('vendor/katex/katex.min.js') }}"></script>
    <script src="{{ asset('vendor/katex/contrib/auto-render.min.js') }}"></script>
    <script>
        function toggleCbtSidebar() {
            const sidebar = document.getElementById('cbtSidebar');
            const backdrop = document.getElementById('mobileBackdrop');
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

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
    @stack('scripts')
</body>
</html>
