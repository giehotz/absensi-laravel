@php
    $learningObjectiveVal = $learningObjectiveValue ?? '';
    $teachingActivityVal = $teachingActivityValue ?? '';
    $teachingProblemVal = $teachingProblemValue ?? '';
    $excludeIdVal = $excludeJournalId ?? null;
@endphp

<!-- Tujuan Pembelajaran + Salin dari Jurnal Terakhir -->
<div class="space-y-1.5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <label for="learningObjectiveInput" class="block text-xs font-bold text-black uppercase tracking-wider">
            Tujuan Pembelajaran <span class="text-rose-600">*</span>
        </label>
        <div class="flex flex-wrap items-center gap-2">
            <span id="copyLatestMeta" class="text-[11px] font-semibold text-slate-600">
                Pilih mata pelajaran untuk menyalin riwayat
            </span>
            <button type="button"
                    id="copyLatestJournalBtn"
                    disabled
                    class="neo-btn bg-[#E7F5FF] hover:bg-[#d0ebff] text-slate-900 px-3 py-1.5 min-h-[44px] sm:min-h-[34px] text-[11px] font-black border-2 border-black shadow-[2px_2px_0px_0px_#000] inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                <span>Salin dari Jurnal Terakhir</span>
            </button>
        </div>
    </div>
    <textarea id="learningObjectiveInput"
              name="learning_objective"
              rows="3"
              required
              placeholder="Contoh: Peserta didik mampu memahami konsep dasar perkalian aljabar dan menerapkannya dalam menyelesaikan soal cerita..."
              class="w-full neo-input px-3 py-2.5 text-xs font-medium bg-slate-50 focus:bg-white @error('learning_objective') border-rose-500 @enderror">{{ $learningObjectiveVal }}</textarea>
    @error('learning_objective')
        <p class="text-[11px] text-rose-600 font-bold mt-1">{{ $message }}</p>
    @enderror
</div>

<!-- Kegiatan Belajar Mengajar (KBM) Terstruktur 3 Tahap -->
<div class="space-y-3 rounded-lg border-2 border-black bg-slate-50/80 p-3.5 sm:p-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <span class="block text-xs font-bold text-black uppercase tracking-wider">
                Kegiatan Belajar Mengajar (KBM) <span class="text-rose-600">*</span>
            </span>
            <p class="text-[11px] font-medium text-slate-600">
                Isi secara berurutan atau pilih template cepat di bawah untuk langsung melengkapi 3 tahap KBM.
            </p>
        </div>
    </div>

    <!-- 4 Quick-Insert Chips KBM -->
    <div class="flex flex-wrap gap-2" role="group" aria-label="Template cepat kegiatan KBM">
        <button type="button"
                data-kbm-preset="materi_latihan"
                class="kbm-preset-chip min-h-[44px] sm:min-h-[34px] px-3 py-1.5 rounded-lg border-2 border-black bg-[#FFF9DB] hover:bg-[#FFD43B] text-black text-[11px] font-black shadow-[2px_2px_0px_0px_#000] cursor-pointer transition-colors">
            + Materi &amp; Latihan
        </button>
        <button type="button"
                data-kbm-preset="diskusi_lks"
                class="kbm-preset-chip min-h-[44px] sm:min-h-[34px] px-3 py-1.5 rounded-lg border-2 border-black bg-[#E7F5FF] hover:bg-[#74C0FC] text-black text-[11px] font-black shadow-[2px_2px_0px_0px_#000] cursor-pointer transition-colors">
            + Diskusi Kelompok / LKS
        </button>
        <button type="button"
                data-kbm-preset="praktik_demo"
                class="kbm-preset-chip min-h-[44px] sm:min-h-[34px] px-3 py-1.5 rounded-lg border-2 border-black bg-[#D3F9D8] hover:bg-[#69DB7C] text-black text-[11px] font-black shadow-[2px_2px_0px_0px_#000] cursor-pointer transition-colors">
            + Praktik / Demonstrasi
        </button>
        <button type="button"
                data-kbm-preset="evaluasi_ulangan"
                class="kbm-preset-chip min-h-[44px] sm:min-h-[34px] px-3 py-1.5 rounded-lg border-2 border-black bg-[#F3D9FA] hover:bg-[#DA77F2] text-black text-[11px] font-black shadow-[2px_2px_0px_0px_#000] cursor-pointer transition-colors">
            + Evaluasi / Ulangan
        </button>
    </div>

    <input type="hidden" id="teachingActivityInput" name="teaching_activity" value="{{ $teachingActivityVal }}">

    <div class="space-y-3 pt-1">
        <div>
            <label for="kbmPendahuluanInput" class="block text-[11px] font-black text-slate-800 uppercase tracking-wider mb-1">
                1. Pendahuluan <span class="font-semibold normal-case text-slate-500">(Opsional)</span>
            </label>
            <textarea id="kbmPendahuluanInput"
                      rows="2"
                      placeholder="Salam, doa, apersepsi, dan penyampaian tujuan pembelajaran."
                      class="w-full neo-input px-3 py-2 text-xs font-medium bg-white focus:bg-white"></textarea>
        </div>

        <div>
            <label for="kbmIntiInput" class="block text-[11px] font-black text-slate-900 uppercase tracking-wider mb-1">
                2. Kegiatan Inti <span class="text-rose-600">*</span>
            </label>
            <textarea id="kbmIntiInput"
                      rows="3"
                      required
                      placeholder="Penjelasan materi, diskusi kelompok/LKS, dan latihan soal."
                      class="w-full neo-input px-3 py-2 text-xs font-medium bg-white focus:bg-white @error('teaching_activity') border-rose-500 @enderror"></textarea>
        </div>

        <div>
            <label for="kbmPenutupInput" class="block text-[11px] font-black text-slate-800 uppercase tracking-wider mb-1">
                3. Penutup <span class="font-semibold normal-case text-slate-500">(Opsional)</span>
            </label>
            <textarea id="kbmPenutupInput"
                      rows="2"
                      placeholder="Refleksi bersama, kesimpulan materi, dan doa penutup."
                      class="w-full neo-input px-3 py-2 text-xs font-medium bg-white focus:bg-white"></textarea>
        </div>
    </div>

    @error('teaching_activity')
        <p class="text-[11px] text-rose-600 font-bold mt-1">{{ $message }}</p>
    @enderror
