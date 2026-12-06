<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal &amp; Portal Ujian CBT Siswa - {{ config('app.name', 'Absensi Madrasah') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        .cbt-bg-grid {
            background-color: #F4F6FA;
            background-image: radial-gradient(#CBD5E1 1.25px, transparent 1.25px);
            background-size: 22px 22px;
        }
        .cbt-focus:focus-visible {
            outline: 3px solid #000;
            outline-offset: 2px;
        }
        .cbt-tablist::-webkit-scrollbar {
            display: none;
        }
        .cbt-tablist {
            scrollbar-width: none;
        }
        .cbt-press {
            transition: transform 140ms cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 140ms cubic-bezier(0.22, 1, 0.36, 1),
                        background-color 140ms ease;
        }
        .cbt-press:hover:not(:disabled) {
            transform: translate(-1.5px, -1.5px);
        }
        .cbt-press:active:not(:disabled) {
            transform: translate(2px, 2px);
            box-shadow: 0px 0px 0px 0px #000 !important;
        }
        .cbt-card {
            transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 180ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .cbt-card:hover {
            transform: translate(-2px, -2px);
            box-shadow: 6px 6px 0px 0px #000;
        }
        .cbt-tab[aria-selected="true"] {
            position: relative;
            background-color: #FFD43B;
            color: #000;
            box-shadow: 3px 3px 0px 0px #000;
            transform: translate(-1px, -1px);
        }
        .cbt-tab[aria-selected="true"]::after {
            content: "";
            position: absolute;
            inset: auto 10px -2px 10px;
            border-block-end: 4px solid #000;
            border-radius: 2px;
        }
        @media (prefers-reduced-motion: reduce) {
            .cbt-press,
            .cbt-card,
            .cbt-tab {
                transition: none !important;
                transform: none !important;
            }
            .animate-pulse {
                animation: none !important;
            }
        }
    </style>
</head>
@php
    $studentName = $student->user?->name ?? 'Siswa';
    $initials = collect(preg_split('/\s+/', trim($studentName)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'S';

    $totalAll = (int) ($counts['all'] ?? 0);
    $totalFinished = (int) ($counts['finished'] ?? 0);
    $totalReady = (int) ($counts['ready'] ?? 0);
    $progressPercent = $totalAll > 0 ? (int) round(($totalFinished / $totalAll) * 100) : 0;

    $tabs = [
        'all' => ['label' => 'Semua', 'count' => $counts['all']],
        'today' => ['label' => 'Hari Ini', 'count' => $counts['today']],
        'upcoming' => ['label' => 'Akan Datang', 'count' => $counts['upcoming']],
        'finished' => ['label' => 'Selesai', 'count' => $counts['finished']],
    ];
@endphp
<body class="cbt-bg-grid min-h-screen text-slate-900 antialiased selection:bg-[#FFD43B] selection:text-black">
    <div class="max-w-6xl mx-auto px-3.5 py-4 sm:px-6 sm:py-6 lg:py-8 space-y-5 sm:space-y-6">

        {{-- Top Identity & Navigation Header --}}
        <header class="bg-white border-[3px] border-black rounded-2xl shadow-[6px_6px_0px_0px_#000] overflow-hidden">
            {{-- Accent Top Bar --}}
            <div class="bg-[#FFD43B] border-b-[3px] border-black px-4 py-2 sm:px-6 flex flex-wrap items-center justify-between gap-2">
                <div class="inline-flex items-center gap-2 text-[11px] font-black uppercase tracking-wider text-black">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-black text-[#FFD43B]" aria-hidden="true">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <span>Portal Ujian Digital · CBT</span>
                </div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white border-2 border-black text-[11px] font-black text-black tabular-nums">
                    <span class="w-2 h-2 rounded-full bg-[#20C997] border border-black" aria-hidden="true"></span>
                    <span id="cbtLiveClock">--:-- WIB</span>
                </div>
            </div>

            <div class="p-4 sm:p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="flex-none w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-[#74C0FC] border-[3px] border-black shadow-[3px_3px_0px_0px_#000] flex items-center justify-center text-lg sm:text-xl font-black text-black select-none" aria-hidden="true">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-lg sm:text-2xl font-black text-black tracking-tight truncate">
                            {{ $studentName }}
                        </h1>
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 mt-1">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 border-2 border-black text-[11px] font-extrabold text-slate-800 tabular-nums">
                                <span class="text-slate-500">NIS</span>
                                <span>{{ $student->nis }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#E7F5FF] border-2 border-black text-[11px] font-extrabold text-blue-950">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422A12.083 12.083 0 0112 21a12.083 12.083 0 01-6.16-10.422L12 14z" />
                                </svg>
                                <span>Kelas {{ $student->schoolClass?->name ?? '-' }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <nav aria-label="Navigasi portal siswa" class="grid grid-cols-2 sm:flex sm:items-center gap-2.5">
                    <a href="{{ route('siswa.dashboard') }}"
                       class="cbt-focus cbt-press inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-black text-xs font-black border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000]">
                        <svg class="w-4 h-4 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto">
                        @csrf
                        <button type="submit"
                                class="cbt-focus cbt-press w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-[#FF6B6B] hover:bg-[#FA5252] text-white text-xs font-black border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000] cursor-pointer">
                            <svg class="w-4 h-4 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </nav>
            </div>
        </header>

        <main class="space-y-5 sm:space-y-6">
            @if(session('error'))
                <div role="alert" class="p-4 bg-[#FFE3E3] border-[3px] border-black rounded-2xl text-xs sm:text-sm font-black text-rose-950 shadow-[4px_4px_0px_0px_#000] flex items-start gap-3">
                    <span class="flex-none w-7 h-7 rounded-lg bg-[#FF6B6B] text-white border-2 border-black flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </span>
                    <div class="pt-0.5">{{ session('error') }}</div>
                </div>
            @endif

            {{-- Banner Info Peserta & Periode Ujian (Digital Exam Pass) --}}
            @if($periode)
                <section aria-labelledby="peserta-heading" class="bg-white border-[3px] border-black rounded-2xl p-4 sm:p-6 shadow-[5px_5px_0px_0px_#000] space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div class="space-y-1">
                            <div class="inline-flex items-center gap-1.5 text-[11px] font-black uppercase tracking-wider text-slate-500">
                                <span class="w-2 h-2 rounded-sm bg-black" aria-hidden="true"></span>
                                <span>Periode Ujian Aktif</span>
                            </div>
                            <h2 id="peserta-heading" class="text-lg sm:text-xl font-black text-black leading-tight flex flex-wrap items-center gap-2">
                                <span>{{ $periode->nama_periode }}</span>
                                @if($periode->jenis)
                                    <span class="px-2.5 py-0.5 rounded-lg bg-[#F3F0FF] border-2 border-black text-[11px] font-black text-violet-950">
                                        {{ $periode->jenis->nama_jenis }}
                                    </span>
                                @endif
                            </h2>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            @if($totalReady > 0)
                                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-[#20C997] text-black text-xs font-black border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000]">
                                    <span class="relative flex h-2.5 w-2.5" aria-hidden="true">
                                        <span class="animate-pulse absolute inline-flex h-full w-full rounded-full bg-black opacity-40"></span>
                                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-black"></span>
                                    </span>
                                    <span>{{ $totalReady }} Ujian Siap Dikerjakan</span>
                                </span>
                            @endif

                            @if($totalAll > 0)
                                <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 bg-[#F8FAFC] border-2 border-black rounded-xl text-xs font-black text-black tabular-nums">
                                    <span class="text-slate-600 font-bold">Progres</span>
                                    <div class="w-16 sm:w-20 h-2.5 bg-slate-200 border border-black rounded-full overflow-hidden" aria-hidden="true">
                                        <div class="h-full bg-[#20C997] transition-all duration-300" style="width: {{ $progressPercent }}%"></div>
                                    </div>
                                    <span>{{ $totalFinished }}/{{ $totalAll }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if($peserta)
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                            <div class="p-3 rounded-xl bg-[#F8FAFC] border-2 border-black flex items-start gap-2.5">
                                <span class="flex-none w-8 h-8 rounded-lg bg-[#E7F5FF] border-2 border-black flex items-center justify-center text-blue-950" aria-hidden="true">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[10px] font-black uppercase tracking-wide text-slate-500">Nomor Peserta</div>
                                    <div class="font-black text-sm text-black mt-0.5 truncate tabular-nums">{{ $peserta->nomor_peserta ?: '-' }}</div>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl bg-[#F8FAFC] border-2 border-black flex items-start gap-2.5">
                                <span class="flex-none w-8 h-8 rounded-lg bg-[#FFF9DB] border-2 border-black flex items-center justify-center text-amber-950" aria-hidden="true">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[10px] font-black uppercase tracking-wide text-slate-500">Ruang Ujian</div>
                                    <div class="font-black text-sm text-black mt-0.5 truncate">{{ $peserta->ruang?->nama_ruang ?? '-' }}</div>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl bg-[#F8FAFC] border-2 border-black flex items-start gap-2.5">
                                <span class="flex-none w-8 h-8 rounded-lg bg-[#F3F0FF] border-2 border-black flex items-center justify-center text-violet-950" aria-hidden="true">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[10px] font-black uppercase tracking-wide text-slate-500">Sesi</div>
                                    <div class="font-black text-sm text-black mt-0.5 truncate tabular-nums">
                                        {{ $peserta->sesi ? "Sesi {$peserta->sesi}" : '-' }}
                                    </div>
                                    @if($sesi)
                                        <div class="text-[11px] font-bold text-slate-600 truncate tabular-nums">{{ $sesi->formatted_waktu }}</div>
                                    @endif
                                </div>
                            </div>

                            <div class="p-3 rounded-xl border-2 border-black flex items-start gap-2.5 {{ $peserta->is_eligible ? 'bg-[#D3F9D8]' : 'bg-[#FFE3E3]' }}">
                                <span class="flex-none w-8 h-8 rounded-lg border-2 border-black flex items-center justify-center {{ $peserta->is_eligible ? 'bg-[#20C997] text-black' : 'bg-[#FF6B6B] text-white' }}" aria-hidden="true">
                                    @if($peserta->is_eligible)
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    @else
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[10px] font-black uppercase tracking-wide {{ $peserta->is_eligible ? 'text-emerald-900' : 'text-rose-900' }}">Status Peserta</div>
                                    <div class="font-black text-sm mt-0.5 truncate {{ $peserta->is_eligible ? 'text-emerald-950' : 'text-rose-950' }}">
                                        {{ $peserta->is_eligible ? 'Eligible' : 'Belum Eligible' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(! $peserta || ! $peserta->is_eligible)
                        <div role="alert" class="p-3.5 bg-[#FFE3E3] border-2 border-black rounded-xl text-xs font-bold text-rose-950 flex items-start gap-3">
                            <span class="flex-none w-7 h-7 rounded-lg bg-[#FF6B6B] text-white border-2 border-black flex items-center justify-center mt-0.5" aria-hidden="true">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </span>
                            <div>
                                <div class="font-black text-sm">Akses Mengerjakan Ujian Dikunci Sementara</div>
                                <p class="mt-0.5 leading-relaxed">
                                    {{ $peserta
                                        ? 'Status kepesertaan Anda pada periode ini belum dinyatakan eligible. Jadwal ujian tetap ditampilkan sebagai informasi, silakan hubungi panitia ujian atau wali kelas.'
                                        : 'Anda belum terdaftar sebagai peserta ujian pada periode aktif ini. Silakan hubungi panitia ujian.' }}
                                </p>
                            </div>
                        </div>
                    @endif
                </section>
            @endif

            {{-- Spotlight: Ujian Siap Dikerjakan Sekarang (Action-First) --}}
            @if(($readyItems ?? collect())->isNotEmpty())
                <section aria-labelledby="spotlight-heading" class="bg-[#D3F9D8] border-[3px] border-black rounded-2xl p-4 sm:p-5 shadow-[6px_6px_0px_0px_#000] space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="relative flex h-3 w-3" aria-hidden="true">
                                <span class="animate-pulse absolute inline-flex h-full w-full rounded-full bg-black opacity-40"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-black"></span>
                            </span>
                            <h2 id="spotlight-heading" class="text-sm sm:text-base font-black uppercase tracking-wide text-black">
                                Fokus Ujian Sekarang — Langsung Kerjakan
                            </h2>
                        </div>
                        <span class="px-2.5 py-0.5 bg-white border-2 border-black rounded-lg text-[11px] font-black text-black">
                            {{ $readyItems->count() }} Ujian Aktif
                        </span>
                    </div>

                    <div class="grid grid-cols-1 {{ $readyItems->count() > 1 ? 'md:grid-cols-2' : '' }} gap-3.5">
                        @foreach($readyItems as $rItem)
                            @php
                                $rSch = $rItem['schedule'];
                                $rState = $rItem['state'];
                                $isResume = ($rState['code'] ?? '') === 'LANJUTKAN';
                            @endphp
                            <div class="bg-white border-[3px] border-black rounded-2xl p-4 sm:p-5 shadow-[4px_4px_0px_0px_#000] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 text-[10px] font-black border border-black rounded {{ $isResume ? 'bg-[#FFD43B] text-black' : 'bg-[#20C997] text-black' }}">
                                            {{ $isResume ? 'SEDANG BERLANGSUNG' : 'SIAP DIKERJAKAN' }}
                                        </span>
                                        <span class="px-2 py-0.5 text-[10px] font-black border border-black rounded bg-[#E7F5FF] text-blue-950">
                                            Jam ke-{{ $rItem['jam_ke'] }}
                                        </span>
                                        @if($rItem['require_token'])
                                            <span class="px-2 py-0.5 text-[10px] font-black border border-black rounded bg-[#FFF3BF] text-amber-950">
                                                Wajib Token
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="text-lg sm:text-xl font-black text-black leading-tight truncate">
                                        {{ $rItem['mapel_name'] }}
                                    </h3>
                                    <div class="text-xs font-bold text-slate-700 tabular-nums">
                                        🕒 {{ $rItem['time_range'] }} WIB · ⏱️ {{ $rItem['duration_minutes'] }} Menit
                                    </div>
                                </div>

                                @if($rSch)
                                    <a href="{{ route('cbt.siswa.ujian.konfirmasi', $rSch) }}"
                                       class="cbt-focus cbt-press flex-none inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 {{ $isResume ? 'bg-[#FFD43B] hover:bg-[#FCC419]' : 'bg-[#20C997] hover:bg-[#12B886]' }} text-black text-sm font-black border-[3px] border-black rounded-xl shadow-[3px_3px_0px_0px_#000]">
                                        <span aria-hidden="true">{{ $isResume ? '▶' : '🚀' }}</span>
                                        <span>{{ $isResume ? 'Lanjutkan Ujian' : 'Kerjakan Sekarang' }}</span>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @elseif(! empty($nextUpcomingItem))
                <section aria-labelledby="next-exam-heading" class="bg-[#FFF9DB] border-2 border-black rounded-2xl p-4 shadow-[4px_4px_0px_0px_#000] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5 min-w-0">
                        <div id="next-exam-heading" class="text-[11px] font-black uppercase tracking-wider text-amber-900">
                            ⏭️ Ujian Terdekat Berikutnya (Belum Dibuka)
                        </div>
                        <div class="text-base font-black text-black truncate">
                            {{ $nextUpcomingItem['mapel_name'] }}
                        </div>
                        <div class="text-xs font-bold text-slate-700">
                            {{ \Carbon\Carbon::parse($nextUpcomingItem['date_key'])->locale('id')->translatedFormat('l, d F Y') }} · {{ $nextUpcomingItem['time_range'] }} WIB
                            @if(! empty($nextUpcomingItem['state']['reason']))
                                — {{ $nextUpcomingItem['state']['reason'] }}
                            @endif
                        </div>
                    </div>
                    <span class="flex-none px-3 py-1.5 bg-white border-2 border-black rounded-xl text-xs font-black text-amber-950">
                        {{ $nextUpcomingItem['state']['label'] }}
                    </span>
                </section>
            @endif

            {{-- Filter Tab Status & Quick Search (Sticky Control Bar) --}}
            <section aria-label="Daftar jadwal ujian CBT" class="space-y-5">
                <div class="sticky top-3 z-20 bg-white/95 backdrop-blur-xs border-[3px] border-black rounded-2xl p-3 shadow-[5px_5px_0px_0px_#000] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div role="tablist" aria-label="Filter status jadwal ujian CBT" class="cbt-tablist flex items-center gap-2 overflow-x-auto flex-nowrap py-0.5">
                        @foreach($tabs as $tabKey => $tabInfo)
                            @php
                                $isSelected = ($defaultTab === $tabKey);
                            @endphp
                            <button
                                type="button"
                                role="tab"
                                id="tab-{{ $tabKey }}"
                                data-filter-tab="{{ $tabKey }}"
                                aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                                tabindex="{{ $isSelected ? '0' : '-1' }}"
                                class="cbt-tab cbt-focus cbt-press flex-none inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-xl border-2 border-black text-xs font-black cursor-pointer {{ $isSelected ? '' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                            >
                                <span>{{ $tabInfo['label'] }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-black border-2 border-black tabular-nums {{ $isSelected ? 'bg-white text-black' : 'bg-white/90 text-slate-800' }}">
                                    {{ $tabInfo['count'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    @if($totalAll > 0)
                        <div class="relative w-full lg:w-64 flex-none">
                            <label for="cbtSearchInput" class="sr-only">Cari mata pelajaran</label>
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-500" aria-hidden="true">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                </svg>
                            </span>
                            <input
                                id="cbtSearchInput"
                                type="search"
                                placeholder="Cari mata pelajaran..."
                                autocomplete="off"
                                class="cbt-focus w-full min-h-[44px] pl-9 pr-3 py-2 bg-[#F8FAFC] border-2 border-black rounded-xl text-xs font-bold text-black placeholder:text-slate-400"
                            >
                        </div>
                    @endif
                </div>

                {{-- Timeline Harian --}}
                <div id="cbtTimelineContainer" class="space-y-6">
                    @foreach($groupedByDate as $dateKey => $group)
                        @php
                            $groupItems = $group['items'];
                            $hasVisibleInDefault = ($defaultTab === 'all')
                                || $groupItems->contains(fn (array $item): bool => $item['bucket'] === $defaultTab);
                        @endphp
                        <section
                            data-date-group="{{ $dateKey }}"
                            aria-labelledby="date-heading-{{ $dateKey }}"
                            class="space-y-3.5"
                            @if(! $hasVisibleInDefault) hidden @endif
                        >
                            {{-- Date Section Divider --}}
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl border-2 border-black shadow-[2px_2px_0px_0px_#000] {{ $group['is_today'] ? 'bg-[#20C997] text-black' : 'bg-white text-black' }}" aria-hidden="true">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                        </svg>
                                    </span>
                                    <h2 id="date-heading-{{ $dateKey }}" class="text-sm sm:text-base font-black text-black">
                                        {{ $group['date_label'] }}
                                    </h2>
                                    @if($group['is_today'])
                                        <span class="px-2.5 py-0.5 bg-[#D3F9D8] text-emerald-950 text-[10px] font-black uppercase tracking-wider border-2 border-black rounded-full shadow-[2px_2px_0px_0px_#000]">
                                            Hari Ini
                                        </span>
                                    @endif
                                </div>
                                <span data-group-count class="px-2.5 py-1 rounded-lg bg-white border-2 border-black text-[11px] font-black text-slate-700 tabular-nums">
                                    {{ $groupItems->count() }} Mata Pelajaran
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                                @foreach($groupItems as $item)
                                    @php
                                        /** @var \App\Models\Cbt\CbtSchedule|null $sch */
                                        $sch = $item['schedule'];
                                        $state = $item['state'];
                                        $isCardVisible = ($defaultTab === 'all') || ($item['bucket'] === $defaultTab);

                                        $accentStripClass = match (true) {
                                            $state['can_enter'] && $state['code'] === 'LANJUTKAN' => 'bg-[#FFD43B]',
                                            $state['can_enter'] => 'bg-[#20C997]',
                                            $state['code'] === 'SUDAH_SELESAI' => 'bg-[#69DB7C]',
                                            $item['bucket'] === 'upcoming' => 'bg-[#74C0FC]',
                                            default => 'bg-slate-300',
                                        };
                                    @endphp
                                    <article
                                        data-exam-card
                                        data-bucket="{{ $item['bucket'] }}"
                                        data-search-text="{{ mb_strtolower($item['mapel_name'].' '.$item['jenis_name'].' '.($item['target_label'] ?? '')) }}"
                                        class="cbt-card bg-white border-[3px] border-black rounded-2xl shadow-[4px_4px_0px_0px_#000] overflow-hidden flex flex-col justify-between"
                                        @if(! $isCardVisible) hidden @endif
                                    >
                                        {{-- Top Status Accent Bar --}}
                                        <div class="h-2 w-full border-b-2 border-black {{ $accentStripClass }}" aria-hidden="true"></div>

                                        <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-4">
                                            <div class="space-y-3">
                                                {{-- Badges Row --}}
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-[10px] font-black uppercase tracking-wide rounded-lg border-2 border-black bg-[#E7F5FF] text-blue-950 tabular-nums">
                                                        <span>{{ $item['jenis_name'] }}</span>
                                                        <span aria-hidden="true">·</span>
                                                        <span>Jam ke-{{ $item['jam_ke'] }}</span>
                                                    </span>
                                                    <span class="px-2.5 py-1 text-[10px] font-black uppercase tracking-wide rounded-lg border-2 border-black {{ $state['badge_class'] }}">
                                                        {{ $state['label'] }}
                                                    </span>
                                                </div>

                                                {{-- Subject Title --}}
                                                <h3 class="text-lg sm:text-xl font-black text-black leading-snug tracking-tight">
                                                    {{ $item['mapel_name'] }}
                                                </h3>

                                                {{-- Metadata Info Block --}}
                                                <div class="space-y-2 pt-0.5">
                                                    <div class="p-2.5 rounded-xl bg-[#F8FAFC] border-2 border-black flex items-center justify-between gap-2 text-xs">
                                                        <div class="inline-flex items-center gap-1.5 font-black text-black tabular-nums">
                                                            <svg class="w-4 h-4 text-slate-600 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            </svg>
                                                            <span>{{ $item['time_range'] }} WIB</span>
                                                        </div>
                                                        @if($item['duration_minutes'] > 0)
                                                            <span class="px-2 py-0.5 rounded-md bg-white border border-black text-[11px] font-black text-slate-800 tabular-nums">
                                                                {{ $item['duration_minutes'] }} mnt
                                                            </span>
                                                        @endif
                                                    </div>

                                                    @if($item['require_token'] || $item['target_label'])
                                                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                                                            @if($item['require_token'])
                                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#FFF9DB] border border-black text-amber-950">
                                                                    <svg class="w-3.5 h-3.5 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                                                                    </svg>
                                                                    <span>Wajib Token</span>
                                                                </span>
                                                            @endif
                                                            @if($item['target_label'])
                                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 border border-black text-slate-800">
                                                                    <svg class="w-3.5 h-3.5 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342" />
                                                                    </svg>
                                                                    <span class="truncate max-w-[180px]">{{ $item['target_label'] }}</span>
                                                                </span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>

                                                @if(! empty($state['reason']))
                                                    <div class="p-2.5 rounded-xl bg-slate-100 border-2 border-dashed border-slate-400 text-[11px] font-bold text-slate-700 flex items-start gap-2 leading-relaxed">
                                                        <svg class="w-4 h-4 flex-none text-slate-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                                                        </svg>
                                                        <span>{{ $state['reason'] }}</span>
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- Primary Action Button --}}
                                            <div class="pt-1">
                                                @if($state['can_enter'] && $sch)
                                                    <a href="{{ route('cbt.siswa.ujian.konfirmasi', $sch) }}"
                                                       class="cbt-focus cbt-press flex items-center justify-center gap-2 w-full min-h-[46px] px-4 py-2.5 {{ $state['code'] === 'LANJUTKAN' ? 'bg-[#FFD43B] hover:bg-[#FCC419]' : 'bg-[#20C997] hover:bg-[#12B886]' }} text-black text-xs sm:text-sm font-black border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000]">
                                                        @if($state['code'] === 'LANJUTKAN')
                                                            <svg class="w-4 h-4 flex-none" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                <path d="M8 5v14l11-7z" />
                                                            </svg>
                                                            <span>Lanjutkan Ujian</span>
                                                        @else
                                                            <svg class="w-4 h-4 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z" />
                                                            </svg>
                                                            <span>Kerjakan Ujian</span>
                                                        @endif
                                                    </a>
                                                @elseif($state['code'] === 'SUDAH_SELESAI' && $sch)
                                                    <a href="{{ route('cbt.siswa.ujian.hasil', $sch) }}"
                                                       class="cbt-focus cbt-press flex items-center justify-center gap-2 w-full min-h-[46px] px-4 py-2.5 bg-[#D3F9D8] hover:bg-[#B2F2BB] text-emerald-950 text-xs sm:text-sm font-black border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000]">
                                                        <svg class="w-4 h-4 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                        <span>{{ $item['show_result'] ? 'Lihat Hasil Ujian' : 'Sudah Diselesaikan' }}</span>
                                                    </a>
                                                @else
                                                    <button type="button" disabled
                                                        class="flex items-center justify-center gap-2 w-full min-h-[46px] px-4 py-2.5 bg-slate-200 text-slate-600 text-xs sm:text-sm font-black border-2 border-black rounded-xl cursor-not-allowed">
                                                        <svg class="w-4 h-4 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                                        </svg>
                                                        <span>{{ $state['label'] }}</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                {{-- Empty State --}}
                <div
                    id="cbtEmptyState"
                    class="bg-white border-[3px] border-black rounded-2xl p-8 sm:p-10 text-center shadow-[5px_5px_0px_0px_#000]"
                    @if(($counts[$defaultTab] ?? 0) > 0) hidden @endif
                >
                    <div class="mx-auto w-14 h-14 rounded-2xl bg-[#FFF9DB] border-[3px] border-black shadow-[3px_3px_0px_0px_#000] flex items-center justify-center text-black mb-4" aria-hidden="true">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z" />
                        </svg>
                    </div>
                    <div class="text-base font-black text-black">
                        {{ $totalAll === 0 ? 'Belum ada jadwal ujian CBT yang aktif untuk Anda saat ini.' : 'Tidak ada jadwal ujian CBT yang cocok.' }}
                    </div>
                    <p class="text-xs sm:text-sm font-semibold text-slate-600 mt-1.5 max-w-md mx-auto">
                        Pilih tab <strong>Semua</strong> atau hubungi panitia ujian jika jadwal kelas Anda belum muncul.
                    </p>
                    @if($totalAll > 0)
                        <button
                            type="button"
                            id="cbtResetFilterBtn"
                            class="cbt-focus cbt-press mt-4 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-[#FFD43B] hover:bg-[#FCC419] text-black text-xs font-black border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000] cursor-pointer"
                        >
                            Tampilkan Semua Jadwal
                        </button>
                    @endif
                </div>
            </section>
        </main>
    </div>

    <script>
        (() => {
            // Live Clock (WIB)
            const clockEl = document.getElementById('cbtLiveClock');
            if (clockEl) {
                const updateClock = () => {
                    const now = new Date();
                    const formatted = new Intl.DateTimeFormat('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                        timeZone: 'Asia/Jakarta',
                    }).format(now);
                    clockEl.textContent = `${formatted.replace(/\./g, ':')} WIB`;
                };
                updateClock();
                setInterval(updateClock, 1000);
            }

            const tablist = document.querySelector('[role="tablist"]');
            if (!tablist) return;

            const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
            const cards = Array.from(document.querySelectorAll('[data-exam-card]'));
            const dateGroups = Array.from(document.querySelectorAll('[data-date-group]'));
            const emptyState = document.getElementById('cbtEmptyState');
            const searchInput = document.getElementById('cbtSearchInput');
            const resetFilterBtn = document.getElementById('cbtResetFilterBtn');

            let activeFilterKey = tabs.find((tab) => tab.getAttribute('aria-selected') === 'true')?.dataset.filterTab || 'all';

            function applyFilters() {
                const keyword = (searchInput?.value || '').trim().toLowerCase();
                let visibleCount = 0;

                cards.forEach((card) => {
                    const matchesTab = activeFilterKey === 'all' || card.dataset.bucket === activeFilterKey;
                    const matchesSearch = keyword === '' || (card.dataset.searchText || '').includes(keyword);
                    const show = matchesTab && matchesSearch;
                    card.hidden = !show;
                    if (show) visibleCount += 1;
                });

                dateGroups.forEach((group) => {
                    const groupCards = Array.from(group.querySelectorAll('[data-exam-card]'));
                    const visibleInGroup = groupCards.filter((card) => !card.hidden).length;
                    group.hidden = visibleInGroup === 0;
                    const countBadge = group.querySelector('[data-group-count]');
                    if (countBadge) {
                        countBadge.textContent = `${visibleInGroup} Mata Pelajaran`;
                    }
                });

                if (emptyState) {
                    emptyState.hidden = visibleCount > 0;
                }
            }

            function selectTab(targetTab, moveFocus = false) {
                activeFilterKey = targetTab.dataset.filterTab || 'all';

                tabs.forEach((tab) => {
                    const selected = tab === targetTab;
                    tab.setAttribute('aria-selected', selected ? 'true' : 'false');
                    tab.tabIndex = selected ? 0 : -1;
                    tab.classList.toggle('bg-slate-100', !selected);
                    tab.classList.toggle('text-slate-700', !selected);
                    tab.classList.toggle('hover:bg-slate-200', !selected);
                });

                applyFilters();

                if (moveFocus) {
                    targetTab.focus();
                    targetTab.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                }
            }

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => selectTab(tab, false));
            });

            if (searchInput) {
                searchInput.addEventListener('input', applyFilters);
            }

            if (resetFilterBtn) {
                resetFilterBtn.addEventListener('click', () => {
                    if (searchInput) searchInput.value = '';
                    const allTab = tabs.find((tab) => tab.dataset.filterTab === 'all');
                    if (allTab) selectTab(allTab, false);
                });
            }

            tablist.addEventListener('keydown', (event) => {
                const currentIndex = tabs.indexOf(document.activeElement);
                if (currentIndex === -1) return;

                let nextIndex = null;
                if (event.key === 'ArrowRight') nextIndex = (currentIndex + 1) % tabs.length;
                else if (event.key === 'ArrowLeft') nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
                else if (event.key === 'Home') nextIndex = 0;
                else if (event.key === 'End') nextIndex = tabs.length - 1;

                if (nextIndex !== null) {
                    event.preventDefault();
                    selectTab(tabs[nextIndex], true);
                }
            });
        })();
    </script>
</body>
</html>