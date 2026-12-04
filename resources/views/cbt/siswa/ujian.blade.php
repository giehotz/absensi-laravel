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
        .cbt-prose img { max-width: 100%; height: auto; border-radius: 6px; margin: 0.5rem 0; }
        .cbt-prose table { border-collapse: collapse; margin: 0.5rem 0; }
        .cbt-prose td, .cbt-prose th { border: 1px solid #000; padding: 0.35rem 0.5rem; }
        .no-select-exam { user-select: none; -webkit-user-select: none; }
    </style>
</head>
<body class="min-h-screen bg-[#F0F3F8] text-slate-900 antialiased flex flex-col">
    <!-- Header Distraction-Free -->
    <header class="sticky top-0 z-40 bg-[#0F172A] text-white border-b-4 border-black px-4 py-3 shadow-[0_4px_0_0_#000]">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[10px] font-black uppercase tracking-wider text-[#FFD43B]">
                    {{ $schedule->ujianJenis?->nama_jenis ?? 'Ujian CBT' }} · {{ $student->user?->name }}
                </div>
                <h1 class="text-sm sm:text-base font-black truncate">{{ $schedule->questionBank?->subject?->name }}</h1>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Save Indicator -->
                <span id="saveStatusBadge" class="px-2.5 py-1 rounded border-2 border-black bg-[#20C997] text-black text-[11px] font-black shadow-[2px_2px_0px_0px_#000]">
                    ✓ Tersimpan di server
                </span>

                <!-- Font Zoom -->
                <div class="hidden sm:flex items-center bg-slate-800 border-2 border-black rounded-lg overflow-hidden text-xs font-black">
                    <button type="button" onclick="adjustFontScale(-1)" class="px-2.5 py-1.5 hover:bg-slate-700 cursor-pointer" title="Perkecil Teks">A-</button>
                    <button type="button" onclick="adjustFontScale(1)" class="px-2.5 py-1.5 hover:bg-slate-700 border-l border-black cursor-pointer" title="Perbesar Teks">A+</button>
                </div>

                <!-- Fullscreen -->
                <button type="button" onclick="requestFullscreenMode()" class="px-2.5 py-1.5 bg-slate-700 hover:bg-slate-600 text-xs font-bold rounded-lg border-2 border-black cursor-pointer" title="Mode Layar Penuh">
                    ⛶ Fullscreen
                </button>

                <!-- Countdown Timer -->
                <div id="examTimerBox" class="px-3.5 py-1.5 bg-[#FFD43B] text-black font-mono text-sm font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000]">
                    --:--:--
                </div>

                <!-- Grid Soal Modal Button -->
                <button type="button" onclick="document.getElementById('questionGridDialog').showModal()" class="px-3 py-1.5 bg-[#5294FF] text-white text-xs font-black rounded-lg border-2 border-black cursor-pointer">
                    ☰ Daftar Soal (<span id="gridTotalLabel">{{ $totalQuestions }}</span>)
                </button>
            </div>
        </div>
    </header>

    <!-- Main Question Area -->
    <main class="flex-1 max-w-5xl w-full mx-auto p-4 sm:p-6 space-y-5 no-select-exam" oncontextmenu="return false">
        <div class="bg-white border-4 border-black rounded-xl shadow-[6px_6px_0px_0px_#000] overflow-hidden">
            <div class="bg-[#FFF9DB] border-b-2 border-black px-5 py-3 flex items-center justify-between">
                <div class="font-black text-sm text-black">
                    SOAL NO. <span id="currentAliasNumber" class="px-2 py-0.5 bg-black text-white rounded font-mono">1</span>
                    <span id="questionTypeLabel" class="ml-2 text-xs font-bold text-slate-600"></span>
                </div>
                <label class="inline-flex items-center gap-2 px-3 py-1 bg-[#FFE066] border-2 border-black rounded-lg text-xs font-black cursor-pointer">
                    <input type="checkbox" id="raguCheckbox" onchange="toggleDoubtful()">
                    <span>Ragu-ragu</span>
                </label>
            </div>

            <div id="questionBodyContainer" class="p-5 sm:p-6 space-y-6 text-base">
                <div id="questionHtmlBox" class="cbt-prose leading-relaxed font-medium text-black">
                    Memuat soal...
                </div>

                <div id="answerInputArea" class="space-y-3"></div>
            </div>

            <!-- Footer Navigation -->
            <div class="bg-slate-50 border-t-2 border-black px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                <button type="button" id="prevQuestionBtn" onclick="goPrev()" class="px-4 py-2.5 bg-white hover:bg-slate-100 text-black text-xs font-black border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000] cursor-pointer disabled:opacity-40">
                    ← Sebelumnya
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" id="nextQuestionBtn" onclick="goNext()" class="px-5 py-2.5 bg-[#5294FF] hover:bg-blue-600 text-white text-xs font-black border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                        Berikutnya →
                    </button>
                    <button type="button" id="finishExamBtn" onclick="confirmFinishExam()" disabled class="hidden px-5 py-2.5 bg-[#20C997] hover:bg-[#12b886] text-black text-xs font-black border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000] cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        🏁 Selesai Ujian
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Daftar Soal Dialog -->
    <dialog id="questionGridDialog" class="m-auto rounded-xl border-4 border-black bg-white p-0 shadow-[8px_8px_0px_0px_#000] w-[92vw] max-w-lg backdrop:bg-black/60">
        <div class="bg-[#FFD43B] border-b-2 border-black px-5 py-3 flex items-center justify-between">
            <h2 class="font-black text-sm text-black">Daftar Nomor Soal</h2>
            <button type="button" onclick="document.getElementById('questionGridDialog').close()" class="font-black text-lg cursor-pointer">✕</button>
        </div>
        <div class="p-5 space-y-4">
            <div id="questionGridContainer" class="grid grid-cols-5 sm:grid-cols-6 gap-2"></div>
            <div class="flex flex-wrap gap-3 text-[11px] font-bold pt-2 border-t border-slate-200">
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-[#20C997] border border-black inline-block"></span> Terjawab</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-[#FFD43B] border border-black inline-block"></span> Ragu-ragu</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-white border border-black inline-block"></span> Kosong</span>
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

        let currentAlias = 1;
        let currentQuestion = null;
        let remainingSeconds = {{ (int) $timer['remaining_seconds'] }};
        let minFinishSeconds = {{ (int) $timer['min_finish_seconds'] }};
        let totalExamSeconds = {{ (int) $timer['total_seconds'] }};
        let fontSizePx = 16;
        let saveDebounceTimer = null;
        let isFinishing = false;
        let isSyncing = false;
        let needsResync = false;
        let syncStopped = false;
        let memoryFallbackStore = {};

        const TYPE_LABELS = {
            1: 'Pilihan Ganda',
            2: 'Pilihan Ganda Kompleks',
            3: 'Menjodohkan',
            4: 'Isian Singkat',
            5: 'Esai / Uraian',
        };

        function formatTimer(sec) {
            sec = Math.max(0, sec);
            const h = String(Math.floor(sec / 3600)).padStart(2, '0');
            const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
            const s = String(sec % 60).padStart(2, '0');
            return `${h}:${m}:${s}`;
        }

        function refreshTimerUI() {
            const box = document.getElementById('examTimerBox');
            if (box) {
                box.textContent = formatTimer(remainingSeconds);
                if (remainingSeconds <= 300) {
                    box.classList.remove('bg-[#FFD43B]');
                    box.classList.add('bg-[#FF6B6B]', 'text-white');
                }
            }

            const elapsed = totalExamSeconds - remainingSeconds;
            const finishBtn = document.getElementById('finishExamBtn');
            if (finishBtn) {
                const canFinish = remainingSeconds <= 0 || elapsed >= minFinishSeconds;
                finishBtn.disabled = !canFinish;
                if (!canFinish) {
                    const leftMin = Math.ceil((minFinishSeconds - elapsed) / 60);
                    finishBtn.title = `Tombol selesai aktif dalam ~${leftMin} menit`;
                } else {
                    finishBtn.title = 'Kumpulkan dan selesaikan ujian';
                }
            }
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

        function adjustFontScale(delta) {
            fontSizePx = Math.min(24, Math.max(13, fontSizePx + delta * 2));
            document.getElementById('questionBodyContainer').style.fontSize = `${fontSizePx}px`;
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
            } catch (_) {
                // Fallback ke memoryFallbackStore jika localStorage diblokir/penuh
            }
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
                if (SERVER_ANSWERED_COUNT === 0) {
                    keysToRemove.forEach((k) => window.localStorage.removeItem(k));
                } else {
                    keysToRemove.forEach((k) => window.localStorage.removeItem(k));
                }
            } catch (_) {
                // Abaikan jika localStorage tidak tersedia
            }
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

        function setSaveStatus(text, state = 'synced') {
            const el = document.getElementById('saveStatusBadge');
            if (!el) return;
            el.textContent = text;
            const styles = {
                synced: 'px-2.5 py-1 rounded border-2 border-black bg-[#20C997] text-black text-[11px] font-black shadow-[2px_2px_0px_0px_#000]',
                local: 'px-2.5 py-1 rounded border-2 border-black bg-[#FFD43B] text-black text-[11px] font-black shadow-[2px_2px_0px_0px_#000]',
                syncing: 'px-2.5 py-1 rounded border-2 border-black bg-[#5294FF] text-white text-[11px] font-black shadow-[2px_2px_0px_0px_#000]',
                error: 'px-2.5 py-1 rounded border-2 border-black bg-[#FF6B6B] text-white text-[11px] font-black shadow-[2px_2px_0px_0px_#000]',
            };
            el.className = styles[state] || styles.synced;
        }

        function refreshSaveBadgeFromStore() {
            const pendingCount = getPendingEntries().length;
            if (pendingCount > 0) {
                setSaveStatus(`📱 Tersimpan di perangkat (${pendingCount})`, 'local');
            } else {
                setSaveStatus('✓ Tersimpan di server', 'synced');
            }
        }

        async function loadQuestion(aliasNumber) {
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

                remainingSeconds = data.timer.remaining_seconds;
                minFinishSeconds = data.timer.min_finish_seconds;
                totalExamSeconds = data.timer.total_seconds;
                refreshTimerUI();

                renderCurrentQuestion();
                renderModalGrid(mergedGrid);
                refreshSaveBadgeFromStore();
            } catch (err) {
                setSaveStatus('⚠️ ' + err.message, 'error');
            }
        }

        function renderCurrentQuestion() {
            document.getElementById('currentAliasNumber').textContent = currentQuestion.alias_number;
            document.getElementById('questionTypeLabel').textContent = `(${TYPE_LABELS[currentQuestion.question_type] || 'Soal'})`;
            document.getElementById('raguCheckbox').checked = Boolean(currentQuestion.is_doubtful);

            const htmlBox = document.getElementById('questionHtmlBox');
            htmlBox.innerHTML = currentQuestion.question_html || '';

            const area = document.getElementById('answerInputArea');
            area.innerHTML = '';

            const qType = currentQuestion.question_type;
            const saved = currentQuestion.student_answer;

            if (qType === 1) {
                // Pilihan Ganda
                const selectedVal = saved && saved.value ? String(saved.value).toLowerCase() : '';
                const opts = currentQuestion.options || {};
                Object.keys(opts).forEach(key => {
                    const label = document.createElement('label');
                    label.className = 'flex items-start gap-3 p-3.5 border-2 border-black rounded-lg cursor-pointer bg-white hover:bg-[#FFF9DB] has-[:checked]:bg-[#D3F9D8]';
                    const radio = document.createElement('input');
                    radio.type = 'radio';
                    radio.name = 'pg_answer';
                    radio.value = key;
                    radio.checked = selectedVal === key.toLowerCase();
                    radio.className = 'mt-1 w-4 h-4 shrink-0';
                    radio.addEventListener('change', () => {
                        currentQuestion.student_answer = { value: key.toUpperCase() };
                        saveAnswerNow();
                    });

                    const badge = document.createElement('span');
                    badge.className = 'px-2 py-0.5 bg-black text-white text-xs font-black rounded shrink-0';
                    badge.textContent = key.toUpperCase();

                    const content = document.createElement('div');
                    content.className = 'cbt-prose flex-1';
                    content.innerHTML = opts[key] || '';

                    label.appendChild(radio);
                    label.appendChild(badge);
                    label.appendChild(content);
                    area.appendChild(label);
                });
            } else if (qType === 2) {
                // PG Kompleks
                const selectedArr = saved && Array.isArray(saved.values) ? saved.values.map(v => String(v).toLowerCase()) : [];
                const opts = currentQuestion.options || {};
                Object.keys(opts).forEach(key => {
                    const label = document.createElement('label');
                    label.className = 'flex items-start gap-3 p-3.5 border-2 border-black rounded-lg cursor-pointer bg-white hover:bg-[#FFF9DB] has-[:checked]:bg-[#D3F9D8]';
                    const cb = document.createElement('input');
                    cb.type = 'checkbox';
                    cb.name = 'pgk_answer[]';
                    cb.value = key;
                    cb.checked = selectedArr.includes(key.toLowerCase());
                    cb.className = 'mt-1 w-4 h-4 shrink-0';
                    cb.addEventListener('change', () => {
                        const checked = Array.from(area.querySelectorAll('input[name="pgk_answer[]"]:checked')).map(el => el.value);
                        currentQuestion.student_answer = checked.length > 0 ? { values: checked } : null;
                        saveAnswerNow();
                    });

                    const badge = document.createElement('span');
                    badge.className = 'px-2 py-0.5 bg-black text-white text-xs font-black rounded shrink-0';
                    badge.textContent = key.toUpperCase();

                    const content = document.createElement('div');
                    content.className = 'cbt-prose flex-1';
                    content.innerHTML = opts[key] || '';

                    label.appendChild(cb);
                    label.appendChild(badge);
                    label.appendChild(content);
                    area.appendChild(label);
                });
            } else if (qType === 3) {
                // Menjodohkan (Model 1 = List Garis Penghubung, Model 2 = Tabel Matriks)
                const opts = currentQuestion.options || {};
                const rows = opts.rows || [];
                const cols = opts.cols || [];
                const model = String(opts.model || '1');
                const isMulti = String(opts.type || '2') === '1';
                const savedPairs = (saved && saved.pairs && !Array.isArray(saved.pairs)) ? JSON.parse(JSON.stringify(saved.pairs)) : {};

                if (model === '1') {
                    const lineColors = ['#C62828', '#283593', '#00695C', '#9E9D24', '#6A1B9A', '#E65100', '#0277BD', '#2E7D32'];
                    const bgColors = ['#fff5f5', '#eef2ff', '#ecfdf5', '#fefce8', '#faf5ff', '#fff7ed', '#f0f9ff', '#f0fdf4'];
                    let activeLeftKey = null;

                    const wrap = document.createElement('div');
                    wrap.className = 'space-y-3';

                    const grid = document.createElement('div');
                    grid.className = 'grid grid-cols-[1fr_70px_1fr] sm:grid-cols-[1fr_130px_1fr] items-stretch relative';

                    const leftCol = document.createElement('div');
                    leftCol.className = 'space-y-3 z-10';

                    const svgCol = document.createElement('div');
                    svgCol.className = 'relative z-0';
                    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    svg.setAttribute('class', 'w-full h-full overflow-visible pointer-events-none');
                    svgCol.appendChild(svg);

                    const rightCol = document.createElement('div');
                    rightCol.className = 'space-y-3 z-10';

                    grid.appendChild(leftCol);
                    grid.appendChild(svgCol);
                    grid.appendChild(rightCol);
                    wrap.appendChild(grid);

                    const hint = document.createElement('div');
                    hint.className = 'px-3 py-2 bg-[#FFF3BF] border-2 border-black rounded-lg text-[11px] font-bold text-slate-900';
                    hint.textContent = isMulti
                        ? 'Klik pernyataan di kiri lalu klik satu atau lebih pasangan di kanan untuk menarik/melepas garis.'
                        : 'Klik pernyataan di kiri lalu klik pasangannya di kanan untuk menarik/melepas garis.';
                    wrap.appendChild(hint);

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
                            picked.forEach(cKey => {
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
                            btn.className = 'w-full text-left px-3.5 py-2.5 border-2 rounded-lg flex items-center justify-between gap-2 cursor-pointer transition-all hover:border-black';
                            btn.style.borderColor = isActive ? '#000' : (picked.length ? color : '#cbd5e1');
                            btn.style.background = isActive ? '#FFD43B' : (picked.length ? bg : '#ffffff');

                            const txt = document.createElement('div');
                            txt.className = 'cbt-prose text-xs sm:text-sm font-medium text-slate-900 min-w-0';
                            txt.innerHTML = r.html || r.key;

                            const dot = document.createElement('span');
                            dot.setAttribute('data-s-left-dot', r.key);
                            dot.className = 'w-3 h-3 rounded-sm shrink-0 border border-black';
                            dot.style.background = (picked.length || isActive) ? color : '#94a3b8';

                            btn.appendChild(txt);
                            btn.appendChild(dot);
                            btn.addEventListener('click', () => {
                                activeLeftKey = (activeLeftKey === r.key) ? null : r.key;
                                renderLinkerStudent();
                            });
                            leftCol.appendChild(btn);
                        });

                        cols.forEach(c => {
                            let matchedIdx = -1;
                            rows.forEach((r, rIdx) => {
                                if (matchedIdx === -1 && Array.isArray(savedPairs[r.key]) && savedPairs[r.key].includes(c.key)) {
                                    matchedIdx = rIdx;
                                }
                            });
                            const color = matchedIdx >= 0 ? lineColors[matchedIdx % lineColors.length] : '#94a3b8';
                            const bg = matchedIdx >= 0 ? bgColors[matchedIdx % bgColors.length] : '#ffffff';

                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'w-full text-left px-3.5 py-2.5 border-2 rounded-lg flex items-center gap-2.5 cursor-pointer transition-all hover:border-black';
                            btn.style.borderColor = matchedIdx >= 0 ? color : '#cbd5e1';
                            btn.style.background = bg;

                            const dot = document.createElement('span');
                            dot.setAttribute('data-s-right-dot', c.key);
                            dot.className = 'w-3 h-3 rounded-sm shrink-0 border border-black';
                            dot.style.background = color;

                            const txt = document.createElement('div');
                            txt.className = 'cbt-prose text-xs sm:text-sm font-medium text-slate-900 min-w-0';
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
                    window.addEventListener('resize', drawStudentLines);
                    renderLinkerStudent();
                } else {
                    const table = document.createElement('table');
                    table.className = 'w-full border-2 border-black text-xs';
                    const thead = document.createElement('thead');
                    thead.className = 'bg-[#0F172A] text-white';
                    const headRow = document.createElement('tr');
                    const thCorner = document.createElement('th');
                    thCorner.className = 'p-2.5 border border-black text-left';
                    thCorner.textContent = 'Pernyataan / Pasangan';
                    headRow.appendChild(thCorner);
                    cols.forEach(c => {
                        const th = document.createElement('th');
                        th.className = 'p-2.5 border border-black text-center cbt-prose !text-white [&_p]:!text-white [&_span]:!text-white';
                        th.innerHTML = c.html || c.key;
                        headRow.appendChild(th);
                    });
                    thead.appendChild(headRow);
                    table.appendChild(thead);

                    const tbody = document.createElement('tbody');
                    rows.forEach(r => {
                        const tr = document.createElement('tr');
                        tr.className = 'odd:bg-white even:bg-slate-50';
                        const tdLabel = document.createElement('td');
                        tdLabel.className = 'p-2.5 border border-black font-bold cbt-prose';
                        tdLabel.innerHTML = r.html || r.key;
                        tr.appendChild(tdLabel);

                        const rowPicked = Array.isArray(savedPairs[r.key]) ? savedPairs[r.key] : [];
                        cols.forEach(c => {
                            const td = document.createElement('td');
                            td.className = 'p-2.5 border border-black text-center';
                            const inp = document.createElement('input');
                            inp.type = isMulti ? 'checkbox' : 'radio';
                            inp.name = `match_${r.key}`;
                            inp.value = c.key;
                            inp.checked = rowPicked.includes(c.key);
                            inp.className = 'w-4 h-4 cursor-pointer';
                            inp.addEventListener('change', () => {
                                const nextPairs = {};
                                rows.forEach(rr => {
                                    const checkedCols = Array.from(table.querySelectorAll(`input[name="match_${rr.key}"]:checked`)).map(x => x.value);
                                    if (checkedCols.length > 0) nextPairs[rr.key] = checkedCols;
                                });
                                currentQuestion.student_answer = Object.keys(nextPairs).length > 0 ? { pairs: nextPairs } : null;
                                saveAnswerNow();
                            });
                            td.appendChild(inp);
                            tr.appendChild(td);
                        });
                        tbody.appendChild(tr);
                    });
                    table.appendChild(tbody);
                    area.appendChild(table);
                }
            } else if (qType === 4) {
                // Isian Singkat
                const inp = document.createElement('input');
                inp.type = 'text';
                inp.value = saved && saved.text ? saved.text : '';
                inp.placeholder = 'Ketik jawaban singkat Anda di sini...';
                inp.className = 'w-full px-4 py-3 border-2 border-black rounded-lg bg-slate-50 font-bold text-sm';
                inp.addEventListener('input', () => {
                    currentQuestion.student_answer = inp.value.trim() !== '' ? { text: inp.value } : null;
                    scheduleDebouncedSave();
                });
                area.appendChild(inp);
            } else {
                // Esai
                const ta = document.createElement('textarea');
                ta.rows = 5;
                ta.value = saved && saved.text ? saved.text : '';
                ta.placeholder = 'Tulis uraian jawaban Anda di sini...';
                ta.className = 'w-full px-4 py-3 border-2 border-black rounded-lg bg-slate-50 font-medium text-sm';
                ta.addEventListener('input', () => {
                    currentQuestion.student_answer = ta.value.trim() !== '' ? { text: ta.value } : null;
                    scheduleDebouncedSave();
                });
                area.appendChild(ta);
            }

            // Tombol navigasi
            document.getElementById('prevQuestionBtn').disabled = currentAlias <= 1;
            const isLast = currentAlias >= TOTAL_QUESTIONS;
            document.getElementById('nextQuestionBtn').classList.toggle('hidden', isLast);
            document.getElementById('finishExamBtn').classList.toggle('hidden', !isLast);

            if (typeof renderMathInElement === 'function') {
                renderMathInElement(document.getElementById('questionBodyContainer'), {
                    delimiters: [
                        { left: '$$', right: '$$', display: true },
                        { left: '$', right: '$', display: false },
                    ],
                });
            }
        }

        function renderModalGrid(grid) {
            const container = document.getElementById('questionGridContainer');
            if (!container) return;
            container.innerHTML = '';
            grid.forEach(item => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = item.alias_number;
                let bg = 'bg-white text-black';
                if (item.is_doubtful) bg = 'bg-[#FFD43B] text-black';
                else if (item.answered) bg = 'bg-[#20C997] text-black';
                const ring = item.alias_number === currentAlias ? 'ring-4 ring-[#5294FF]' : '';
                btn.className = `py-2 border-2 border-black rounded-lg font-mono font-black text-xs cursor-pointer ${bg} ${ring}`;
                btn.addEventListener('click', () => {
                    document.getElementById('questionGridDialog').close();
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
            setSaveStatus(`⏳ Mengirim ke server (${pending.length})...`, 'syncing');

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
                    setSaveStatus('⚠️ ' + (data.message || 'Sesi ujian berakhir'), 'error');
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
                setSaveStatus(`⚠️ Gagal kirim — tersimpan di perangkat (${count})`, 'error');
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
            currentQuestion.is_doubtful = document.getElementById('raguCheckbox').checked;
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
            const ok = await neoConfirm({
                title: 'Akhiri Ujian?',
                text: 'Apakah Anda yakin ingin mengakhiri dan mengumpulkan ujian ini?',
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
                neoAlert(`Masih ada ${remainingPending} jawaban tersimpan di perangkat yang belum diterima server. Tunggu hingga status menjadi "Tersimpan di server".`, 'warning', 'Menunggu Sinkronisasi');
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

        document.addEventListener('DOMContentLoaded', () => {
            refreshTimerUI();
            loadQuestion(1);
        });
    </script>
    @include('partials._neo-dialogs')
</body>
</html>