</div>

<!-- Permasalahan Dalam Proses KBM (Internal) + Quick Chips -->
<div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label for="teachingProblemInput" class="block text-xs font-bold text-black uppercase tracking-wider">
            Permasalahan Dalam Proses KBM (Opsional)
        </label>
        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-900 bg-amber-100 px-2 py-0.5 border border-amber-300 rounded">
            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <span>Internal (Hanya Anda &amp; Admin)</span>
        </span>
    </div>

    <div class="flex flex-wrap gap-2" role="group" aria-label="Pilihan cepat permasalahan KBM">
        <button type="button"
                data-problem-chip="KBM berjalan kondusif tanpa kendala"
                class="problem-chip min-h-[44px] sm:min-h-[32px] px-2.5 py-1 rounded-md border border-black bg-emerald-50 hover:bg-emerald-100 text-emerald-950 text-[11px] font-bold cursor-pointer transition-colors">
            + KBM berjalan kondusif tanpa kendala
        </button>
        <button type="button"
                data-problem-chip="Sebagian siswa memerlukan pendampingan khusus"
                class="problem-chip min-h-[44px] sm:min-h-[32px] px-2.5 py-1 rounded-md border border-black bg-amber-50 hover:bg-amber-100 text-amber-950 text-[11px] font-bold cursor-pointer transition-colors">
            + Sebagian siswa memerlukan pendampingan khusus
        </button>
        <button type="button"
                data-problem-chip="Kendala alokasi waktu / media pembelajaran"
                class="problem-chip min-h-[44px] sm:min-h-[32px] px-2.5 py-1 rounded-md border border-black bg-rose-50 hover:bg-rose-100 text-rose-950 text-[11px] font-bold cursor-pointer transition-colors">
            + Kendala alokasi waktu / media pembelajaran
        </button>
    </div>

    <textarea id="teachingProblemInput"
              name="teaching_problem"
              rows="3"
              placeholder="Catatan kendala, kesulitan pemahaman siswa tertentu, atau fasilitas KBM yang bermasalah. (Kolom ini tidak ditampilkan ke siswa)"
              class="w-full neo-input px-3 py-2.5 text-xs font-medium bg-slate-50 focus:bg-white @error('teaching_problem') border-rose-500 @enderror">{{ $teachingProblemVal }}</textarea>
    @error('teaching_problem')
        <p class="text-[11px] text-rose-600 font-bold mt-1">{{ $message }}</p>
    @enderror
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const subjectSelect = document.getElementById('subjectSelect');
        const scheduleSelect = document.getElementById('scheduleSelect');
        const objectiveInput = document.getElementById('learningObjectiveInput');
        const hiddenInput = document.getElementById('teachingActivityInput');
        const pendahuluanInput = document.getElementById('kbmPendahuluanInput');
        const intiInput = document.getElementById('kbmIntiInput');
        const penutupInput = document.getElementById('kbmPenutupInput');
        const problemInput = document.getElementById('teachingProblemInput');
        const copyBtn = document.getElementById('copyLatestJournalBtn');
        const copyMeta = document.getElementById('copyLatestMeta');

        if (!hiddenInput || !pendahuluanInput || !intiInput || !penutupInput) return;

        const form = hiddenInput.closest('form');
        const latestEndpoint = @json(route('guru.teaching-journals.latest'));
        const excludeJournalId = @json($excludeIdVal);

        const kbmPresets = {
            materi_latihan: {
                pendahuluan: 'Salam, doa bersama, pengecekan presensi, apersepsi materi sebelumnya, dan penyampaian tujuan pembelajaran.',
                inti: 'Penjelasan materi pokok secara interaktif, tanya jawab, serta pengerjaan latihan soal terbimbing dan mandiri.',
                penutup: 'Refleksi pemahaman siswa, menyimpulkan poin penting pembelajaran, informasi materi berikutnya, dan doa penutup.'
            },
            diskusi_lks: {
                pendahuluan: 'Salam, doa bersama, apersepsi kontekstual, penyampaian tujuan pembelajaran, dan pembagian kelompok.',
                inti: 'Eksplorasi materi melalui diskusi kelompok menggunakan LKS, pendampingan guru, dan presentasi hasil kelompok.',
                penutup: 'Penguatan konsep oleh guru, refleksi kerja kelompok, penyimpulan materi, dan salam penutup.'
            },
            praktik_demo: {
                pendahuluan: 'Salam, doa, pengecekan kesiapan alat/bahan praktik, dan penjelasan langkah kerja kegiatan.',
                inti: 'Demonstrasi langkah praktik oleh guru dilanjutkan praktik langsung oleh peserta didik dengan bimbingan aktif.',
                penutup: 'Evaluasi hasil praktik, umpan balik perbaikan, perapian alat belajar, kesimpulan, dan doa penutup.'
            },
            evaluasi_ulangan: {
                pendahuluan: 'Salam, doa bersama, pengecekan kesiapan peserta didik, dan penyampaian tata tertib evaluasi.',
                inti: 'Pelaksanaan evaluasi/ulangan untuk mengukur ketercapaian tujuan pembelajaran secara jujur dan mandiri.',
                penutup: 'Pengumpulan hasil pekerjaan siswa, pembahasan singkat kendala soal, dan doa penutup.'
            }
        };

        const problemPresets = Array.from(document.querySelectorAll('.problem-chip')).map(
            (btn) => btn.getAttribute('data-problem-chip') || ''
        );

        function parseKbmStages(rawText) {
            const text = String(rawText || '').replace(/\r\n/g, '\n').trim();
            if (!text) {
                return { pendahuluan: '', inti: '', penutup: '' };
            }

            const markerRegex = /(?:^|\n)\s*([123])\.\s*(?:Pendahuluan|Kegiatan Inti|Penutup)\s*:\s*/gi;
            const matches = [...text.matchAll(markerRegex)];

            if (matches.length === 0) {
                return { pendahuluan: '', inti: text, penutup: '' };
            }

            const result = { pendahuluan: '', inti: '', penutup: '' };
            matches.forEach((match, idx) => {
                const start = match.index + match[0].length;
                const end = idx + 1 < matches.length ? matches[idx + 1].index : text.length;
                const body = text.slice(start, end).trim();
                if (match[1] === '1') result.pendahuluan = body;
                if (match[1] === '2') result.inti = body;
                if (match[1] === '3') result.penutup = body;
            });

            return result;
        }

        function applyKbmText(rawText) {
            const stages = parseKbmStages(rawText);
            pendahuluanInput.value = stages.pendahuluan;
            intiInput.value = stages.inti;
            penutupInput.value = stages.penutup;
            syncTeachingActivityHidden();
        }

        function syncTeachingActivityHidden() {
            const parts = [];
            const p1 = pendahuluanInput.value.trim();
            const p2 = intiInput.value.trim();
            const p3 = penutupInput.value.trim();

            if (p1) parts.push(`1. Pendahuluan: ${p1}`);
            if (p2) parts.push(`2. Kegiatan Inti: ${p2}`);
            if (p3) parts.push(`3. Penutup: ${p3}`);

            hiddenInput.value = parts.join('\n');
        }

        // Inisialisasi awal dari nilai old() / existing model saat edit
        applyKbmText(hiddenInput.value);

        [pendahuluanInput, intiInput, penutupInput].forEach((el) => {
            el.addEventListener('input', syncTeachingActivityHidden);
        });

        form?.addEventListener('submit', syncTeachingActivityHidden);

        // Quick-insert chips KBM (mengisi 3 tahap sekaligus)
        document.querySelectorAll('.kbm-preset-chip').forEach((chip) => {
            chip.addEventListener('click', function () {
                const preset = kbmPresets[this.getAttribute('data-kbm-preset')];
                if (!preset) return;
                pendahuluanInput.value = preset.pendahuluan;
                intiInput.value = preset.inti;
                penutupInput.value = preset.penutup;
                syncTeachingActivityHidden();
                intiInput.focus();
            });
        });

        // Quick-insert chips Permasalahan KBM
        document.querySelectorAll('.problem-chip').forEach((chip) => {
            chip.addEventListener('click', function () {
                if (!problemInput) return;
                const phrase = (this.getAttribute('data-problem-chip') || '').trim();
                if (!phrase) return;

                const current = problemInput.value.trim();
                if (!current || problemPresets.includes(current)) {
                    problemInput.value = phrase;
                } else if (!current.toLowerCase().includes(phrase.toLowerCase())) {
                    problemInput.value = `${current}\n${phrase}`;
                }
            });
        });

        // Tombol "Salin dari Jurnal Terakhir" (mapel sama milik guru login, tanpa menyalin Permasalahan KBM)
        let latestJournalPayload = null;

        async function refreshLatestJournalAvailability() {
            if (!copyBtn || !subjectSelect) return;

            const subjectId = subjectSelect.value;
            latestJournalPayload = null;
            copyBtn.disabled = true;

            if (!subjectId) {
                if (copyMeta) copyMeta.textContent = 'Pilih mata pelajaran untuk menyalin riwayat';
                return;
            }

            if (copyMeta) copyMeta.textContent = 'Memeriksa riwayat jurnal...';

            try {
                const params = new URLSearchParams({ subject_id: subjectId });
                if (excludeJournalId) {
                    params.set('exclude_id', String(excludeJournalId));
                }

                const res = await fetch(`${latestEndpoint}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!res.ok) {
                    if (copyMeta) copyMeta.textContent = 'Riwayat jurnal tidak tersedia';
                    return;
                }

                const data = await res.json();
                if (data.found && data.journal) {
                    latestJournalPayload = data.journal;
                    copyBtn.disabled = false;
                    if (copyMeta) {
                        copyMeta.textContent = `Riwayat terakhir: Pertemuan Ke-${data.journal.meeting_number} (${data.journal.date_formatted})`;
                    }
                } else {
                    if (copyMeta) copyMeta.textContent = 'Belum ada jurnal sebelumnya pada mapel ini';
                }
            } catch (err) {
                if (copyMeta) copyMeta.textContent = 'Gagal memeriksa riwayat jurnal';
            }
        }

        copyBtn?.addEventListener('click', function () {
            if (!latestJournalPayload) return;

            if (objectiveInput) {
                objectiveInput.value = latestJournalPayload.learning_objective || '';
            }
            applyKbmText(latestJournalPayload.teaching_activity || '');
            // Jangan pernah menyalin Permasalahan KBM (teaching_problem)
        });

        subjectSelect?.addEventListener('change', refreshLatestJournalAvailability);
        scheduleSelect?.addEventListener('change', refreshLatestJournalAvailability);
        refreshLatestJournalAvailability();
    });
</script>
