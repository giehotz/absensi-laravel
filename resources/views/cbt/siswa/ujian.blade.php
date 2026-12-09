<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ujian CBT - {{ $schedule->questionBank?->subject?->name }}</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('vendor/katex/katex.min.css') }}">
    <script defer src="{{ asset('vendor/katex/katex.min.js') }}"></script>
    <script defer src="{{ asset('vendor/katex/contrib/auto-render.min.js') }}"></script>
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <style>
        html {
            scroll-padding-top: 4.75rem;
        }
        .cbt-focus:focus-visible {
            outline: 2.5px solid #2563EB;
            outline-offset: 2px;
        }
        .cbt-prose {
            color: #0F172A;
            line-height: 1.7;
        }
        .cbt-prose p + p {
            margin-top: 0.65rem;
        }
        .cbt-prose img {
            max-width: 100%;
            height: auto;
            border-radius: 0.75rem;
            margin: 0.75rem 0;
            border: 1px solid #E2E8F0;
        }
        .cbt-prose table {
            border-collapse: collapse;
            margin: 0.75rem 0;
            max-width: 100%;
            display: block;
            overflow-x: auto;
        }
        .cbt-prose td,
        .cbt-prose th {
            border: 1px solid #CBD5E1;
            padding: 0.45rem 0.65rem;
        }
        .cbt-prose th {
            background-color: #F8FAFC;
            font-weight: 700;
        }
        .no-select-exam {
            user-select: none;
            -webkit-user-select: none;
        }
        dialog:modal {
            overscroll-behavior: contain;
        }
        dialog::backdrop {
            background-color: rgba(15, 23, 42, 0.48);
            backdrop-filter: blur(3px);
        }
        /* Mobile bottom-sheet style for dialogs on small screens */
        @media (max-width: 639px) {
            dialog.cbt-sheet {
                margin: auto 0 0 0;
                width: 100%;
                max-width: 100%;
                border-bottom-left-radius: 0;
                border-bottom-right-radius: 0;
            }
        }
        /* Question text scale driven by --cbt-question-font-size (overrides .cbt-prose 14px & pasted inline sizes) */
        #questionBodyContainer {
            --cbt-question-font-size: 16px;
            font-size: var(--cbt-question-font-size);
        }
        #questionBodyContainer .cbt-prose {
            font-size: 1em;
            line-height: 1.7;
            color: #0F172A;
        }
        #questionBodyContainer .cbt-prose h1 { font-size: 1.5em; }
        #questionBodyContainer .cbt-prose h2 { font-size: 1.25em; }
        #questionBodyContainer .cbt-prose h3 { font-size: 1.125em; }
        #questionBodyContainer .cbt-prose :where(p, div, span, li, td, th, strong, em, b, i, u, label, blockquote, font):not(.katex):not(.katex *) {
            font-size: inherit;
        }
        #questionBodyContainer .cbt-prose [style*="font-size"]:not(.katex):not(.katex *) {
            font-size: 1em !important;
        }
        #questionBodyContainer .cbt-prose.cbt-match-text {
            font-size: 0.9em;
            line-height: 1.55;
        }
        #questionBodyContainer #answerInputArea input[type="text"],
        #questionBodyContainer #answerInputArea textarea {
            font-size: 1em;
        }
        /* Compact landscape layout for Settings & Exam Info modal */
        @media (orientation: landscape) and (max-height: 540px) {
            #examSettingsDialog {
                margin: auto;
                width: min(92vw, 38rem);
                max-width: min(92vw, 38rem);
                max-height: calc(100dvh - 1.25rem);
                border-radius: 1rem;
            }
            #examSettingsDialog .cbt-sheet-handle {
                display: none;
            }
            #examSettingsDialog .cbt-settings-header {
                padding: 0.625rem 1rem;
            }
            #examSettingsDialog .cbt-settings-body {
                display: grid;
                grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
                gap: 0.75rem 1rem;
                padding: 0.875rem 1rem;
                align-items: stretch;
            }
            #examSettingsDialog .cbt-settings-student {
                grid-column: 1;
                grid-row: 1;
                padding: 0.75rem;
            }
            #examSettingsDialog .cbt-settings-font {
                grid-column: 2;
                grid-row: 1 / span 2;
                display: flex;
                flex-direction: column;
                justify-content: center;
                padding: 0.75rem;
                border-radius: 0.75rem;
                background-color: #F8FAFC;
                border: 1px solid #E2E8F0;
            }
            #examSettingsDialog .cbt-settings-fullscreen {
                grid-column: 1;
                grid-row: 2;
                align-self: end;
                min-height: 44px;
            }
        }
        .cbt-shimmer {
            background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
            background-size: 200% 100%;
            animation: cbtShimmer 1.2s ease-in-out infinite;
        }
        @keyframes cbtShimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        @media (prefers-reduced-motion: reduce) {
            .cbt-shimmer,
            .animate-pulse,
            .animate-spin {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="min-h-dvh bg-[#F8FAFC] text-[#0F172A] antialiased flex flex-col selection:bg-blue-100 selection:text-blue-950">

    <!-- Clean Sticky Top App Bar (Material 3 Inspired) -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/90 shadow-xs">
        <div class="max-w-6xl mx-auto px-3 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-2 sm:gap-4">
            <!-- Subject & Progress Info -->
            <div class="min-w-0 flex-1">
                <h1 class="text-sm sm:text-base font-bold text-slate-900 truncate leading-tight">
                    {{ $schedule->questionBank?->subject?->name }}
                </h1>
                <div class="text-[11px] sm:text-xs font-medium text-slate-500 truncate leading-tight mt-0.5 flex items-center gap-1.5">
                    <span class="sm:hidden tabular-nums">
                        Soal <strong id="headerProgressAlias" class="text-slate-700">1</strong>/{{ $totalQuestions }}
                        · Terjawab <strong id="headerAnsweredMobile" class="text-emerald-700">0</strong>
                    </span>
                    <span class="hidden sm:inline truncate">
                        {{ $schedule->ujianJenis?->nama_jenis ?? 'Ujian CBT' }} · {{ $student->user?->name }}
                    </span>
                </div>
            </div>

            <!-- Right Controls: Save Status, Timer, Settings -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <!-- Compact Semantic Save Status Pill -->
                <button
                    type="button"
                    id="saveStatusBadge"
                    onclick="showSaveStatusDetail()"
                    aria-live="polite"
                    title="Status penyimpanan jawaban"
                    class="cbt-focus inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-2.5 sm:px-3 py-1 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-[11px] sm:text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                >
                    <span id="saveStatusDot" class="w-2 h-2 rounded-full bg-emerald-600 shrink-0" aria-hidden="true"></span>
                    <span id="saveStatusText" class="hidden xs:inline sm:inline">Tersimpan</span>
                </button>

                <!-- Countdown Timer (Neutral -> Amber <= 10m -> Rose <= 5m) -->
                <div
                    id="examTimerBox"
                    role="timer"
                    aria-label="Sisa waktu ujian"
                    class="inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-2.5 sm:px-3.5 py-1 rounded-full border border-slate-200 bg-slate-100 text-slate-900 font-mono text-xs sm:text-sm font-bold tabular-nums whitespace-nowrap transition-colors"
                >
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-slate-500 shrink-0" id="examTimerIcon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span id="examTimerText">--:--:--</span>
                </div>

                <!-- Settings Dialog Trigger (44px+ accessible target) -->
                <button
                    type="button"
                    onclick="openSettingsDialog()"
                    aria-label="Pengaturan tampilan dan info ujian"
                    title="Pengaturan & Info Ujian"
                    class="cbt-focus inline-flex items-center justify-center w-10 h-10 sm:w-11 sm:h-11 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 transition-colors cursor-pointer shrink-0"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Real Completion Progress Bar (Emerald = Answered / Total) -->
        <div class="h-1 w-full bg-slate-100" role="progressbar" aria-label="Progres soal terjawab" aria-valuemin="0" aria-valuemax="{{ $totalQuestions }}" aria-valuenow="0" id="examProgressTrack">
            <div id="examProgressBar" class="h-full bg-emerald-600 transition-all duration-300" style="width: 0%"></div>
        </div>
    </header>

    <!-- Main Adaptive Layout: 1-Column Mobile, 2-Column Desktop (Question + Sticky Navigator) -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-3.5 pt-4 pb-28 sm:px-6 sm:py-6 lg:pb-10 no-select-exam" oncontextmenu="return false">
        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-start lg:gap-6">

            <!-- Left / Main Question Surface -->
            <section aria-label="Area pengerjaan soal" class="min-w-0">
                <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
                    <!-- Question Identity Bar -->
                    <div class="px-4 sm:px-6 py-3.5 bg-slate-50/70 border-b border-slate-200/80 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="inline-flex items-center justify-center min-w-[2.25rem] h-9 px-2.5 rounded-xl bg-blue-600 text-white font-mono text-sm font-bold tabular-nums shrink-0">
                                <span id="currentAliasNumber">1</span>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    Soal <span id="currentAliasLabel" class="tabular-nums">1</span> <span class="font-medium text-slate-500">dari {{ $totalQuestions }}</span>
                                </div>
                                <div id="questionTypeLabel" class="text-[11px] font-medium text-slate-500 truncate mt-0.5">
                                    Memuat tipe soal...
                                </div>
                            </div>
                        </div>

                        <!-- Semantic Warning Pill Toggle: Ragu-ragu -->
                        <label
                            id="raguToggleLabel"
                            class="cbt-focus inline-flex items-center gap-2 min-h-[42px] px-3 sm:px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-amber-50 hover:border-amber-300 text-slate-700 text-xs font-semibold cursor-pointer transition-colors shrink-0 select-none"
                        >
                            <input type="checkbox" id="raguCheckbox" onchange="toggleDoubtful()" class="sr-only">
                            <svg id="raguIcon" class="w-4 h-4 text-slate-400 transition-colors shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0l2.77-.693a9 9 0 016.208.682l.108.054a9 9 0 006.086.71l3.114-.732a48.524 48.524 0 01-.005-10.499l-3.11.732a9 9 0 01-6.085-.711l-.108-.054a9 9 0 00-6.208-.682L3 4.5M3 15V4.5" />
                            </svg>
                            <span>Ragu-ragu</span>
                        </label>
                    </div>

                    <!-- Skeleton Loading State (Visible during question fetch on slow 4G) -->
                    <div id="questionSkeleton" class="hidden p-5 sm:p-7 space-y-5" aria-hidden="true">
                        <div class="space-y-2.5">
                            <div class="h-4 w-11/12 rounded-lg cbt-shimmer"></div>
                            <div class="h-4 w-4/5 rounded-lg cbt-shimmer"></div>
                            <div class="h-4 w-2/3 rounded-lg cbt-shimmer"></div>
                        </div>
                        <div class="space-y-3 pt-2">
                            <div class="h-14 w-full rounded-xl cbt-shimmer"></div>
                            <div class="h-14 w-full rounded-xl cbt-shimmer"></div>
                            <div class="h-14 w-full rounded-xl cbt-shimmer"></div>
                            <div class="h-14 w-full rounded-xl cbt-shimmer"></div>
                        </div>
                    </div>

                    <!-- Question & Answer Body -->
                    <div id="questionBodyContainer" class="p-4 sm:p-7 space-y-6">
                        <div id="questionHtmlBox" class="cbt-prose max-w-prose font-normal">
                            Memuat soal...
                        </div>

                        <div id="answerInputArea" class="space-y-3"></div>
                    </div>

                    <!-- Thumb-Zone Bottom Navigation Bar (Fixed on mobile, card footer on sm+) -->
                    <div class="fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 px-3 pt-2.5 pb-[max(0.75rem,env(safe-area-inset-bottom))] shadow-[0_-4px_16px_rgba(15,23,42,0.06)] lg:static lg:bg-slate-50/70 lg:backdrop-blur-none lg:shadow-none lg:px-6 lg:py-4">
                        <div class="max-w-6xl mx-auto grid grid-cols-[1fr_auto_1fr] lg:flex lg:items-center lg:justify-between items-center gap-2.5">
                            <!-- Prev Button (Icon-only with hover tooltip) -->
                            <div class="flex justify-start">
                                <button
                                    type="button"
                                    id="prevQuestionBtn"
                                    onclick="goPrev()"
                                    title="Soal Sebelumnya"
                                    aria-label="Soal Sebelumnya"
                                    class="cbt-focus group relative min-w-[52px] min-h-[48px] px-4 py-2.5 bg-white hover:bg-slate-100 active:scale-[0.98] text-slate-700 border border-slate-300 rounded-xl transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed inline-flex items-center justify-center"
                                >
                                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                    </svg>
                                    <span role="tooltip" class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity absolute -top-9 left-1/2 -translate-x-1/2 px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-md">
                                        Sebelumnya
                                    </span>
                                </button>
                            </div>

                            <!-- Mobile / Tablet Daftar Soal Trigger -->
                            <div class="flex justify-center lg:hidden">
                                <button
                                    type="button"
                                    id="openGridBottomBtn"
                                    onclick="openGridDialog()"
                                    aria-label="Buka daftar nomor soal"
                                    class="cbt-focus relative min-h-[48px] px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-[0.98] text-slate-800 text-xs font-bold border border-slate-300 rounded-xl transition-all cursor-pointer inline-flex items-center justify-center gap-1.5 tabular-nums whitespace-nowrap"
                                >
                                    <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                                    </svg>
                                    <span><span id="bottomGridCurrent">1</span>/{{ $totalQuestions }}</span>
                                    <span id="bottomGridDoubtDot" class="hidden absolute -top-1 -right-1 w-3 h-3 rounded-full bg-amber-500 border-2 border-white" title="Ada soal ragu-ragu"></span>
                                </button>
                            </div>

                            <!-- Next Button (Icon-only with hover tooltip) -->
                            <div class="flex justify-end">
                                <button
                                    type="button"
                                    id="nextQuestionBtn"
                                    onclick="goNext()"
                                    title="Soal Berikutnya"
                                    aria-label="Soal Berikutnya"
                                    class="cbt-focus group relative min-w-[52px] min-h-[48px] px-4 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-[0.98] text-white rounded-xl shadow-xs transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed inline-flex items-center justify-center"
                                >
                                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                    </svg>
                                    <span role="tooltip" class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity absolute -top-9 left-1/2 -translate-x-1/2 px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-md">
                                        Selanjutnya
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    id="finishExamBtn"
                                    onclick="confirmFinishExam()"
                                    disabled
                                    aria-hidden="true"
                                    class="hidden"
                                >
                                    <span>Selesai</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Desktop Sticky Question Navigator Sidebar (lg+) -->
            <aside aria-label="Navigasi nomor soal" class="hidden lg:flex lg:flex-col sticky top-20 bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden max-h-[calc(100dvh-6.5rem)]">
                <div class="px-4 py-3.5 border-b border-slate-200/80 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Navigasi Soal</h2>
                    <span class="text-xs font-semibold text-slate-500 tabular-nums"><span id="sidebarAnsweredRatio">0</span>/{{ $totalQuestions }}</span>
                </div>

                <!-- Summary Counters -->
                <div class="grid grid-cols-3 gap-2 p-3.5 border-b border-slate-100 text-center">
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200/80 py-2 px-1">
                        <div class="text-base font-bold text-emerald-700 tabular-nums" data-stat-answered>0</div>
                        <div class="text-[10px] font-semibold text-emerald-800">Terjawab</div>
                    </div>
                    <div class="rounded-xl bg-amber-50 border border-amber-200/80 py-2 px-1">
                        <div class="text-base font-bold text-amber-700 tabular-nums" data-stat-doubtful>0</div>
                        <div class="text-[10px] font-semibold text-amber-800">Ragu</div>
                    </div>
                    <div class="rounded-xl bg-slate-100 border border-slate-200/80 py-2 px-1">
                        <div class="text-base font-bold text-slate-700 tabular-nums" data-stat-empty>{{ $totalQuestions }}</div>
                        <div class="text-[10px] font-semibold text-slate-600">Kosong</div>
                    </div>
                </div>

                <!-- Quick Filter Pills -->
                <div class="px-3.5 pt-3 flex items-center gap-1.5" role="group" aria-label="Filter nomor soal">
                    <button type="button" data-grid-filter="all" onclick="setGridFilter('all')" class="cbt-focus flex-1 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer bg-blue-50 border-blue-300 text-blue-800">Semua</button>
                    <button type="button" data-grid-filter="empty" onclick="setGridFilter('empty')" class="cbt-focus flex-1 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer bg-white border-slate-200 text-slate-600 hover:bg-slate-50">Kosong</button>
                    <button type="button" data-grid-filter="doubtful" onclick="setGridFilter('doubtful')" class="cbt-focus flex-1 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer bg-white border-slate-200 text-slate-600 hover:bg-slate-50">Ragu</button>
                </div>

                <!-- Scrollable Number Grid -->
                <div class="p-3.5 overflow-y-auto flex-1">
                    <div id="sidebarQuestionGrid" class="grid grid-cols-5 gap-2"></div>
                    <p id="sidebarGridEmptyHint" class="hidden text-center text-xs text-slate-500 py-6">Tidak ada soal pada kategori ini.</p>
                </div>

                <!-- Quick Finish Action in Sidebar -->
                <div class="p-3.5 border-t border-slate-200/80 bg-slate-50/70 space-y-2">
                    <button
                        type="button"
                        data-finish-trigger
                        onclick="confirmFinishExam()"
                        disabled
                        class="cbt-focus hidden w-full min-h-[44px] px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-1.5"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Selesai &amp; Kumpulkan</span>
                    </button>
                    <p data-finish-incomplete-hint class="text-[11px] font-medium text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-2 text-center"></p>
                    <button
                        type="button"
                        data-jump-empty-btn
                        onclick="jumpToFirstEmptyQuestion()"
                        class="cbt-focus hidden w-full min-h-[40px] px-3 py-2 bg-amber-100 hover:bg-amber-200 text-amber-950 border border-amber-300 text-xs font-semibold rounded-xl transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5"
                    >
                        <span data-jump-empty-label>Ke Soal Kosong</span>
                    </button>
                    <p data-finish-wait-hint class="hidden text-[11px] text-slate-500 text-center mt-1.5 tabular-nums"></p>
                </div>
            </aside>
        </div>
    </main>

    <!-- Daftar Soal Bottom Sheet (Mobile & Tablet) -->
    <dialog id="questionGridDialog" closedby="any" aria-labelledby="questionGridTitle" class="cbt-sheet sm:m-auto rounded-t-3xl sm:rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl w-full sm:w-[92vw] max-w-lg max-h-[85dvh] overflow-hidden">
        <div class="flex flex-col max-h-[85dvh]">
            <!-- Mobile Handle Bar -->
            <div class="sm:hidden flex justify-center pt-2.5 pb-1" aria-hidden="true">
                <div class="w-10 h-1.5 rounded-full bg-slate-300"></div>
            </div>

            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2">
                <div>
                    <h2 id="questionGridTitle" class="font-bold text-base text-slate-900">Daftar Nomor Soal</h2>
                    <p class="text-xs text-slate-500">Ketuk nomor untuk langsung berpindah soal</p>
                </div>
                <button type="button" onclick="document.getElementById('questionGridDialog').close()" class="cbt-focus w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 inline-flex items-center justify-center cursor-pointer" aria-label="Tutup daftar soal">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Summary Counters -->
            <div class="grid grid-cols-3 gap-2.5 px-5 pt-4 text-center">
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 py-2 px-2">
                    <div class="text-lg font-bold text-emerald-700 tabular-nums" data-stat-answered>0</div>
                    <div class="text-[11px] font-semibold text-emerald-800">Terjawab</div>
                </div>
                <div class="rounded-xl bg-amber-50 border border-amber-200 py-2 px-2">
                    <div class="text-lg font-bold text-amber-700 tabular-nums" data-stat-doubtful>0</div>
                    <div class="text-[11px] font-semibold text-amber-800">Ragu-ragu</div>
                </div>
                <div class="rounded-xl bg-slate-100 border border-slate-200 py-2 px-2">
                    <div class="text-lg font-bold text-slate-700 tabular-nums" data-stat-empty>{{ $totalQuestions }}</div>
                    <div class="text-[11px] font-semibold text-slate-600">Kosong</div>
                </div>
            </div>

            <!-- Filter Pills -->
            <div class="px-5 pt-3.5 flex items-center gap-2" role="group" aria-label="Filter daftar soal">
                <button type="button" data-grid-filter="all" onclick="setGridFilter('all')" class="cbt-focus flex-1 min-h-[38px] rounded-xl text-xs font-semibold border transition-colors cursor-pointer bg-blue-50 border-blue-300 text-blue-800">Semua</button>
                <button type="button" data-grid-filter="empty" onclick="setGridFilter('empty')" class="cbt-focus flex-1 min-h-[38px] rounded-xl text-xs font-semibold border transition-colors cursor-pointer bg-white border-slate-200 text-slate-600 hover:bg-slate-50">Kosong</button>
                <button type="button" data-grid-filter="doubtful" onclick="setGridFilter('doubtful')" class="cbt-focus flex-1 min-h-[38px] rounded-xl text-xs font-semibold border transition-colors cursor-pointer bg-white border-slate-200 text-slate-600 hover:bg-slate-50">Ragu-ragu</button>
            </div>

            <!-- Grid Container -->
            <div class="p-5 overflow-y-auto flex-1">
                <div id="questionGridContainer" class="grid grid-cols-5 sm:grid-cols-6 gap-2.5"></div>
                <p id="modalGridEmptyHint" class="hidden text-center text-xs text-slate-500 py-6">Tidak ada soal pada kategori ini.</p>

                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] font-medium text-slate-600 pt-4 mt-4 border-t border-slate-200">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-600 inline-block"></span> Terjawab</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-amber-400 border border-amber-600 inline-block"></span> Ragu-ragu</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-slate-100 border border-slate-300 inline-block"></span> Kosong</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-white border-2 border-blue-600 inline-block"></span> Aktif</span>
                </div>
            </div>

            <!-- Sheet Footer: Finish Exam -->
            <div class="px-5 py-3.5 pb-[max(0.875rem,env(safe-area-inset-bottom))] bg-slate-50 border-t border-slate-200 space-y-2">
                <button
                    type="button"
                    data-finish-trigger
                    onclick="document.getElementById('questionGridDialog').close(); confirmFinishExam();"
                    disabled
                    class="cbt-focus hidden w-full min-h-[48px] px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-xs transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-2"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>Selesai &amp; Kumpulkan Ujian</span>
                </button>
                <p data-finish-incomplete-hint class="text-xs font-medium text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2.5 text-center"></p>
                <button
                    type="button"
                    data-jump-empty-btn
                    onclick="jumpToFirstEmptyQuestion()"
                    class="cbt-focus hidden w-full min-h-[44px] px-4 py-2.5 bg-amber-100 hover:bg-amber-200 text-amber-950 border border-amber-300 text-xs sm:text-sm font-semibold rounded-xl transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5"
                >
                    <span data-jump-empty-label>Ke Soal Kosong</span>
                </button>
                <p data-finish-wait-hint class="hidden text-[11px] text-slate-500 text-center mt-1.5 tabular-nums"></p>
            </div>
        </div>
    </dialog>

    <!-- Settings & Exam Info Dialog (Zero External Polyfill) -->
    <dialog id="examSettingsDialog" closedby="any" aria-labelledby="examSettingsTitle" class="cbt-sheet sm:m-auto rounded-t-3xl sm:rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl w-full sm:w-[90vw] max-w-sm max-h-[calc(100dvh-1.5rem)] overflow-hidden">
        <div class="flex flex-col max-h-[calc(100dvh-1.5rem)]">
            <div class="cbt-sheet-handle sm:hidden flex justify-center pt-2.5 pb-1 shrink-0" aria-hidden="true">
                <div class="w-10 h-1.5 rounded-full bg-slate-300"></div>
            </div>
            <div class="cbt-settings-header px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2 shrink-0">
                <h2 id="examSettingsTitle" class="text-base font-bold text-slate-900">Pengaturan &amp; Info Ujian</h2>
                <button type="button" onclick="document.getElementById('examSettingsDialog').close()" class="cbt-focus w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 inline-flex items-center justify-center cursor-pointer shrink-0" aria-label="Tutup pengaturan">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="cbt-settings-body p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] flex flex-col gap-5 overflow-y-auto overscroll-contain min-h-0">
                <!-- Student Identity Card -->
                <div class="cbt-settings-student rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-1">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Peserta Ujian</div>
                    <div class="text-sm font-bold text-slate-900 truncate">{{ $student->user?->name }}</div>
                    <div class="text-xs font-medium text-slate-600">{{ $schedule->ujianJenis?->nama_jenis ?? 'Ujian CBT' }} · {{ $schedule->questionBank?->subject?->name }}</div>
                </div>

                <!-- Font Size Control -->
                <div class="cbt-settings-font space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-700">Ukuran Teks Soal</span>
                        <span id="fontSizeIndicator" class="text-xs font-bold text-blue-700 tabular-nums">16px</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" id="fontScaleDecBtn" onclick="adjustFontScale(-1)" class="cbt-focus min-h-[44px] px-2.5 py-2 bg-white hover:bg-slate-100 disabled:opacity-45 disabled:cursor-not-allowed border border-slate-300 rounded-xl text-xs font-bold text-slate-800 cursor-pointer transition-colors">A- Kecil</button>
                        <button type="button" id="fontScaleResetBtn" onclick="resetFontScale()" aria-pressed="true" class="cbt-focus min-h-[44px] px-2.5 py-2 bg-blue-50 hover:bg-slate-200 border border-blue-400 rounded-xl text-xs font-bold text-blue-800 cursor-pointer transition-colors">Normal</button>
                        <button type="button" id="fontScaleIncBtn" onclick="adjustFontScale(1)" class="cbt-focus min-h-[44px] px-2.5 py-2 bg-white hover:bg-slate-100 disabled:opacity-45 disabled:cursor-not-allowed border border-slate-300 rounded-xl text-xs font-bold text-slate-800 cursor-pointer transition-colors">A+ Besar</button>
                    </div>
                </div>

                <!-- Fullscreen Mode -->
                <button type="button" onclick="requestFullscreenMode(); document.getElementById('examSettingsDialog').close();" class="cbt-settings-fullscreen cbt-focus w-full min-h-[48px] px-4 py-2.5 bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 rounded-xl text-sm font-semibold cursor-pointer inline-flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                    </svg>
                    <span>Mode Layar Penuh</span>
                </button>
            </div>
        </div>
    </dialog>

    <script>
        const TOTAL_QUESTIONS = {{ (int) $totalQuestions }};
        const SCHEDULE_ID = {{ (int) $schedule->id }};
        const STUDENT_ID = {{ (int) $student->id }};
        const SESSION_STARTED_AT = @json($duration->started_at?->toIso8601String() ?? 'init');
        const SERVER_ANSWERED_COUNT = {{ (int) ($serverAnsweredCount ?? 0) }};
        const RESET_LOGIN_LOCK = {{ $schedule->reset_login_lock ? 'true' : 'false' }};
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        const URL_QUESTION_BASE = @json(url('/cbt/siswa/ujian/'.$schedule->id.'/question'));
        const URL_SAVE_ANSWER = @json(route('cbt.siswa.ujian.answer', $schedule));
        const URL_SYNC_ANSWERS = @json(route('cbt.siswa.ujian.sync-answers', $schedule));
        const URL_LEAVE = @json(route('cbt.siswa.ujian.leave', $schedule));
        const URL_FINISH = @json(route('cbt.siswa.ujian.finish', $schedule));
        const URL_KONFIRMASI = @json(route('cbt.siswa.ujian.konfirmasi', $schedule));
        const STORAGE_PREFIX = `cbt_exam_answers_${SCHEDULE_ID}_${STUDENT_ID}_`;
        const STORAGE_KEY = `${STORAGE_PREFIX}${SESSION_STARTED_AT}`;
        const FONT_SCALE_KEY = 'cbt_exam_font_scale_px';

        let currentAlias = 1;
        let currentQuestion = null;
        let latestGridData = [];
        let activeGridFilter = 'all';
        let remainingSeconds = {{ (int) $timer['remaining_seconds'] }};
        let minFinishSeconds = {{ (int) $timer['min_finish_seconds'] }};
        let totalExamSeconds = {{ (int) $timer['total_seconds'] }};
        let fontSizePx = 16;
        let saveDebounceTimer = null;
        let lastSaveDetailMessage = 'Semua jawaban telah tersimpan aman di server.';
        let isFinishing = false;
        let isSyncing = false;
        let needsResync = false;
        let syncStopped = false;
        let memoryFallbackStore = {};
        let activeMatchingResizeHandler = null;

        const TYPE_LABELS = {
            1: 'Pilihan Ganda',
            2: 'Pilihan Ganda Kompleks',
            3: 'Menjodohkan',
            4: 'Isian Singkat',
            5: 'Esai / Uraian',
        };

        function openGridDialog() {
            const dlg = document.getElementById('questionGridDialog');
            if (dlg && !dlg.open) dlg.showModal();
        }

        function openSettingsDialog() {
            const dlg = document.getElementById('examSettingsDialog');
            if (dlg && !dlg.open) dlg.showModal();
        }

        function showSaveStatusDetail() {
            if (typeof neoAlert === 'function') {
                neoAlert(lastSaveDetailMessage, 'info', 'Status Penyimpanan');
            }
        }

        function formatTimer(sec) {
            sec = Math.max(0, sec);
            const h = String(Math.floor(sec / 3600)).padStart(2, '0');
            const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
            const s = String(sec % 60).padStart(2, '0');
            return `${h}:${m}:${s}`;
        }

        function refreshTimerUI() {
            const box = document.getElementById('examTimerBox');
            const textEl = document.getElementById('examTimerText');
            const iconEl = document.getElementById('examTimerIcon');
            if (textEl) {
                textEl.textContent = formatTimer(remainingSeconds);
            }
            if (box && iconEl) {
                box.classList.remove(
                    'bg-slate-100', 'border-slate-200', 'text-slate-900',
                    'bg-amber-50', 'border-amber-300', 'text-amber-900',
                    'bg-rose-600', 'border-rose-700', 'text-white', 'animate-pulse'
                );
                iconEl.classList.remove('text-slate-500', 'text-amber-600', 'text-white');

                if (remainingSeconds <= 300) {
                    // Danger (<= 5 min)
                    box.classList.add('bg-rose-600', 'border-rose-700', 'text-white', 'animate-pulse');
                    iconEl.classList.add('text-white');
                } else if (remainingSeconds <= 600) {
                    // Warning (<= 10 min)
                    box.classList.add('bg-amber-50', 'border-amber-300', 'text-amber-900');
                    iconEl.classList.add('text-amber-600');
                } else {
                    // Neutral Calm
                    box.classList.add('bg-slate-100', 'border-slate-200', 'text-slate-900');
                    iconEl.classList.add('text-slate-500');
                }
            }

            const answeredCount = latestGridData.filter((item) => Boolean(item.answered)).length;
            const allAnswered = TOTAL_QUESTIONS > 0
                && latestGridData.length >= TOTAL_QUESTIONS
                && answeredCount >= TOTAL_QUESTIONS;
            const elapsed = totalExamSeconds - remainingSeconds;
            const canFinish = allAnswered && (remainingSeconds <= 0 || elapsed >= minFinishSeconds);
            const leftMin = Math.max(1, Math.ceil((minFinishSeconds - elapsed) / 60));

            const finishButtons = [
                document.getElementById('finishExamBtn'),
                ...Array.from(document.querySelectorAll('[data-finish-trigger]')),
            ].filter(Boolean);

            finishButtons.forEach((btn) => {
                btn.disabled = !canFinish;
                btn.title = !allAnswered
                    ? 'Selesaikan seluruh soal terlebih dahulu'
                    : (canFinish ? 'Kumpulkan dan selesaikan ujian' : `Tombol selesai aktif dalam ~${leftMin} menit`);
            });

            document.querySelectorAll('[data-finish-wait-hint]').forEach((hint) => {
                if (!allAnswered || canFinish) {
                    hint.classList.add('hidden');
                    hint.textContent = '';
                } else {
                    hint.classList.remove('hidden');
                    hint.textContent = `Dapat dikumpulkan dalam ~${leftMin} menit lagi`;
                }
            });
        }

        setInterval(() => {
            if (remainingSeconds > 0) {
                remainingSeconds--;
                refreshTimerUI();
                if (remainingSeconds === 0 && !isFinishing) {
                    autoFinishOnTimeUp();
                }
            }
        }, 1000);

        const FONT_SIZE_MIN = 12;
        const FONT_SIZE_MAX = 24;
        const FONT_SIZE_DEFAULT = 16;

        function applyFontSize(px) {
            const parsed = Number(px);
            fontSizePx = Math.min(FONT_SIZE_MAX, Math.max(FONT_SIZE_MIN, Number.isFinite(parsed) && parsed > 0 ? parsed : FONT_SIZE_DEFAULT));
            const body = document.getElementById('questionBodyContainer');
            if (body) {
                body.style.setProperty('--cbt-question-font-size', `${fontSizePx}px`);
                body.style.fontSize = `${fontSizePx}px`;
            }
            const ind = document.getElementById('fontSizeIndicator');
            if (ind) ind.textContent = `${fontSizePx}px`;

            const decBtn = document.getElementById('fontScaleDecBtn');
            const resetBtn = document.getElementById('fontScaleResetBtn');
            const incBtn = document.getElementById('fontScaleIncBtn');
            if (decBtn) decBtn.disabled = fontSizePx <= FONT_SIZE_MIN;
            if (incBtn) incBtn.disabled = fontSizePx >= FONT_SIZE_MAX;
            if (resetBtn) {
                const isDefault = fontSizePx === FONT_SIZE_DEFAULT;
                resetBtn.setAttribute('aria-pressed', isDefault ? 'true' : 'false');
                resetBtn.classList.toggle('bg-blue-50', isDefault);
                resetBtn.classList.toggle('border-blue-400', isDefault);
                resetBtn.classList.toggle('text-blue-800', isDefault);
                resetBtn.classList.toggle('bg-slate-100', !isDefault);
                resetBtn.classList.toggle('border-slate-300', !isDefault);
                resetBtn.classList.toggle('text-slate-800', !isDefault);
            }

            if (typeof activeMatchingResizeHandler === 'function') {
                requestAnimationFrame(activeMatchingResizeHandler);
            }
            try {
                window.localStorage.setItem(FONT_SCALE_KEY, String(fontSizePx));
            } catch (_) {}
        }

        function adjustFontScale(delta) {
            applyFontSize(fontSizePx + delta * 2);
        }

        function resetFontScale() {
            applyFontSize(FONT_SIZE_DEFAULT);
        }

        function requestFullscreenMode() {
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => {});
            }
        }

        function readLocalStore() {
            try {
                const raw = window.localStorage.getItem(STORAGE_KEY);
                return raw ? JSON.parse(raw) : {};
            } catch (_) {
                return memoryFallbackStore;
            }
        }

        function writeLocalStore(store) {
            memoryFallbackStore = store;
            try {
                window.localStorage.setItem(STORAGE_KEY, JSON.stringify(store));
            } catch (_) {}
        }

        function clearStaleResetCaches() {
            try {
                const keysToRemove = [];
                for (let i = 0; i < window.localStorage.length; i++) {
                    const key = window.localStorage.key(i);
                    if (key && key.startsWith(STORAGE_PREFIX) && key !== STORAGE_KEY) {
                        keysToRemove.push(key);
                    }
                }
                keysToRemove.forEach((k) => window.localStorage.removeItem(k));
            } catch (_) {}
        }

        function clearCurrentLocalStore() {
            memoryFallbackStore = {};
            try {
                window.localStorage.removeItem(STORAGE_KEY);
            } catch (_) {}
        }

        function getPendingEntries() {
            const store = readLocalStore();
            return Object.values(store).filter((entry) => entry && entry.status === 'pending');
        }

        function getClientAnsweredIds() {
            const store = readLocalStore();
            return Object.values(store)
                .filter((entry) => entry && entry.answer !== null && entry.answer !== undefined)
                .map((entry) => Number(entry.student_question_id))
                .filter((id) => Number.isInteger(id) && id > 0);
        }

        function setSaveStatus(shortText, state = 'synced', detailMessage = null) {
            const el = document.getElementById('saveStatusBadge');
            const dot = document.getElementById('saveStatusDot');
            const txt = document.getElementById('saveStatusText');
            if (!el || !dot || !txt) return;

            txt.textContent = shortText;
            lastSaveDetailMessage = detailMessage || shortText;

            const badgeStyles = {
                synced: 'cbt-focus inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-2.5 sm:px-3 py-1 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-[11px] sm:text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap',
                local: 'cbt-focus inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-2.5 sm:px-3 py-1 rounded-full border border-amber-300 bg-amber-50 text-amber-900 text-[11px] sm:text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap',
                syncing: 'cbt-focus inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-2.5 sm:px-3 py-1 rounded-full border border-blue-200 bg-blue-50 text-blue-800 text-[11px] sm:text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap',
                error: 'cbt-focus inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-2.5 sm:px-3 py-1 rounded-full border border-rose-300 bg-rose-50 text-rose-800 text-[11px] sm:text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap',
            };
            const dotStyles = {
                synced: 'w-2 h-2 rounded-full bg-emerald-600 shrink-0',
                local: 'w-2 h-2 rounded-full bg-amber-500 shrink-0',
                syncing: 'w-2 h-2 rounded-full bg-blue-600 animate-pulse shrink-0',
                error: 'w-2 h-2 rounded-full bg-rose-600 shrink-0',
            };

            el.className = badgeStyles[state] || badgeStyles.synced;
            dot.className = dotStyles[state] || dotStyles.synced;
        }

        function refreshSaveBadgeFromStore() {
            const pendingCount = getPendingEntries().length;
            if (pendingCount > 0) {
                setSaveStatus(
                    `Lokal (${pendingCount})`,
                    'local',
                    `Ada ${pendingCount} jawaban tersimpan di perangkat yang sedang menunggu dikirim ke server.`
                );
            } else {
                setSaveStatus(
                    'Tersimpan',
                    'synced',
                    'Semua jawaban Anda telah tersimpan aman di server.'
                );
            }
        }

        function updateRaguToggleUI(isDoubtful) {
            const cb = document.getElementById('raguCheckbox');
            const lbl = document.getElementById('raguToggleLabel');
            const icon = document.getElementById('raguIcon');
            if (cb) cb.checked = Boolean(isDoubtful);
            if (!lbl || !icon) return;

            if (isDoubtful) {
                lbl.className = 'cbt-focus inline-flex items-center gap-2 min-h-[42px] px-3 sm:px-3.5 py-1.5 rounded-xl border border-amber-400 bg-amber-100 text-amber-950 text-xs font-bold cursor-pointer transition-colors shrink-0 select-none';
                icon.classList.remove('text-slate-400');
                icon.classList.add('text-amber-700');
                icon.setAttribute('fill', 'currentColor');
            } else {
                lbl.className = 'cbt-focus inline-flex items-center gap-2 min-h-[42px] px-3 sm:px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-amber-50 hover:border-amber-300 text-slate-700 text-xs font-semibold cursor-pointer transition-colors shrink-0 select-none';
                icon.classList.remove('text-amber-700');
                icon.classList.add('text-slate-400');
                icon.setAttribute('fill', 'none');
            }
        }

        function setLoadingState(loading) {
            const skel = document.getElementById('questionSkeleton');
            const body = document.getElementById('questionBodyContainer');
            if (!skel || !body) return;
            skel.classList.toggle('hidden', !loading);
            body.classList.toggle('hidden', loading);
        }

        function updateGridStateForCurrentQuestion() {
            if (!currentQuestion || latestGridData.length === 0) return;
            const answered = currentQuestion.student_answer !== null && currentQuestion.student_answer !== undefined;
            const doubtful = Boolean(currentQuestion.is_doubtful);
            latestGridData = latestGridData.map((item) => {
                if (Number(item.alias_number) !== Number(currentQuestion.alias_number)) return item;
                return { ...item, answered, is_doubtful: doubtful };
            });
            renderAllGrids(latestGridData);
        }

        async function loadQuestion(aliasNumber) {
            setLoadingState(true);
            try {
                const res = await fetch(`${URL_QUESTION_BASE}/${aliasNumber}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (res.status === 423 || data.locked) {
                    syncStopped = true;
                    window.location.href = URL_KONFIRMASI;
                    return;
                }
                if (!res.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal memuat soal.');
                }

                currentAlias = data.question.alias_number;
                currentQuestion = data.question;

                // Pertahankan jawaban lokal yang belum tersinkron agar tidak tertimpa saat navigasi/reload
                const localStore = readLocalStore();
                const localEntry = localStore[String(currentQuestion.student_question_id)];
                if (localEntry && localEntry.status === 'pending') {
                    currentQuestion.student_answer = localEntry.answer;
                    currentQuestion.is_doubtful = Boolean(localEntry.is_doubtful);
                }

                const mergedGrid = (data.modal_grid || []).map((item) => {
                    const pendingMatch = Object.values(localStore).find(
                        (e) => e && e.status === 'pending' && Number(e.alias_number) === Number(item.alias_number)
                    );
                    if (!pendingMatch) return item;
                    return {
                        ...item,
                        answered: pendingMatch.answer !== null && pendingMatch.answer !== undefined,
                        is_doubtful: Boolean(pendingMatch.is_doubtful),
                    };
                });

                latestGridData = mergedGrid;
                remainingSeconds = data.timer.remaining_seconds;
                minFinishSeconds = data.timer.min_finish_seconds;
                totalExamSeconds = data.timer.total_seconds;
                refreshTimerUI();

                renderCurrentQuestion();
                renderAllGrids(latestGridData);
                refreshSaveBadgeFromStore();
            } catch (err) {
                setSaveStatus('Gagal muat', 'error', err.message || 'Gagal memuat soal.');
            } finally {
                setLoadingState(false);
            }
        }

        function cleanupMatchingListeners() {
            if (activeMatchingResizeHandler) {
                window.removeEventListener('resize', activeMatchingResizeHandler);
                activeMatchingResizeHandler = null;
            }
        }

        function renderCurrentQuestion() {
            cleanupMatchingListeners();

            document.getElementById('currentAliasNumber').textContent = currentQuestion.alias_number;
            const aliasLbl = document.getElementById('currentAliasLabel');
            if (aliasLbl) aliasLbl.textContent = currentQuestion.alias_number;
            document.getElementById('questionTypeLabel').textContent = TYPE_LABELS[currentQuestion.question_type] || 'Soal';
            updateRaguToggleUI(Boolean(currentQuestion.is_doubtful));

            const headerProgressAlias = document.getElementById('headerProgressAlias');
            if (headerProgressAlias) headerProgressAlias.textContent = currentQuestion.alias_number;
            const bottomGridCurrent = document.getElementById('bottomGridCurrent');
            if (bottomGridCurrent) bottomGridCurrent.textContent = currentQuestion.alias_number;

            if (window.scrollY > 24) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            const htmlBox = document.getElementById('questionHtmlBox');
            htmlBox.innerHTML = currentQuestion.question_html || '';

            const area = document.getElementById('answerInputArea');
            area.innerHTML = '';

            const qType = currentQuestion.question_type;
            const saved = currentQuestion.student_answer;

            if (qType === 1) {
                // Pilihan Ganda (Material 3 Clean Selectable Cards)
                const selectedVal = saved && saved.value ? String(saved.value).toLowerCase() : '';
                const opts = currentQuestion.options || {};
                Object.keys(opts).forEach((key) => {
                    const isChecked = selectedVal === key.toLowerCase();
                    const label = document.createElement('label');
                    label.className = 'group flex items-start gap-3.5 p-4 min-h-[56px] border rounded-xl cursor-pointer transition-all active:scale-[0.995] bg-white border-slate-200 hover:border-blue-300 hover:bg-slate-50 has-[:checked]:bg-emerald-50/90 has-[:checked]:border-emerald-500 has-[:checked]:ring-1 has-[:checked]:ring-emerald-500';

                    const radio = document.createElement('input');
                    radio.type = 'radio';
                    radio.name = 'pg_answer';
                    radio.value = key;
                    radio.checked = isChecked;
                    radio.className = 'sr-only';
                    radio.addEventListener('change', () => {
                        currentQuestion.student_answer = { value: key.toUpperCase() };
                        updateGridStateForCurrentQuestion();
                        saveAnswerNow();
                    });

                    const badge = document.createElement('span');
                    badge.className = 'w-8 h-8 rounded-full border border-slate-300 bg-slate-100 text-slate-700 group-has-[:checked]:bg-emerald-600 group-has-[:checked]:border-emerald-600 group-has-[:checked]:text-white text-xs font-bold inline-flex items-center justify-center shrink-0 transition-colors mt-0.5';
                    badge.textContent = key.toUpperCase();

                    const content = document.createElement('div');
                    content.className = 'cbt-prose flex-1 min-w-0 pt-0.5';
                    content.innerHTML = opts[key] || '';

                    label.appendChild(radio);
                    label.appendChild(badge);
                    label.appendChild(content);
                    area.appendChild(label);
                });
            } else if (qType === 2) {
                // PG Kompleks
                const hint = document.createElement('div');
                hint.className = 'text-xs font-medium text-slate-500 pb-1';
                hint.textContent = 'Pilih lebih dari satu jawaban yang benar:';
                area.appendChild(hint);

                const selectedArr = saved && Array.isArray(saved.values) ? saved.values.map((v) => String(v).toLowerCase()) : [];
                const opts = currentQuestion.options || {};
                Object.keys(opts).forEach((key) => {
                    const label = document.createElement('label');
                    label.className = 'group flex items-start gap-3.5 p-4 min-h-[56px] border rounded-xl cursor-pointer transition-all active:scale-[0.995] bg-white border-slate-200 hover:border-blue-300 hover:bg-slate-50 has-[:checked]:bg-emerald-50/90 has-[:checked]:border-emerald-500 has-[:checked]:ring-1 has-[:checked]:ring-emerald-500';

                    const cb = document.createElement('input');
                    cb.type = 'checkbox';
                    cb.name = 'pgk_answer[]';
                    cb.value = key;
                    cb.checked = selectedArr.includes(key.toLowerCase());
                    cb.className = 'mt-1.5 w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 shrink-0';
                    cb.addEventListener('change', () => {
                        const checked = Array.from(area.querySelectorAll('input[name="pgk_answer[]"]:checked')).map((el) => el.value);
                        currentQuestion.student_answer = checked.length > 0 ? { values: checked } : null;
                        updateGridStateForCurrentQuestion();
                        saveAnswerNow();
                    });

                    const badge = document.createElement('span');
                    badge.className = 'w-7 h-7 rounded-lg border border-slate-300 bg-slate-100 text-slate-700 group-has-[:checked]:bg-emerald-600 group-has-[:checked]:border-emerald-600 group-has-[:checked]:text-white text-xs font-bold inline-flex items-center justify-center shrink-0 transition-colors mt-0.5';
                    badge.textContent = key.toUpperCase();

                    const content = document.createElement('div');
                    content.className = 'cbt-prose flex-1 min-w-0 pt-0.5';
                    content.innerHTML = opts[key] || '';

                    label.appendChild(cb);
                    label.appendChild(badge);
                    label.appendChild(content);
                    area.appendChild(label);
                });
            } else if (qType === 3) {
                // Menjodohkan (Model 1 = Garis Penghubung, Model 2 = Tabel Matriks Responsif)
                const opts = currentQuestion.options || {};
                const rows = opts.rows || [];
                const cols = opts.cols || [];
                const model = String(opts.model || '1');
                const isMulti = String(opts.type || '2') === '1';
                const savedPairs = (saved && saved.pairs && !Array.isArray(saved.pairs)) ? JSON.parse(JSON.stringify(saved.pairs)) : {};

                if (model === '1') {
                    const lineColors = ['#2563EB', '#059669', '#D97706', '#7C3AED', '#DB2777', '#0891B2', '#EA580C', '#4F46E5'];
                    const bgColors = ['#EFF6FF', '#ECFDF5', '#FFFBEB', '#F5F3FF', '#FDF2F8', '#ECFEFF', '#FFF7ED', '#EEF2FF'];
                    let activeLeftKey = null;

                    const wrap = document.createElement('div');
                    wrap.className = 'space-y-3';

                    const hint = document.createElement('div');
                    hint.className = 'px-3.5 py-2.5 bg-blue-50 border border-blue-200 rounded-xl text-xs font-medium text-blue-900';
                    hint.textContent = isMulti
                        ? 'Ketuk pernyataan di kiri lalu ketuk satu atau lebih pasangan di kanan untuk menghubungkan.'
                        : 'Ketuk pernyataan di kiri lalu ketuk pasangannya di kanan untuk menghubungkan.';
                    wrap.appendChild(hint);

                    const grid = document.createElement('div');
                    grid.className = 'grid grid-cols-[1fr_48px_1fr] sm:grid-cols-[1fr_110px_1fr] items-stretch relative';

                    const leftCol = document.createElement('div');
                    leftCol.className = 'space-y-2.5 z-10';

                    const svgCol = document.createElement('div');
                    svgCol.className = 'relative z-0';
                    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    svg.setAttribute('class', 'w-full h-full overflow-visible pointer-events-none');
                    svgCol.appendChild(svg);

                    const rightCol = document.createElement('div');
                    rightCol.className = 'space-y-2.5 z-10';

                    grid.appendChild(leftCol);
                    grid.appendChild(svgCol);
                    grid.appendChild(rightCol);
                    wrap.appendChild(grid);

                    function drawStudentLines() {
                        if (!document.body.contains(grid)) return;
                        const gridRect = grid.getBoundingClientRect();
                        const svgRect = svg.getBoundingClientRect();
                        let paths = '';

                        rows.forEach((r, rIdx) => {
                            const color = lineColors[rIdx % lineColors.length];
                            const leftDot = leftCol.querySelector(`[data-s-left-dot="${r.key}"]`);
                            if (!leftDot) return;
                            const lRect = leftDot.getBoundingClientRect();
                            const x1 = (lRect.left + lRect.width / 2) - svgRect.left;
                            const y1 = (lRect.top + lRect.height / 2) - svgRect.top;

                            const picked = Array.isArray(savedPairs[r.key]) ? savedPairs[r.key] : [];
                            picked.forEach((cKey) => {
                                const rightDot = rightCol.querySelector(`[data-s-right-dot="${cKey}"]`);
                                if (!rightDot) return;
                                const rRect = rightDot.getBoundingClientRect();
                                const x2 = (rRect.left + rRect.width / 2) - svgRect.left;
                                const y2 = (rRect.top + rRect.height / 2) - svgRect.top;
                                paths += `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${color}" stroke-width="2.5" stroke-linecap="round" />`;
                            });
                        });

                        svg.setAttribute('viewBox', `0 0 ${Math.max(1, svgRect.width)} ${Math.max(1, gridRect.height)}`);
                        svg.innerHTML = paths;
                    }

                    function renderLinkerStudent() {
                        leftCol.innerHTML = '';
                        rightCol.innerHTML = '';

                        rows.forEach((r, rIdx) => {
                            const color = lineColors[rIdx % lineColors.length];
                            const bg = bgColors[rIdx % bgColors.length];
                            const picked = Array.isArray(savedPairs[r.key]) ? savedPairs[r.key] : [];
                            const isActive = activeLeftKey === r.key;

                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'cbt-focus w-full min-h-[48px] text-left px-3 py-2.5 border rounded-xl flex items-center justify-between gap-2 cursor-pointer transition-all';
                            btn.style.borderColor = isActive ? '#2563EB' : (picked.length ? color : '#CBD5E1');
                            btn.style.background = isActive ? '#DBEAFE' : (picked.length ? bg : '#FFFFFF');
                            btn.style.boxShadow = isActive ? '0 0 0 2px rgba(37,99,235,0.25)' : 'none';

                            const txt = document.createElement('div');
                            txt.className = 'cbt-prose cbt-match-text font-medium text-slate-900 min-w-0';
                            txt.innerHTML = r.html || r.key;

                            const dot = document.createElement('span');
                            dot.setAttribute('data-s-left-dot', r.key);
                            dot.className = 'w-3 h-3 rounded-full shrink-0 border border-white shadow-xs';
                            dot.style.background = (picked.length || isActive) ? color : '#94A3B8';

                            btn.appendChild(txt);
                            btn.appendChild(dot);
                            btn.addEventListener('click', () => {
                                activeLeftKey = (activeLeftKey === r.key) ? null : r.key;
                                renderLinkerStudent();
                            });
                            leftCol.appendChild(btn);
                        });

                        cols.forEach((c) => {
                            let matchedIdx = -1;
                            rows.forEach((r, rIdx) => {
                                if (matchedIdx === -1 && Array.isArray(savedPairs[r.key]) && savedPairs[r.key].includes(c.key)) {
                                    matchedIdx = rIdx;
                                }
                            });
                            const color = matchedIdx >= 0 ? lineColors[matchedIdx % lineColors.length] : '#94A3B8';
                            const bg = matchedIdx >= 0 ? bgColors[matchedIdx % bgColors.length] : '#FFFFFF';

                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'cbt-focus w-full min-h-[48px] text-left px-3 py-2.5 border rounded-xl flex items-center gap-2 cursor-pointer transition-all';
                            btn.style.borderColor = matchedIdx >= 0 ? color : '#CBD5E1';
                            btn.style.background = bg;

                            const dot = document.createElement('span');
                            dot.setAttribute('data-s-right-dot', c.key);
                            dot.className = 'w-3 h-3 rounded-full shrink-0 border border-white shadow-xs';
                            dot.style.background = color;

                            const txt = document.createElement('div');
                            txt.className = 'cbt-prose cbt-match-text font-medium text-slate-900 min-w-0';
                            txt.innerHTML = c.html || c.key;

                            btn.appendChild(dot);
                            btn.appendChild(txt);
                            btn.addEventListener('click', () => {
                                if (!activeLeftKey) return;
                                const current = Array.isArray(savedPairs[activeLeftKey]) ? [...savedPairs[activeLeftKey]] : [];
                                if (isMulti) {
                                    const idx = current.indexOf(c.key);
                                    if (idx === -1) current.push(c.key);
                                    else current.splice(idx, 1);
                                } else {
                                    if (current.length === 1 && current[0] === c.key) {
                                        current.length = 0;
                                    } else {
                                        current.splice(0, current.length, c.key);
                                    }
                                }
                                if (current.length > 0) savedPairs[activeLeftKey] = current;
                                else delete savedPairs[activeLeftKey];

                                currentQuestion.student_answer = Object.keys(savedPairs).length > 0 ? { pairs: savedPairs } : null;
                                updateGridStateForCurrentQuestion();
                                saveAnswerNow();
                                renderLinkerStudent();
                            });
                            rightCol.appendChild(btn);
                        });

                        if (typeof renderCbtMath === 'function') {
                            renderCbtMath(wrap);
                        }
                        requestAnimationFrame(drawStudentLines);
                    }

                    area.appendChild(wrap);
                    activeMatchingResizeHandler = drawStudentLines;
                    window.addEventListener('resize', activeMatchingResizeHandler);
                    renderLinkerStudent();
                } else {
                    const scrollWrap = document.createElement('div');
                    scrollWrap.className = 'overflow-x-auto rounded-xl border border-slate-200';

                    const table = document.createElement('table');
                    table.className = 'w-full border-collapse text-xs sm:text-sm';
                    const thead = document.createElement('thead');
                    thead.className = 'bg-slate-100 text-slate-800';
                    const headRow = document.createElement('tr');
                    const thCorner = document.createElement('th');
                    thCorner.className = 'sticky left-0 z-10 bg-slate-100 p-3 border-b border-r border-slate-200 text-left font-bold min-w-[140px]';
                    thCorner.textContent = 'Pernyataan / Pasangan';
                    headRow.appendChild(thCorner);
                    cols.forEach((c) => {
                        const th = document.createElement('th');
                        th.className = 'p-3 border-b border-l border-slate-200 text-center font-semibold cbt-prose min-w-[96px]';
                        th.innerHTML = c.html || c.key;
                        headRow.appendChild(th);
                    });
                    thead.appendChild(headRow);
                    table.appendChild(thead);

                    const tbody = document.createElement('tbody');
                    rows.forEach((r) => {
                        const tr = document.createElement('tr');
                        tr.className = 'odd:bg-white even:bg-slate-50/70';
                        const tdLabel = document.createElement('td');
                        tdLabel.className = 'sticky left-0 z-10 bg-inherit p-3 border-t border-r border-slate-200 font-semibold text-slate-800 cbt-prose';
                        tdLabel.innerHTML = r.html || r.key;
                        tr.appendChild(tdLabel);

                        const rowPicked = Array.isArray(savedPairs[r.key]) ? savedPairs[r.key] : [];
                        cols.forEach((c) => {
                            const td = document.createElement('td');
                            td.className = 'p-2 border-t border-l border-slate-200 text-center';
                            const cellLabel = document.createElement('label');
                            cellLabel.className = 'inline-flex items-center justify-center w-11 h-11 rounded-lg hover:bg-emerald-50 cursor-pointer';
                            const inp = document.createElement('input');
                            inp.type = isMulti ? 'checkbox' : 'radio';
                            inp.name = `match_${r.key}`;
                            inp.value = c.key;
                            inp.checked = rowPicked.includes(c.key);
                            inp.className = 'w-5 h-5 accent-emerald-600 cursor-pointer';
                            inp.addEventListener('change', () => {
                                const nextPairs = {};
                                rows.forEach((rr) => {
                                    const checkedCols = Array.from(table.querySelectorAll(`input[name="match_${rr.key}"]:checked`)).map((x) => x.value);
                                    if (checkedCols.length > 0) nextPairs[rr.key] = checkedCols;
                                });
                                currentQuestion.student_answer = Object.keys(nextPairs).length > 0 ? { pairs: nextPairs } : null;
                                updateGridStateForCurrentQuestion();
                                saveAnswerNow();
                            });
                            cellLabel.appendChild(inp);
                            td.appendChild(cellLabel);
                            tr.appendChild(td);
                        });
                        tbody.appendChild(tr);
                    });
                    table.appendChild(tbody);
                    scrollWrap.appendChild(table);
                    area.appendChild(scrollWrap);
                }
            } else if (qType === 4) {
                // Isian Singkat
                const wrap = document.createElement('div');
                wrap.className = 'space-y-1.5';

                const inp = document.createElement('input');
                inp.type = 'text';
                inp.value = saved && saved.text ? saved.text : '';
                inp.placeholder = 'Ketik jawaban singkat Anda di sini...';
                inp.className = 'w-full min-h-[48px] px-4 py-3 border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-medium text-sm sm:text-base text-slate-900 placeholder:text-slate-400';
                inp.addEventListener('input', () => {
                    currentQuestion.student_answer = inp.value.trim() !== '' ? { text: inp.value } : null;
                    updateGridStateForCurrentQuestion();
                    scheduleDebouncedSave();
                });

                const helper = document.createElement('div');
                helper.className = 'text-[11px] font-medium text-slate-500';
                helper.textContent = 'Jawaban tersimpan otomatis saat Anda mengetik.';

                wrap.appendChild(inp);
                wrap.appendChild(helper);
                area.appendChild(wrap);
            } else {
                // Esai / Uraian
                const wrap = document.createElement('div');
                wrap.className = 'space-y-1.5';

                const ta = document.createElement('textarea');
                ta.rows = 6;
                ta.value = saved && saved.text ? saved.text : '';
                ta.placeholder = 'Tulis uraian jawaban Anda di sini...';
                ta.className = 'w-full px-4 py-3 border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-normal text-sm sm:text-base leading-relaxed text-slate-900 placeholder:text-slate-400';

                const footerMeta = document.createElement('div');
                footerMeta.className = 'flex items-center justify-between text-[11px] font-medium text-slate-500';
                const helper = document.createElement('span');
                helper.textContent = 'Jawaban tersimpan otomatis saat Anda mengetik.';
                const charCount = document.createElement('span');
                charCount.className = 'tabular-nums';
                charCount.textContent = `${ta.value.length} karakter`;

                ta.addEventListener('input', () => {
                    charCount.textContent = `${ta.value.length} karakter`;
                    currentQuestion.student_answer = ta.value.trim() !== '' ? { text: ta.value } : null;
                    updateGridStateForCurrentQuestion();
                    scheduleDebouncedSave();
                });

                footerMeta.appendChild(helper);
                footerMeta.appendChild(charCount);
                wrap.appendChild(ta);
                wrap.appendChild(footerMeta);
                area.appendChild(wrap);
            }

            // Navigation button states
            document.getElementById('prevQuestionBtn').disabled = currentAlias <= 1;
            refreshFinishAvailability();

            if (typeof renderMathInElement === 'function') {
                renderMathInElement(document.getElementById('questionBodyContainer'), {
                    delimiters: [
                        { left: '$$', right: '$$', display: true },
                        { left: '$', right: '$', display: false },
                    ],
                });
            }
        }

        function setGridFilter(filterKey) {
            activeGridFilter = filterKey;
            document.querySelectorAll('[data-grid-filter]').forEach((btn) => {
                const isActive = btn.dataset.gridFilter === filterKey;
                btn.classList.toggle('bg-blue-50', isActive);
                btn.classList.toggle('border-blue-300', isActive);
                btn.classList.toggle('text-blue-800', isActive);
                btn.classList.toggle('bg-white', !isActive);
                btn.classList.toggle('border-slate-200', !isActive);
                btn.classList.toggle('text-slate-600', !isActive);
            });
            renderAllGrids(latestGridData);
        }

        function getFirstEmptyAlias() {
            const firstEmpty = latestGridData.find((item) => !item.answered);
            return firstEmpty ? Number(firstEmpty.alias_number) : null;
        }

        function jumpToFirstEmptyQuestion() {
            const targetAlias = getFirstEmptyAlias();
            const dialog = document.getElementById('questionGridDialog');
            if (dialog && dialog.open) {
                dialog.close();
            }
            if (targetAlias !== null) {
                jumpToQuestion(targetAlias);
            } else {
                openGridDialog();
            }
        }

        function refreshFinishAvailability() {
            const answeredCount = latestGridData.filter((item) => Boolean(item.answered)).length;
            const emptyCount = latestGridData.length > 0
                ? Math.max(0, TOTAL_QUESTIONS - answeredCount)
                : TOTAL_QUESTIONS;
            const allAnswered = TOTAL_QUESTIONS > 0
                && latestGridData.length >= TOTAL_QUESTIONS
                && answeredCount >= TOTAL_QUESTIONS;
            const firstEmptyAlias = getFirstEmptyAlias();
            const isLast = currentAlias >= TOTAL_QUESTIONS;

            const nextBtn = document.getElementById('nextQuestionBtn');
            const finishBtn = document.getElementById('finishExamBtn');

            if (nextBtn) {
                nextBtn.classList.remove('hidden');
                nextBtn.disabled = isLast;
            }
            if (finishBtn) {
                // Tombol Selesai dipusatkan di Daftar Nomor Soal; #finishExamBtn tetap tersembunyi & nonaktif
                finishBtn.classList.add('hidden');
                finishBtn.disabled = true;
            }

            const elapsed = totalExamSeconds - remainingSeconds;
            const canFinish = allAnswered && (remainingSeconds <= 0 || elapsed >= minFinishSeconds);
            const leftMin = Math.max(1, Math.ceil((minFinishSeconds - elapsed) / 60));

            document.querySelectorAll('[data-finish-trigger]').forEach((btn) => {
                btn.classList.toggle('hidden', !allAnswered);
                btn.disabled = !canFinish;
            });
            document.querySelectorAll('[data-finish-incomplete-hint]').forEach((hint) => {
                if (allAnswered) {
                    hint.classList.add('hidden');
                    hint.textContent = '';
                } else {
                    hint.classList.remove('hidden');
                    hint.textContent = `Selesaikan ${emptyCount} soal kosong lagi untuk mengumpulkan`;
                }
            });
            document.querySelectorAll('[data-jump-empty-btn]').forEach((btn) => {
                btn.classList.toggle('hidden', allAnswered || firstEmptyAlias === null);
            });
            document.querySelectorAll('[data-jump-empty-label]').forEach((lbl) => {
                lbl.textContent = firstEmptyAlias !== null
                    ? `Ke Soal Kosong (#${firstEmptyAlias})`
                    : 'Ke Soal Kosong';
            });
            document.querySelectorAll('[data-finish-wait-hint]').forEach((hint) => {
                if (!allAnswered || canFinish) {
                    hint.classList.add('hidden');
                    hint.textContent = '';
                } else {
                    hint.classList.remove('hidden');
                    hint.textContent = `Dapat dikumpulkan dalam ~${leftMin} menit lagi`;
                }
            });
        }

        function renderAllGrids(grid) {
            const answeredCount = grid.filter((item) => item.answered).length;
            const doubtfulCount = grid.filter((item) => item.is_doubtful).length;
            const emptyCount = Math.max(0, TOTAL_QUESTIONS - answeredCount);

            refreshFinishAvailability();

            // Real Completion Progress Bar
            const progressBar = document.getElementById('examProgressBar');
            const progressTrack = document.getElementById('examProgressTrack');
            if (progressBar && TOTAL_QUESTIONS > 0) {
                const pct = Math.min(100, Math.max(0, (answeredCount / TOTAL_QUESTIONS) * 100));
                progressBar.style.width = `${pct.toFixed(1)}%`;
                if (progressTrack) progressTrack.setAttribute('aria-valuenow', String(answeredCount));
            }

            const headerAnsweredMobile = document.getElementById('headerAnsweredMobile');
            if (headerAnsweredMobile) headerAnsweredMobile.textContent = answeredCount;
            const sidebarAnsweredRatio = document.getElementById('sidebarAnsweredRatio');
            if (sidebarAnsweredRatio) sidebarAnsweredRatio.textContent = answeredCount;
            const doubtDot = document.getElementById('bottomGridDoubtDot');
            if (doubtDot) doubtDot.classList.toggle('hidden', doubtfulCount === 0);

            document.querySelectorAll('[data-stat-answered]').forEach((el) => { el.textContent = answeredCount; });
            document.querySelectorAll('[data-stat-doubtful]').forEach((el) => { el.textContent = doubtfulCount; });
            document.querySelectorAll('[data-stat-empty]').forEach((el) => { el.textContent = emptyCount; });

            const filtered = grid.filter((item) => {
                if (activeGridFilter === 'empty') return !item.answered;
                if (activeGridFilter === 'doubtful') return Boolean(item.is_doubtful);
                return true;
            });

            renderGridInto('questionGridContainer', 'modalGridEmptyHint', filtered, true);
            renderGridInto('sidebarQuestionGrid', 'sidebarGridEmptyHint', filtered, false);
        }

        function renderGridInto(containerId, emptyHintId, items, closeDialogOnClick) {
            const container = document.getElementById(containerId);
            const emptyHint = document.getElementById(emptyHintId);
            if (!container) return;

            container.innerHTML = '';
            if (emptyHint) emptyHint.classList.toggle('hidden', items.length > 0);

            items.forEach((item) => {
                const isCurrent = Number(item.alias_number) === Number(currentAlias);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('aria-label', `Soal nomor ${item.alias_number}${item.is_doubtful ? ', ragu-ragu' : (item.answered ? ', terjawab' : ', belum dijawab')}`);
                if (isCurrent) btn.setAttribute('aria-current', 'step');

                let stateClasses = 'bg-slate-100 border-slate-200 text-slate-700 hover:bg-slate-200';
                let indicatorHtml = '';

                if (item.is_doubtful) {
                    stateClasses = 'bg-amber-100 border-amber-400 text-amber-950 hover:bg-amber-200';
                    indicatorHtml = '<span class="absolute top-1 right-1 w-1.5 h-1.5 rounded-full bg-amber-600" aria-hidden="true"></span>';
                } else if (item.answered) {
                    stateClasses = 'bg-emerald-600 border-emerald-600 text-white hover:bg-emerald-700';
                }

                const activeRing = isCurrent ? 'ring-2 ring-blue-600 ring-offset-2 font-extrabold' : 'font-semibold';
                btn.className = `cbt-focus relative min-h-[44px] border rounded-xl font-mono text-xs tabular-nums transition-all cursor-pointer inline-flex items-center justify-center ${stateClasses} ${activeRing}`;
                btn.innerHTML = `<span>${item.alias_number}</span>${indicatorHtml}`;

                btn.addEventListener('click', () => {
                    if (closeDialogOnClick) {
                        document.getElementById('questionGridDialog')?.close();
                    }
                    jumpToQuestion(item.alias_number);
                });
                container.appendChild(btn);
            });
        }

        function persistCurrentToDevice() {
            if (!currentQuestion) return;
            const store = readLocalStore();
            const qId = String(currentQuestion.student_question_id);
            store[qId] = {
                student_question_id: Number(currentQuestion.student_question_id),
                alias_number: Number(currentQuestion.alias_number),
                answer: currentQuestion.student_answer,
                is_doubtful: Boolean(currentQuestion.is_doubtful),
                client_seq: Date.now(),
                status: 'pending',
                server_receipt: null,
            };
            writeLocalStore(store);
            refreshSaveBadgeFromStore();
        }

        function scheduleDebouncedSave() {
            persistCurrentToDevice();
            clearTimeout(saveDebounceTimer);
            saveDebounceTimer = setTimeout(() => flushPendingAnswers(false), 600);
        }

        async function flushPendingAnswers(isFinalFlush = false) {
            if (syncStopped) return false;
            clearTimeout(saveDebounceTimer);

            const pending = getPendingEntries();
            if (pending.length === 0) {
                refreshSaveBadgeFromStore();
                return true;
            }

            if (isSyncing) {
                needsResync = true;
                return false;
            }

            isSyncing = true;
            setSaveStatus(
                `Mengirim (${pending.length})`,
                'syncing',
                `Sedang mengirim ${pending.length} jawaban ke server...`
            );

            try {
                const batch = pending.slice(0, 100);
                const res = await fetch(URL_SYNC_ANSWERS, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify({
                        answers: batch.map((item) => ({
                            student_question_id: item.student_question_id,
                            answer: item.answer,
                            is_doubtful: Boolean(item.is_doubtful),
                            client_seq: item.client_seq,
                        })),
                        final_flush: Boolean(isFinalFlush),
                    }),
                });
                const data = await res.json();

                if (res.status === 423 || data.locked) {
                    syncStopped = true;
                    window.location.href = URL_KONFIRMASI;
                    return false;
                }

                if (data.time_up || res.status === 403) {
                    syncStopped = true;
                    setSaveStatus('Sesi berakhir', 'error', data.message || 'Sesi ujian telah berakhir.');
                    return false;
                }

                if (!res.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal sinkronisasi jawaban');
                }

                const store = readLocalStore();
                (data.receipts || []).forEach((receipt) => {
                    const key = String(receipt.student_question_id);
                    const existing = store[key];
                    if (existing && Number(existing.client_seq) === Number(receipt.client_seq)) {
                        existing.status = 'synced';
                        existing.server_receipt = receipt.server_receipt;
                        existing.synced_at = receipt.synced_at;
                    }
                });
                writeLocalStore(store);

                refreshSaveBadgeFromStore();
                return getPendingEntries().length === 0;
            } catch (err) {
                const count = getPendingEntries().length;
                setSaveStatus(
                    `Offline (${count})`,
                    'error',
                    `Gagal mengirim ke server — ${count} jawaban tetap aman tersimpan di perangkat dan akan dikirim ulang otomatis.`
                );
                return false;
            } finally {
                isSyncing = false;
                if (needsResync && !syncStopped) {
                    needsResync = false;
                    await flushPendingAnswers(isFinalFlush);
                }
            }
        }

        async function saveAnswerNow() {
            persistCurrentToDevice();
            return await flushPendingAnswers(false);
        }

        function toggleDoubtful() {
            if (!currentQuestion) return;
            const checked = document.getElementById('raguCheckbox').checked;
            currentQuestion.is_doubtful = checked;
            updateRaguToggleUI(checked);
            updateGridStateForCurrentQuestion();
            saveAnswerNow();
        }

        async function jumpToQuestion(aliasNum) {
            if (currentQuestion) {
                const store = readLocalStore();
                const existing = store[String(currentQuestion.student_question_id)];
                if (!existing || existing.status === 'pending') {
                    persistCurrentToDevice();
                }
            }
            flushPendingAnswers(false);
            await loadQuestion(aliasNum);
        }

        function goPrev() {
            if (currentAlias > 1) jumpToQuestion(currentAlias - 1);
        }

        function goNext() {
            if (currentAlias < TOTAL_QUESTIONS) jumpToQuestion(currentAlias + 1);
        }

        async function confirmFinishExam() {
            const answeredCount = latestGridData.filter((i) => Boolean(i.answered)).length;
            const emptyCount = Math.max(0, TOTAL_QUESTIONS - answeredCount);
            if (TOTAL_QUESTIONS <= 0 || latestGridData.length < TOTAL_QUESTIONS || answeredCount < TOTAL_QUESTIONS) {
                await neoAlert(`Semua soal wajib dijawab terlebih dahulu (masih ada ${emptyCount} soal kosong).`, 'warning');
                return;
            }

            const doubtfulCount = latestGridData.filter((i) => i.is_doubtful).length;

            let summaryText = `Terjawab ${answeredCount} dari ${TOTAL_QUESTIONS} soal.`;
            if (emptyCount > 0 || doubtfulCount > 0) {
                summaryText += ` Masih ada ${emptyCount} soal kosong dan ${doubtfulCount} soal ragu-ragu.`;
            }
            summaryText += ' Yakin ingin mengakhiri dan mengumpulkan ujian ini?';

            const ok = await neoConfirm({
                title: 'Akhiri Ujian?',
                text: summaryText,
                confirmText: 'Ya, Kumpulkan Ujian',
                tone: 'success',
            });
            if (!ok) return;
            await executeFinish(false);
        }

        async function autoFinishOnTimeUp() {
            await executeFinish(true);
        }

        async function executeFinish(isTimeUp = false) {
            if (isFinishing) return;
            isFinishing = true;

            if (currentQuestion) {
                const store = readLocalStore();
                const existing = store[String(currentQuestion.student_question_id)];
                if (existing && existing.status === 'pending') {
                    await flushPendingAnswers(isTimeUp);
                }
            }

            if (getPendingEntries().length > 0) {
                await flushPendingAnswers(isTimeUp);
            }

            const remainingPending = getPendingEntries().length;
            if (!isTimeUp && remainingPending > 0) {
                isFinishing = false;
                neoAlert(`Masih ada ${remainingPending} jawaban tersimpan di perangkat yang belum diterima server. Tunggu hingga status menjadi "Tersimpan".`, 'warning', 'Menunggu Sinkronisasi');
                return;
            }

            try {
                const res = await fetch(URL_FINISH, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify({
                        pending_count: remainingPending,
                        client_answered_ids: getClientAnsweredIds(),
                        force_on_time_up: Boolean(isTimeUp),
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    isFinishing = false;
                    if (data.unsynced) {
                        await flushPendingAnswers(isTimeUp);
                    }
                    neoAlert(data.message || 'Belum dapat menyelesaikan ujian.', 'warning');
                    return;
                }
                clearCurrentLocalStore();
                window.location.href = data.redirect_url;
            } catch (err) {
                isFinishing = false;
                neoAlert('Terjadi kesalahan jaringan saat menyelesaikan ujian.', 'error');
            }
        }

        // Sinkronisasi berkala setiap 4 detik & otomatis saat koneksi kembali online
        setInterval(() => {
            if (!syncStopped && !isFinishing && getPendingEntries().length > 0) {
                flushPendingAnswers(false);
            }
        }, 4000);

        window.addEventListener('online', () => {
            if (!syncStopped && getPendingEntries().length > 0) {
                flushPendingAnswers(false);
            }
        });

        clearStaleResetCaches();

        // Anti-cheat visibilitychange
        if (RESET_LOGIN_LOCK) {
            document.addEventListener('visibilitychange', () => {
                if (document.hidden && !isFinishing) {
                    const payload = JSON.stringify({ reason: 'tab_switch', _token: CSRF_TOKEN });
                    if (navigator.sendBeacon) {
                        const blob = new Blob([payload], { type: 'application/json' });
                        navigator.sendBeacon(URL_LEAVE, blob);
                    } else {
                        fetch(URL_LEAVE, {
                            method: 'POST',
                            keepalive: true,
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                            body: payload,
                        });
                    }
                }
            });
        }

        // Backdrop click to close native dialogs (fallback for browsers without closedby="any")
        function bindDialogBackdropClose(dialogId) {
            if ('closedBy' in HTMLDialogElement.prototype) return;
            const dlg = document.getElementById(dialogId);
            if (!dlg) return;
            const isOutside = (e) => {
                const r = dlg.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            let pressedOutside = false;
            dlg.addEventListener('pointerdown', (e) => {
                pressedOutside = isOutside(e);
            });
            dlg.addEventListener('pointerup', (e) => {
                if (pressedOutside && isOutside(e)) dlg.close();
            });
        }

        // Keyboard navigation on desktop (when not typing in input/textarea)
        document.addEventListener('keydown', (event) => {
            const tag = document.activeElement?.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || document.activeElement?.isContentEditable) return;
            if (document.getElementById('questionGridDialog')?.open || document.getElementById('examSettingsDialog')?.open) return;

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                goPrev();
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                goNext();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            let initialFont = FONT_SIZE_DEFAULT;
            try {
                const savedFont = window.localStorage.getItem(FONT_SCALE_KEY);
                if (savedFont) initialFont = Number(savedFont);
            } catch (_) {}
            applyFontSize(initialFont);

            bindDialogBackdropClose('questionGridDialog');
            bindDialogBackdropClose('examSettingsDialog');

            refreshTimerUI();
            loadQuestion(1);
        });
    </script>
    @include('partials._neo-dialogs')
</body>
</html>