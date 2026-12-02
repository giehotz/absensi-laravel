<input type="hidden" name="ujian_jadwal_id" value="{{ old('ujian_jadwal_id', $jadwal->ujian_jadwal_id ?? '') }}">
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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

    <div>
        <label for="cbt_question_bank_id" class="block text-xs font-black mb-1">Bank Soal *</label>
        <select id="cbt_question_bank_id" name="cbt_question_bank_id" required class="neo-input w-full text-sm bg-white">
            <option value="">-- Pilih Bank Soal --</option>
            @foreach($banks as $bank)
                <option value="{{ $bank->id }}" @selected((int) old('cbt_question_bank_id', $jadwal->cbt_question_bank_id ?? 0) === (int) $bank->id)>
                    [{{ $bank->bank_code }}] {{ $bank->subject?->name }} — {{ $bank->teacher?->user?->name }}
                </option>
            @endforeach
        </select>
    </div>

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
</div>

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 pt-3 border-t-2 border-black/10">
    @php
        $toggles = [
            'shuffle_questions' => ['Acak Soal', true],
            'shuffle_options' => ['Acak Opsi PG', true],
            'require_token' => ['Wajib Token', true],
            'reset_login_lock' => ['Kunci Perangkat / Tab', true],
            'show_result' => ['Tampilkan Skor', false],
            'allow_repeat' => ['Izinkan Ulang', false],
            'is_active' => ['Jadwal Aktif', true],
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
