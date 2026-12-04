@php
    $isEdit = $bank !== null;
    $oldClasses = array_map('intval', old('target_class_ids', $bank?->target_class_ids ?? []));
    $selectedJenisId = (int) old('ujian_jenis_id', $bank?->ujian_jenis_id ?? $defaultJenisId ?? 0);
    $selectedSubjectId = (int) old('subject_id', $bank?->subject_id ?? 0);
    $selectedTeacherId = (int) old('teacher_id', $bank?->teacher_id ?? 0);

    $classGradeMap = [];
    foreach ($classes as $cls) {
        preg_match('/\d+/', $cls->name, $matches);
        $classGradeMap[$cls->id] = (string) ($matches[0] ?? $cls->level);
    }

    $initialGradeLevel = 'all';
    if (! empty($oldClasses)) {
        $firstSelectedLevel = $classGradeMap[$oldClasses[0]] ?? null;
        if ($firstSelectedLevel && in_array($firstSelectedLevel, $gradeLevels, true)) {
            $initialGradeLevel = $firstSelectedLevel;
        }
    }

    $quotaDefaults = [
        'pg' => ['display' => 20, 'weight' => 40],
        'kompleks' => ['display' => 5, 'weight' => 20],
        'jodohkan' => ['display' => 5, 'weight' => 15],
        'isian' => ['display' => 5, 'weight' => 10],
        'esai' => ['display' => 5, 'weight' => 15],
    ];
@endphp

@if(! $activeYear)
    <div class="bg-[#FFF3BF] border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 text-sm font-semibold text-amber-950">
        Belum ada tahun ajaran/semester aktif. Aktifkan terlebih dahulu di menu Akademik sebelum membuat bank soal.
    </div>
@endif

