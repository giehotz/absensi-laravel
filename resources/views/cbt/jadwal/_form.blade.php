@php
    $isLinkedToMaster = $isLinkedToMaster ?? (isset($jadwal) && $jadwal->ujian_jadwal_id !== null);
    $hasStudentDurations = $hasStudentDurations ?? false;
    $isAdminOrPanitia = $isAdminOrPanitia ?? true;
    $masterJadwal = $jadwal->ujianJadwal ?? null;
@endphp

<input type="hidden" name="ujian_jadwal_id" value="{{ old('ujian_jadwal_id', $jadwal->ujian_jadwal_id ?? '') }}">

@if($isLinkedToMaster && $masterJadwal)
    <div class="p-4 bg-[#E7F5FF] border-2 border-black rounded-xl space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-black uppercase tracking-wider text-blue-950">🔒 Data Waktu Tersinkron dari Jadwal Ujian Master (Read-Only)</span>
            @if($isAdminOrPanitia)
                <a href="{{ route('ujian.jadwal.index', ['periode_id' => $jadwal->ujian_periode_id]) }}"
                   class="text-xs font-black underline text-blue-900">
                    Ubah waktu di Jadwal Ujian Master →
                </a>
            @endif
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs pt-1">
            <div><span class="text-slate-600 block">Mata Pelajaran</span><strong>{{ $masterJadwal->nama_mapel }}</strong></div>
            <div><span class="text-slate-600 block">Kelas / Tingkat</span><strong>{{ $masterJadwal->target_kelas }}</strong></div>
            <div><span class="text-slate-600 block">Tanggal &amp; Jam</span><strong class="font-mono">{{ $jadwal->start_date?->format('d/m/Y H:i') }} – {{ $jadwal->end_date?->format('H:i') }}</strong></div>
            <div><span class="text-slate-600 block">Durasi / Sesi</span><strong>{{ $jadwal->duration_minutes }} Menit (Sesi {{ $jadwal->jam_ke }})</strong></div>
        </div>
    </div>
