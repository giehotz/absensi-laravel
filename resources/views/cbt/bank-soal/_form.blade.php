@php
    $isEdit = $bank !== null;
    $oldClasses = array_map('intval', old('target_class_ids', $bank?->target_class_ids ?? []));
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

    <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 space-y-4">
        <div class="flex items-center gap-2 pb-2 border-b-2 border-dashed border-slate-300">
            <span class="w-7 h-7 rounded-md bg-[#5294FF] border-2 border-black text-white font-black text-xs flex items-center justify-center">1</span>
            <h2 class="font-heading font-black text-sm uppercase tracking-wide">Identitas Bank Soal</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="ujian_jenis_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Jenis Ujian <span class="text-red-600">*</span></label>
                <select id="ujian_jenis_id" name="ujian_jenis_id" class="neo-input w-full text-sm bg-white" required>
                    <option value="">Pilih jenis ujian</option>
                    @foreach($jenisList as $jenis)
                        <option value="{{ $jenis->id }}" @selected((int) old('ujian_jenis_id', $bank?->ujian_jenis_id) === $jenis->id)>
                            {{ $jenis->nama_jenis }}{{ $jenis->kode_jenis ? ' ('.$jenis->kode_jenis.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="subject_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Mata Pelajaran <span class="text-red-600">*</span></label>
                <select id="subject_id" name="subject_id" class="neo-input w-full text-sm bg-white" required>
                    <option value="">Pilih mata pelajaran</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((int) old('subject_id', $bank?->subject_id) === $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="teacher_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Guru Pemilik Bank <span class="text-red-600">*</span></label>
                @if($canSelectTeacher)
                    <select id="teacher_id" name="teacher_id" class="neo-input w-full text-sm bg-white" required>
                        <option value="">Pilih guru</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((int) old('teacher_id', $bank?->teacher_id) === $teacher->id)>{{ $teacher->user?->name ?? 'Guru #'.$teacher->id }}</option>
                        @endforeach
                    </select>
                @else
                    <div class="neo-input w-full text-sm bg-slate-100">{{ auth()->user()->name }}</div>
                @endif
            </div>

            <div>
                <label for="level" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Jenjang <span class="text-red-600">*</span></label>
                <select id="level" name="level" class="neo-input w-full text-sm bg-white" required>
                    @foreach($levels as $levelOption)
                        <option value="{{ $levelOption }}" @selected(old('level', $bank?->level ?? $defaultLevel) === $levelOption)>{{ $levelOption }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="option_count" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Jumlah Opsi PG <span class="text-red-600">*</span></label>
                <select id="option_count" name="option_count" class="neo-input w-full text-sm bg-white" required>
                    @foreach([2, 3, 4, 5] as $count)
                        <option value="{{ $count }}" @selected((int) old('option_count', $bank?->option_count ?? $defaultOptionCount) === $count)>{{ $count }} opsi</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="religion_filter" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Filter Agama <span class="text-slate-400 font-bold">(opsional)</span></label>
                <input type="text" id="religion_filter" name="religion_filter" maxlength="50"
                       value="{{ old('religion_filter', $bank?->religion_filter) }}"
                       class="neo-input w-full text-sm" placeholder="mis. Islam / Kristen / Umum">
            </div>

            <div>
                <label for="kkm" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">KKM <span class="text-red-600">*</span></label>
                <input type="number" id="kkm" name="kkm" min="0" max="100" step="0.01" required
                       value="{{ old('kkm', $bank?->kkm ?? 75) }}" class="neo-input w-full text-sm">
            </div>

            <label class="flex items-center gap-2.5 self-end px-3 py-2 border-2 border-black rounded-lg bg-[#F8FAFC] shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                <input type="checkbox" name="is_active" value="1" class="w-4 h-4 accent-blue-600"
                       @checked(old('is_active', $bank?->is_active ?? true))>
                <span class="text-xs font-bold text-slate-700">Bank soal aktif</span>
            </label>
        </div>
    </section>

    <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b-2 border-dashed border-slate-300">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-md bg-[#845EF7] border-2 border-black text-white font-black text-xs flex items-center justify-center">2</span>
                <h2 class="font-heading font-black text-sm uppercase tracking-wide">Kelas Tujuan</h2>
            </div>
            <span class="text-[11px] font-semibold text-slate-500">Kelas yang tampil mengikuti jenjang terpilih.</span>
        </div>

        <div id="classList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
            @foreach($classes as $class)
                @php $classLevel = strtoupper((string) $class->level); @endphp
                <label data-level="{{ $classLevel }}"
                       class="class-option flex items-center gap-2 px-3 py-2 border-2 border-black rounded-lg bg-white shadow-[2px_2px_0px_0px_#000] cursor-pointer hover:bg-[#FFFBEB] transition-colors">
                    <input type="checkbox" name="target_class_ids[]" value="{{ $class->id }}" class="w-4 h-4 accent-purple-600"
                           @checked(in_array($class->id, $oldClasses, true))>
                    <span class="text-xs font-bold text-slate-700">{{ $class->name }}</span>
                    <span class="ml-auto text-[10px] font-black text-slate-400">{{ $classLevel }}</span>
                </label>
            @endforeach
        </div>

        @if($classes->isEmpty())
            <p class="text-sm font-semibold text-slate-500">Belum ada kelas pada tahun ajaran aktif.</p>
        @endif
    </section>

    <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b-2 border-dashed border-slate-300">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-md bg-[#20C997] border-2 border-black text-white font-black text-xs flex items-center justify-center">3</span>
                <h2 class="font-heading font-black text-sm uppercase tracking-wide">Kuota Tampil &amp; Bobot Nilai</h2>
            </div>
            <div class="flex items-center gap-2 text-xs font-black">
                <span class="text-slate-500">Total bobot:</span>
                <span id="weightTotal" class="neo-badge bg-slate-100 text-slate-900">0%</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wider text-slate-600">
                        <th class="px-3 py-2 font-black border-2 border-black">Tipe Soal</th>
                        <th class="px-3 py-2 font-black border-2 border-black w-36">Kuota Tampil</th>
                        <th class="px-3 py-2 font-black border-2 border-black w-36">Bobot (%)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(\App\Services\Cbt\QuestionBankService::TYPE_FIELDS as $definition)
                        @php
                            $field = $definition['field'];
                            $displayValue = old("{$field}_display", $bank?->{"{$field}_display"} ?? $quotaDefaults[$field]['display']);
                            $weightValue = old("{$field}_weight", $bank?->{"{$field}_weight"} ?? $quotaDefaults[$field]['weight']);
                        @endphp
                        <tr>
                            <td class="px-3 py-2 border-2 border-black font-bold text-slate-800">{{ $definition['label'] }}</td>
                            <td class="px-3 py-2 border-2 border-black">
                                <input type="number" name="{{ $field }}_display" min="0" max="500" required
                                       value="{{ $displayValue }}" class="neo-input w-full text-sm">
                            </td>
                            <td class="px-3 py-2 border-2 border-black">
                                <input type="number" name="{{ $field }}_weight" min="0" max="100" step="0.01" required
                                       value="{{ $weightValue }}" class="neo-input w-full text-sm weight-input">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="text-[11px] font-semibold text-slate-500">Total bobot seluruh tipe soal harus tepat 100% agar bank soal dapat dipublikasikan.</p>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $isEdit ? route('cbt.manage.bank-soal.show', $bank) : route('cbt.manage.bank-soal.index') }}"
           class="neo-btn bg-white px-5 py-2.5 text-sm">Batal</a>
        <button type="submit" class="neo-btn bg-[#5294FF] text-white px-5 py-2.5 text-sm">
            {{ $isEdit ? 'Simpan Perubahan' : 'Buat Bank Soal' }}
        </button>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const levelSelect = document.getElementById('level');
    const classOptions = Array.from(document.querySelectorAll('.class-option'));
    const weightInputs = Array.from(document.querySelectorAll('.weight-input'));
    const weightTotal = document.getElementById('weightTotal');

    function filterClasses() {
        const level = levelSelect ? levelSelect.value.toUpperCase() : '';
        classOptions.forEach(function (option) {
            const match = option.dataset.level === level;
            option.classList.toggle('hidden', !match);
            if (!match) {
                const checkbox = option.querySelector('input[type="checkbox"]');
                if (checkbox) { checkbox.checked = false; }
            }
        });
    }

    function sumWeights() {
        const total = weightInputs.reduce(function (sum, input) {
            return sum + (parseFloat(input.value) || 0);
        }, 0);
        if (!weightTotal) return;
        weightTotal.textContent = total.toFixed(2).replace(/\.00$/, '') + '%';
        weightTotal.classList.toggle('bg-[#D3F9D8]', Math.abs(total - 100) < 0.01);
        weightTotal.classList.toggle('bg-[#FFE3E3]', Math.abs(total - 100) >= 0.01);
    }

    if (levelSelect) { levelSelect.addEventListener('change', filterClasses); }
    weightInputs.forEach(function (input) { input.addEventListener('input', sumWeights); });

    filterClasses();
    sumWeights();
})();
</script>
@endpush