<form method="POST"
      action="{{ $isEdit ? route('cbt.manage.bank-soal.update', $bank) : route('cbt.manage.bank-soal.store') }}"
      class="space-y-6" id="bankSoalForm">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    {{-- Jenjang mengikuti AttendanceSetting secara otomatis --}}
    <input type="hidden" id="level" name="level" value="{{ old('level', $bank?->level ?? $defaultLevel) }}">

    {{-- Bagian 1: Identitas & Target Kelas --}}
    <section class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-5 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b-2 border-black">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-[#5294FF] border-2 border-black text-white font-black text-xs flex items-center justify-center shadow-[2px_2px_0px_0px_#000]">1</span>
                <h2 class="font-heading font-black text-sm uppercase tracking-wide text-slate-900">Identitas Bank Soal &amp; Kelas Tujuan</h2>
            </div>
            @if($activePeriode ?? null)
                <span class="neo-badge bg-[#D3F9D8] text-emerald-950">
                    Periode Aktif: {{ $activePeriode->nama_periode }}
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div>
                <label for="ujian_jenis_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                    Jenis Ujian <span class="text-rose-600">*</span>
                </label>
                <select id="ujian_jenis_id" name="ujian_jenis_id" class="neo-input w-full text-xs font-bold bg-white" required>
                    <option value="">-- Pilih Jenis Ujian --</option>
                    @foreach($jenisList as $jenis)
                        <option value="{{ $jenis->id }}" @selected($selectedJenisId === (int) $jenis->id)>
                            {{ $jenis->nama_jenis }}{{ $jenis->kode_jenis ? ' ('.$jenis->kode_jenis.')' : '' }}{{ (int) ($defaultJenisId ?? 0) === (int) $jenis->id ? ' ★ Aktif' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="subject_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                    Mata Pelajaran <span class="text-rose-600">*</span>
                </label>
                <select id="subject_id" name="subject_id" class="neo-input w-full text-xs font-bold bg-white" required>
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected($selectedSubjectId === (int) $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="teacher_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                    Guru Pengampu <span class="text-rose-600">*</span>
                </label>
                @if($canSelectTeacher)
                    <select id="teacher_id" name="teacher_id" class="neo-input w-full text-xs font-bold bg-white" required>
                        <option value="">-- Pilih Guru --</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected($selectedTeacherId === (int) $teacher->id)>
                                {{ $teacher->user?->name ?? 'Guru #'.$teacher->id }}
                            </option>
                        @endforeach
                    </select>
                    <div id="teacherMappingHint" class="mt-1.5 text-[11px] font-bold text-slate-600 hidden"></div>
                @else
                    <div class="neo-input w-full text-xs font-bold bg-slate-100 text-slate-800">{{ auth()->user()->name }}</div>
                @endif
            </div>

            <div>
                <label for="grade_level" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                    Tingkat Kelas
                </label>
                <select id="grade_level" class="neo-input w-full text-xs font-bold bg-white">
                    <option value="all" @selected($initialGradeLevel === 'all')>Semua Tingkat ({{ implode(', ', $gradeLevels) }})</option>
                    @foreach($gradeLevels as $gLevel)
                        <option value="{{ $gLevel }}" @selected($initialGradeLevel === (string) $gLevel)>Kelas {{ $gLevel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Chip Pemilih Kelas Tujuan --}}
        <div class="p-4 bg-slate-50 border-2 border-black rounded-lg space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-700">
                    Pilih Kelas Tujuan <span class="text-rose-600">*</span>
                </span>
                <button type="button" id="selectVisibleClassesBtn"
                        class="px-2.5 py-1 text-[11px] font-black bg-[#FFD43B] hover:bg-yellow-400 text-black border border-black rounded shadow-[1.5px_1.5px_0px_0px_#000] cursor-pointer">
                    Pilih Semua Kelas Tampil
                </button>
            </div>

            <div id="classList" class="flex flex-wrap gap-2">
                @foreach($classes as $schoolClass)
                    @php $grade = $classGradeMap[$schoolClass->id] ?? (string) $schoolClass->level; @endphp
                    <label data-grade="{{ $grade }}"
                           class="class-option inline-flex items-center gap-2 px-3 py-1.5 border-2 border-black rounded-lg bg-white shadow-[2px_2px_0px_0px_#000] cursor-pointer hover:bg-[#FFF9DB] transition-all select-none">
                        <input type="checkbox" name="target_class_ids[]" value="{{ $schoolClass->id }}" class="class-checkbox w-4 h-4 accent-blue-600"
                               @checked(in_array($schoolClass->id, $oldClasses, true))>
                        <span class="text-xs font-black text-slate-900">{{ $schoolClass->name }}</span>
                    </label>
                @endforeach
            </div>

            @if($classes->isEmpty())
                <p class="text-xs font-bold text-slate-500">Belum ada kelas pada tahun ajaran aktif.</p>
            @endif
        </div>
    </section>

    {{-- Bagian 2: 5 Kartu Tipe Soal Neo-Brutalism (Grid 2 + 3) --}}
    <section class="space-y-4">
        <div class="flex items-center gap-2.5">
            <span class="w-7 h-7 rounded-lg bg-[#20C997] border-2 border-black text-black font-black text-xs flex items-center justify-center shadow-[2px_2px_0px_0px_#000]">2</span>
            <h2 class="font-heading font-black text-sm uppercase tracking-wide text-slate-900">Komposisi Soal &amp; Bobot Nilai</h2>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            {{-- 1. Pilihan Ganda --}}
            <div class="bg-[#E7F5FF] border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 space-y-3">
                <div class="font-heading font-black text-xs uppercase text-blue-950">1. Soal Pilihan Ganda</div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="pg_display" class="block text-[11px] font-black text-slate-700 mb-1">Jml. Tampil</label>
                        <input id="pg_display" type="number" name="pg_display" min="0" max="500" required
                               value="{{ old('pg_display', $bank?->pg_display ?? $quotaDefaults['pg']['display']) }}"
                               class="neo-input w-full text-xs font-bold bg-white display-input">
                    </div>
                    <div>
                        <label for="pg_weight" class="block text-[11px] font-black text-slate-700 mb-1">Bobot %</label>
                        <input id="pg_weight" type="number" name="pg_weight" min="0" max="100" step="0.01" required
                               value="{{ old('pg_weight', $bank?->pg_weight ?? $quotaDefaults['pg']['weight']) }}"
                               class="neo-input w-full text-xs font-bold bg-white weight-input">
                    </div>
                    <div>
                        <label for="option_count" class="block text-[11px] font-black text-slate-700 mb-1">Opsi Jawaban</label>
                        <select id="option_count" name="option_count" class="neo-input w-full text-xs font-bold bg-white" required>
                            @foreach([2, 3, 4, 5] as $count)
                                <option value="{{ $count }}" @selected((int) old('option_count', $bank?->option_count ?? $defaultOptionCount) === $count)>{{ $count }} Opsi</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- 2. Pilihan Ganda Kompleks --}}
            <div class="bg-[#FFF9DB] border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 space-y-3">
                <div class="font-heading font-black text-xs uppercase text-amber-950">2. Soal Ganda Kompleks</div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="kompleks_display" class="block text-[11px] font-black text-slate-700 mb-1">Jml. Tampil</label>
                        <input id="kompleks_display" type="number" name="kompleks_display" min="0" max="500" required
                               value="{{ old('kompleks_display', $bank?->kompleks_display ?? $quotaDefaults['kompleks']['display']) }}"
                               class="neo-input w-full text-xs font-bold bg-white display-input">
                    </div>
                    <div>
                        <label for="kompleks_weight" class="block text-[11px] font-black text-slate-700 mb-1">Bobot %</label>
                        <input id="kompleks_weight" type="number" name="kompleks_weight" min="0" max="100" step="0.01" required
                               value="{{ old('kompleks_weight', $bank?->kompleks_weight ?? $quotaDefaults['kompleks']['weight']) }}"
                               class="neo-input w-full text-xs font-bold bg-white weight-input">
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- 3. Menjodohkan --}}
            <div class="bg-[#FFE3E3] border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 space-y-3">
                <div class="font-heading font-black text-xs uppercase text-rose-950">3. Soal Menjodohkan</div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="jodohkan_display" class="block text-[11px] font-black text-slate-700 mb-1">Jml. Tampil</label>
                        <input id="jodohkan_display" type="number" name="jodohkan_display" min="0" max="500" required
                               value="{{ old('jodohkan_display', $bank?->jodohkan_display ?? $quotaDefaults['jodohkan']['display']) }}"
                               class="neo-input w-full text-xs font-bold bg-white display-input">
                    </div>
                    <div>
                        <label for="jodohkan_weight" class="block text-[11px] font-black text-slate-700 mb-1">Bobot %</label>
                        <input id="jodohkan_weight" type="number" name="jodohkan_weight" min="0" max="100" step="0.01" required
                               value="{{ old('jodohkan_weight', $bank?->jodohkan_weight ?? $quotaDefaults['jodohkan']['weight']) }}"
                               class="neo-input w-full text-xs font-bold bg-white weight-input">
                    </div>
                </div>
            </div>

            {{-- 4. Isian Singkat --}}
            <div class="bg-[#D3F9D8] border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 space-y-3">
                <div class="font-heading font-black text-xs uppercase text-emerald-950">4. Soal Isian Singkat</div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="isian_display" class="block text-[11px] font-black text-slate-700 mb-1">Jml. Tampil</label>
                        <input id="isian_display" type="number" name="isian_display" min="0" max="500" required
                               value="{{ old('isian_display', $bank?->isian_display ?? $quotaDefaults['isian']['display']) }}"
                               class="neo-input w-full text-xs font-bold bg-white display-input">
                    </div>
                    <div>
                        <label for="isian_weight" class="block text-[11px] font-black text-slate-700 mb-1">Bobot %</label>
                        <input id="isian_weight" type="number" name="isian_weight" min="0" max="100" step="0.01" required
                               value="{{ old('isian_weight', $bank?->isian_weight ?? $quotaDefaults['isian']['weight']) }}"
                               class="neo-input w-full text-xs font-bold bg-white weight-input">
                    </div>
                </div>
            </div>

            {{-- 5. Uraian / Esai --}}
            <div class="bg-[#F3D9FA] border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 space-y-3">
                <div class="font-heading font-black text-xs uppercase text-purple-950">5. Soal Uraian / Esai</div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="esai_display" class="block text-[11px] font-black text-slate-700 mb-1">Jml. Tampil</label>
                        <input id="esai_display" type="number" name="esai_display" min="0" max="500" required
                               value="{{ old('esai_display', $bank?->esai_display ?? $quotaDefaults['esai']['display']) }}"
                               class="neo-input w-full text-xs font-bold bg-white display-input">
                    </div>
                    <div>
                        <label for="esai_weight" class="block text-[11px] font-black text-slate-700 mb-1">Bobot %</label>
                        <input id="esai_weight" type="number" name="esai_weight" min="0" max="100" step="0.01" required
                               value="{{ old('esai_weight', $bank?->esai_weight ?? $quotaDefaults['esai']['weight']) }}"
                               class="neo-input w-full text-xs font-bold bg-white weight-input">
                    </div>
                </div>
            </div>
        </div>

        {{-- Ringkasan Live Total Soal/Bobot + KKM, Agama, Status --}}
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 items-stretch">
            <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 flex items-center justify-around">
                <div class="text-center">
                    <div class="text-[11px] font-black uppercase text-slate-500">Total Soal</div>
                    <div id="totalQuestionsDisplay" class="text-2xl font-black text-slate-900 mt-0.5">0</div>
                </div>
                <div class="w-0.5 h-10 bg-slate-200"></div>
                <div class="text-center">
                    <div class="text-[11px] font-black uppercase text-slate-500">Total Bobot</div>
                    <div class="mt-0.5">
                        <span id="weightTotal" class="neo-badge bg-slate-100 text-slate-900 text-sm">0%</span>
                    </div>
                </div>
            </div>

            <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4">
                <label for="kkm" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">KKM <span class="text-rose-600">*</span></label>
                <input type="number" id="kkm" name="kkm" min="0" max="100" step="0.01" required
                       value="{{ old('kkm', $bank?->kkm ?? 75) }}" class="neo-input w-full text-xs font-bold">
            </div>

            <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4">
                <label for="religion_filter" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Filter Agama <span class="text-slate-400 font-bold">(Opsional)</span></label>
                <input type="text" id="religion_filter" name="religion_filter" maxlength="50"
                       value="{{ old('religion_filter', $bank?->religion_filter) }}"
                       class="neo-input w-full text-xs font-bold" placeholder="Kosongkan jika umum (mis. Islam)">
            </div>

            <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 flex items-center">
                <label class="flex items-center gap-2.5 w-full cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" class="w-4 h-4 accent-blue-600"
                           @checked(old('is_active', $bank?->is_active ?? true))>
                    <div>
                        <span class="block text-xs font-black text-slate-900">Bank Soal Aktif</span>
                        <span class="block text-[10px] font-semibold text-slate-500">Dapat dijadwalkan untuk ujian CBT</span>
                    </div>
                </label>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $isEdit ? route('cbt.manage.bank-soal.show', $bank) : route('cbt.manage.bank-soal.index') }}"
           class="neo-btn bg-white px-5 py-2.5 text-xs">Batal</a>
        <button type="submit" class="neo-btn bg-[#5294FF] text-white px-6 py-2.5 text-xs font-black cursor-pointer">
            {{ $isEdit ? 'Simpan Perubahan' : '+ Buat Bank Soal' }}
        </button>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const isEditMode = @json($isEdit);
    const hasOldTeacher = @json(old('teacher_id') !== null);
    const teachingMap = @json($teachingMap ?? []);

    const gradeSelect = document.getElementById('grade_level');
    const classOptions = Array.from(document.querySelectorAll('.class-option'));
    const selectVisibleBtn = document.getElementById('selectVisibleClassesBtn');
    const subjectSelect = document.getElementById('subject_id');
    const teacherSelect = document.getElementById('teacher_id');
    const teacherHint = document.getElementById('teacherMappingHint');
    const displayInputs = Array.from(document.querySelectorAll('.display-input'));
    const weightInputs = Array.from(document.querySelectorAll('.weight-input'));
    const totalQuestionsDisplay = document.getElementById('totalQuestionsDisplay');
    const weightTotal = document.getElementById('weightTotal');

    const originalTeacherOptions = teacherSelect
        ? Array.from(teacherSelect.options).filter(o => o.value !== '').map(o => ({ value: o.value, text: o.text }))
        : [];

    function filterClasses() {
        const grade = gradeSelect ? gradeSelect.value : 'all';
        classOptions.forEach(function (option) {
            const match = grade === 'all' || option.dataset.grade === grade;
            option.classList.toggle('hidden', !match);
        });
    }

    function getSelectedClassIds() {
        return classOptions
            .map(o => o.querySelector('.class-checkbox'))
            .filter(cb => cb && cb.checked)
            .map(cb => parseInt(cb.value, 10));
    }

    function resolveTeacherMapping(allowAutoSelect) {
        if (!subjectSelect || !teacherSelect) return;

        const subjectId = parseInt(subjectSelect.value || '0', 10);
        const currentSelected = teacherSelect.value;

        if (!subjectId) {
            if (teacherHint) teacherHint.classList.add('hidden');
            return;
        }

        const selectedClasses = getSelectedClassIds();
        let matched = teachingMap.filter(m => m.subject_id === subjectId);
        if (selectedClasses.length > 0) {
            const classMatched = matched.filter(m => selectedClasses.includes(m.school_class_id));
            if (classMatched.length > 0) {
                matched = classMatched;
            }
        }

        const uniqueTeacherIds = Array.from(new Set(matched.map(m => String(m.teacher_id))));

        // Rebuild options: matched teachers first (or all if 0 matched)
        teacherSelect.innerHTML = '';
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.text = '-- Pilih Guru --';
        teacherSelect.appendChild(placeholder);

        if (uniqueTeacherIds.length > 0) {
            originalTeacherOptions
                .filter(opt => uniqueTeacherIds.includes(opt.value))
                .forEach(opt => {
                    const el = document.createElement('option');
                    el.value = opt.value;
                    el.text = opt.text;
                    teacherSelect.appendChild(el);
                });

            const otherOpts = originalTeacherOptions.filter(opt => !uniqueTeacherIds.includes(opt.value));
            if (otherOpts.length > 0) {
                const grp = document.createElement('optgroup');
                grp.label = 'Guru Lainnya (Di luar pemetaan mapel)';
                otherOpts.forEach(opt => {
                    const el = document.createElement('option');
                    el.value = opt.value;
                    el.text = opt.text;
                    grp.appendChild(el);
                });
                teacherSelect.appendChild(grp);
            }
        } else {
            originalTeacherOptions.forEach(opt => {
                const el = document.createElement('option');
                el.value = opt.value;
                el.text = opt.text;
                teacherSelect.appendChild(el);
            });
        }

        if (!allowAutoSelect && currentSelected) {
            teacherSelect.value = currentSelected;
        } else if (uniqueTeacherIds.length === 1) {
            teacherSelect.value = uniqueTeacherIds[0];
        } else if (uniqueTeacherIds.includes(currentSelected)) {
            teacherSelect.value = currentSelected;
        } else {
            teacherSelect.value = '';
        }

        if (teacherHint) {
            teacherHint.classList.remove('hidden', 'text-emerald-700', 'text-amber-800', 'text-slate-600');
            if (uniqueTeacherIds.length === 1) {
                teacherHint.textContent = '✓ Otomatis dipetakan dari penugasan mengajar';
                teacherHint.classList.add('text-emerald-700');
            } else if (uniqueTeacherIds.length > 1) {
                teacherHint.textContent = `⚠ Mapel diampu ${uniqueTeacherIds.length} guru — silakan pilih salah satu secara manual`;
                teacherHint.classList.add('text-amber-800');
            } else {
                teacherHint.textContent = 'Belum ada pemetaan khusus untuk mapel ini — pilih guru manual';
                teacherHint.classList.add('text-slate-600');
            }
        }
    }

    function updateSummaries() {
        const totalQ = displayInputs.reduce((sum, input) => sum + (parseInt(input.value, 10) || 0), 0);
        if (totalQuestionsDisplay) {
            totalQuestionsDisplay.textContent = totalQ;
        }

        const totalW = weightInputs.reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);
        if (weightTotal) {
            weightTotal.textContent = totalW.toFixed(2).replace(/\.00$/, '') + '%';
            weightTotal.classList.toggle('bg-[#D3F9D8]', Math.abs(totalW - 100) < 0.01);
            weightTotal.classList.toggle('bg-[#FFE3E3]', Math.abs(totalW - 100) >= 0.01);
        }
    }

    if (gradeSelect) {
        gradeSelect.addEventListener('change', filterClasses);
    }

    if (selectVisibleBtn) {
        selectVisibleBtn.addEventListener('click', function () {
            const visibleCheckboxes = classOptions
                .filter(o => !o.classList.contains('hidden'))
                .map(o => o.querySelector('.class-checkbox'))
                .filter(Boolean);
            const allChecked = visibleCheckboxes.length > 0 && visibleCheckboxes.every(cb => cb.checked);
            visibleCheckboxes.forEach(cb => { cb.checked = !allChecked; });
            resolveTeacherMapping(!isEditMode);
        });
    }

    if (subjectSelect) {
        subjectSelect.addEventListener('change', () => resolveTeacherMapping(true));
    }

    classOptions.forEach(opt => {
        const cb = opt.querySelector('.class-checkbox');
        if (cb) {
            cb.addEventListener('change', () => resolveTeacherMapping(!isEditMode));
        }
    });

    displayInputs.forEach(input => input.addEventListener('input', updateSummaries));
    weightInputs.forEach(input => input.addEventListener('input', updateSummaries));

    filterClasses();
    updateSummaries();
    resolveTeacherMapping(!isEditMode && !hasOldTeacher);
})();
</script>
@endpush