@endif

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    @if(! $isLinkedToMaster)
        <div>
            <label for="academic_year_id" class="block text-xs font-black mb-1">Tahun Pelajaran / Semester *</label>
            <select id="academic_year_id" name="academic_year_id" required class="neo-input w-full text-sm bg-white">
                @foreach($academicYears as $yr)
                    <option value="{{ $yr->id }}" @selected((int) old('academic_year_id', $jadwal->academic_year_id ?? $activeYear?->id) === (int) $yr->id)>
                        {{ $yr->name }} — {{ ucfirst($yr->semester) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="ujian_periode_id" class="block text-xs font-black mb-1">Periode Ujian (Opsional, untuk Sesi &amp; Ruang)</label>
            <select id="ujian_periode_id" name="ujian_periode_id" class="neo-input w-full text-sm bg-white">
                <option value="">-- Tanpa Periode (Berdasarkan Kelas Aktif) --</option>
                @foreach($periodes as $p)
                    <option value="{{ $p->id }}" @selected((int) old('ujian_periode_id', $jadwal->ujian_periode_id ?? 0) === (int) $p->id)>
                        {{ $p->nama_periode }} {{ $p->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="ujian_jenis_id" class="block text-xs font-black mb-1">Jenis Ujian *</label>
            <select id="ujian_jenis_id" name="ujian_jenis_id" required class="neo-input w-full text-sm bg-white">
                <option value="">-- Pilih Jenis Ujian --</option>
                @foreach($jenisList as $j)
                    <option value="{{ $j->id }}" @selected((int) old('ujian_jenis_id', $jadwal->ujian_jenis_id ?? 0) === (int) $j->id)>
                        {{ $j->nama_jenis }} ({{ $j->kode_jenis }})
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="{{ $isLinkedToMaster ? 'md:col-span-2' : '' }}">
        <label for="cbt_question_bank_id" class="block text-xs font-black mb-1">
            Bank Soal {{ $isLinkedToMaster ? '(Wajib sebelum diaktifkan)' : '*' }}
        </label>
        @if($hasStudentDurations)
            <input type="hidden" name="cbt_question_bank_id" value="{{ $jadwal->cbt_question_bank_id }}">
        @endif
        <select id="cbt_question_bank_id"
                name="{{ $hasStudentDurations ? '_locked_bank_id' : 'cbt_question_bank_id' }}"
                {{ $isLinkedToMaster ? '' : 'required' }}
                @disabled($hasStudentDurations)
                class="neo-input w-full text-sm bg-white disabled:bg-slate-100">
            <option value="">-- Pilih Bank Soal --</option>
            @foreach($banks as $bank)
                <option value="{{ $bank->id }}" @selected((int) old('cbt_question_bank_id', $jadwal->cbt_question_bank_id ?? 0) === (int) $bank->id)>
                    [{{ $bank->bank_code }}] {{ $bank->subject?->name }} — {{ $bank->teacher?->user?->name }} ({{ $bank->active_questions_count ?? 0 }} soal aktif)
                </option>
            @endforeach
        </select>
        @if($hasStudentDurations)
            <p class="text-[11px] font-bold text-rose-700 mt-1">Bank Soal dikunci karena sudah ada peserta yang mengerjakan ujian ini.</p>
        @endif
    </div>

    @if(! $isLinkedToMaster)
        <div>
            <label for="start_date" class="block text-xs font-black mb-1">Waktu Mulai *</label>
            <input id="start_date"
                   type="datetime-local"
                   name="start_date"
                   required
                   value="{{ old('start_date', isset($jadwal) && $jadwal->start_date ? $jadwal->start_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                   class="neo-input w-full text-sm">
        </div>

        <div>
            <label for="end_date" class="block text-xs font-black mb-1">Waktu Selesai *</label>
            <input id="end_date"
                   type="datetime-local"
                   name="end_date"
                   required
                   value="{{ old('end_date', isset($jadwal) && $jadwal->end_date ? $jadwal->end_date->format('Y-m-d\TH:i') : now()->addDays(3)->format('Y-m-d\TH:i')) }}"
                   class="neo-input w-full text-sm">
        </div>

        <div class="grid grid-cols-3 gap-3 md:col-span-2">
            <div>
                <label for="duration_minutes" class="block text-xs font-black mb-1">Durasi (Menit) *</label>
                <input id="duration_minutes" type="number" name="duration_minutes" min="5" max="300" required value="{{ old('duration_minutes', $jadwal->duration_minutes ?? 60) }}" class="neo-input w-full text-sm">
            </div>
            <div>
                <label for="min_finish_minutes" class="block text-xs font-black mb-1">Min. Selesai (Menit) *</label>
                <input id="min_finish_minutes" type="number" name="min_finish_minutes" min="0" max="300" required value="{{ old('min_finish_minutes', $jadwal->min_finish_minutes ?? 15) }}" class="neo-input w-full text-sm">
            </div>
            <div>
                <label for="jam_ke" class="block text-xs font-black mb-1">Jam Ke- *</label>
                <input id="jam_ke" type="number" name="jam_ke" min="1" max="10" required value="{{ old('jam_ke', $jadwal->jam_ke ?? 1) }}" class="neo-input w-full text-sm">
            </div>
        </div>
    @else
        <div class="md:col-span-2">
            <label for="min_finish_minutes" class="block text-xs font-black mb-1">Minimal Waktu Selesai (Menit, maks {{ $jadwal->duration_minutes }} menit) *</label>
            <input id="min_finish_minutes" type="number" name="min_finish_minutes" min="0" max="{{ max(0, (int) $jadwal->duration_minutes) }}" required value="{{ old('min_finish_minutes', $jadwal->min_finish_minutes ?? 0) }}" class="neo-input w-full md:w-64 text-sm">
        </div>
    @endif
</div>

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 pt-3 border-t-2 border-black/10">
    @php
        $toggles = [
            'shuffle_questions' => ['Acak Soal', true],
            'shuffle_options' => ['Acak Opsi PG', true],
            'require_token' => ['Wajib Token', true],
            'reset_login_lock' => ['Kunci Perangkat / Tab', false],
            'show_result' => ['Tampilkan Skor', false],
            'allow_repeat' => ['Izinkan Ulang', false],
            'is_active' => ['Jadwal Aktif', false],
        ];
    @endphp
    @foreach($toggles as $field => [$label, $default])
        <label class="flex items-center gap-2 p-2.5 border-2 border-black rounded-lg bg-slate-50 cursor-pointer text-xs font-bold">
            <input type="checkbox"
                   name="{{ $field }}"
                   value="1"
                   @checked((bool) old($field, isset($jadwal) ? $jadwal->{$field} : $default))
                   class="w-4 h-4">
            <span>{{ $label }}</span>
        </label>
    @endforeach
</div>
