@extends('layouts.supervisi')
@section('title', 'Generate Jadwal Otomatis')
@section('page_title', 'Generator Jadwal Supervisi Otomatis')

@section('content')
<form id="generateJadwalForm"
      action="{{ route('supervisi.admin.jadwal.generate.preview') }}"
      method="POST"
      class="bg-white border-2 border-black rounded-xl p-6 shadow-[4px_4px_0px_0px_#000] space-y-5 accent-[#5294FF]">
    @csrf
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label for="academic_year_id" class="block text-xs font-black mb-1.5">
                Tahun Ajaran <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            <select id="academic_year_id"
                    name="academic_year_id"
                    required
                    @error('academic_year_id') aria-invalid="true" aria-describedby="academic_year_id_error" @enderror
                    class="w-full min-h-[44px] px-3 py-2 text-sm md:text-xs border-2 border-black rounded-lg bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
                @foreach($academicYears as $yr)
                    <option value="{{ $yr->id }}" {{ (string) old('academic_year_id', $activeYear?->id) === (string) $yr->id ? 'selected' : '' }}>
                        {{ $yr->name }} ({{ ucfirst($yr->semester) }})
                    </option>
                @endforeach
            </select>
            @error('academic_year_id')
                <p id="academic_year_id_error" class="mt-1 text-[11px] font-bold text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="tanggal_mulai" class="block text-xs font-black mb-1.5">
                Tanggal Mulai <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            <input id="tanggal_mulai"
                   type="date"
                   name="tanggal_mulai"
                   value="{{ old('tanggal_mulai', now()->toDateString()) }}"
                   required
                   @error('tanggal_mulai') aria-invalid="true" aria-describedby="tanggal_mulai_error" @enderror
                   class="w-full min-h-[44px] px-3 py-2 text-sm md:text-xs border-2 border-black rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
            @error('tanggal_mulai')
                <p id="tanggal_mulai_error" class="mt-1 text-[11px] font-bold text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="tanggal_selesai" class="block text-xs font-black mb-1.5">
                Tanggal Selesai <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            <input id="tanggal_selesai"
                   type="date"
                   name="tanggal_selesai"
                   value="{{ old('tanggal_selesai', now()->addWeeks(3)->toDateString()) }}"
                   required
                   @error('tanggal_selesai') aria-invalid="true" aria-describedby="tanggal_selesai_error" @enderror
                   class="w-full min-h-[44px] px-3 py-2 text-sm md:text-xs border-2 border-black rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
            @error('tanggal_selesai')
                <p id="tanggal_selesai_error" class="mt-1 text-[11px] font-bold text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="max_per_day" class="block text-xs font-black mb-1.5">Maks. Supervisi / Supervisor / Hari</label>
            <input id="max_per_day"
                   type="number"
                   name="max_per_day"
                   value="{{ old('max_per_day', 2) }}"
                   min="1"
                   max="6"
                   inputmode="numeric"
                   @error('max_per_day') aria-invalid="true" aria-describedby="max_per_day_error" @enderror
                   class="w-full min-h-[44px] px-3 py-2 text-sm md:text-xs border-2 border-black rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
            @error('max_per_day')
                <p id="max_per_day_error" class="mt-1 text-[11px] font-bold text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="md:col-span-2">
            <label for="indikator_pmm_id" class="block text-xs font-black mb-1.5">Mode Instrumen Default (Opsional)</label>
            <select id="indikator_pmm_id"
                    name="indikator_pmm_id"
                    class="w-full min-h-[44px] px-3 py-2 text-sm md:text-xs border-2 border-black rounded-lg bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
                <option value="">-- Supervisi Reguler / Guru Pilih Sendiri --</option>
                @foreach($pmmIndikators as $ind)
                    <option value="{{ $ind->id }}" {{ (string) old('indikator_pmm_id') === (string) $ind->id ? 'selected' : '' }}>
                        PMM: {{ $ind->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="pendekatan" class="block text-xs font-black mb-1.5">Pendekatan Default</label>
            <select id="pendekatan"
                    name="pendekatan"
                    class="w-full min-h-[44px] px-3 py-2 text-sm md:text-xs border-2 border-black rounded-lg bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
                @foreach(\App\Models\Supervisi\SupervisiJadwal::PENDEKATAN_OPTIONS as $pKey => $pLabel)
                    <option value="{{ $pKey }}" {{ old('pendekatan', 'kolaboratif') === $pKey ? 'selected' : '' }}>
                        {{ $pLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-2">
            <label for="teknik_supervisi" class="block text-xs font-black mb-1.5">Teknik Supervisi Default</label>
            <select id="teknik_supervisi"
                    name="teknik_supervisi"
                    class="w-full min-h-[44px] px-3 py-2 text-sm md:text-xs border-2 border-black rounded-lg bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
                @foreach(\App\Models\Supervisi\SupervisiJadwal::TEKNIK_OPTIONS as $tKey => $tLabel)
                    <option value="{{ $tKey }}" {{ old('teknik_supervisi', 'kunjungan_kelas') === $tKey ? 'selected' : '' }}>
                        {{ $tLabel }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <fieldset @error('hari_aktif') aria-invalid="true" aria-describedby="hari_aktif_error" @enderror>
        <legend class="text-xs font-black mb-2">
            Hari Kerja Aktif <span class="text-rose-600" aria-hidden="true">*</span>
        </legend>
        @php
            $oldHari = old('hari_aktif');
        @endphp
        <div class="flex flex-wrap gap-3 text-xs font-bold">
            @foreach([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'] as $dNum => $dName)
                @php
                    $isHariChecked = is_array($oldHari) ? in_array((string) $dNum, array_map('strval', $oldHari), true) : $dNum <= 5;
                @endphp
                <label class="inline-flex items-center gap-2 min-h-[44px] px-3 py-2 border-2 border-black rounded-lg bg-slate-50 cursor-pointer hover:bg-slate-100 has-[:checked]:bg-[#E7F5FF]">
                    <input type="checkbox"
                           name="hari_aktif[]"
                           value="{{ $dNum }}"
                           {{ $isHariChecked ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
                    <span>{{ $dName }}</span>
                </label>
            @endforeach
        </div>
        @error('hari_aktif')
            <p id="hari_aktif_error" class="mt-1.5 text-[11px] font-bold text-rose-700" role="alert">{{ $message }}</p>
        @enderror
    </fieldset>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <fieldset class="p-4 border-2 border-black rounded-xl bg-slate-50 space-y-2 max-h-64 overflow-y-auto"
                  @error('supervisor_teacher_ids') aria-invalid="true" aria-describedby="supervisor_teacher_ids_error" @enderror>
            <legend class="w-full flex items-center justify-between gap-2 text-xs font-black">
                <span>Pilih Supervisor Penilai <span class="text-rose-600" aria-hidden="true">*</span></span>
                <a href="{{ route('supervisi.admin.supervisors.index') }}" class="text-[11px] font-bold text-blue-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
                    Kelola Supervisor ↗
                </a>
            </legend>
            @forelse($supervisors as $sup)
                @php
                    $oldSupervisors = old('supervisor_teacher_ids');
                    $isSupChecked = is_array($oldSupervisors) ? in_array((string) $sup->teacher_id, array_map('strval', $oldSupervisors), true) : true;
                @endphp
                <label class="flex items-center gap-2.5 min-h-[36px] py-1 text-xs font-semibold cursor-pointer">
                    <input type="checkbox"
                           name="supervisor_teacher_ids[]"
                           value="{{ $sup->teacher_id }}"
                           {{ $isSupChecked ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
                    <span>{{ $sup->teacher?->user?->name }}</span>
                </label>
            @empty
                <div class="p-3 bg-[#FFF3BF] border-2 border-black rounded-lg text-xs text-amber-950 font-semibold space-y-2">
                    <p>⚠️ Belum ada <strong>Supervisor Penilai</strong> yang aktif.</p>
                    <a href="{{ route('supervisi.admin.supervisors.index') }}" class="inline-block px-3 py-2 bg-[#FFD43B] text-black font-black border-2 border-black rounded shadow-[2px_2px_0px_#000] hover:bg-yellow-400">
                        + Tambah Supervisor Sekarang
                    </a>
                </div>
            @endforelse
            @error('supervisor_teacher_ids')
                <p id="supervisor_teacher_ids_error" class="mt-1 text-[11px] font-bold text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <fieldset class="p-4 border-2 border-black rounded-xl bg-slate-50 space-y-2 max-h-64 overflow-y-auto"
                  @error('teacher_ids') aria-invalid="true" aria-describedby="teacher_ids_error" @enderror>
            <legend class="text-xs font-black">
                Pilih Guru yang Dijadwalkan <span class="text-rose-600" aria-hidden="true">*</span>
            </legend>
            @forelse($teachers as $t)
                @php
                    $oldTeachers = old('teacher_ids');
                    $isTeacherChecked = is_array($oldTeachers)
                        ? in_array((string) $t->id, array_map('strval', $oldTeachers), true)
                        : !in_array($t->id, $scheduledTeacherIds, true);
                @endphp
                <label class="flex items-center gap-2.5 min-h-[36px] py-1 text-xs font-semibold cursor-pointer">
                    <input type="checkbox"
                           name="teacher_ids[]"
                           value="{{ $t->id }}"
                           {{ $isTeacherChecked ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5294FF]">
                    <span>{{ $t->user?->name }} @if(in_array($t->id, $scheduledTeacherIds, true)) <em class="text-emerald-700">(Sudah Terjadwal)</em> @endif</span>
                </label>
            @empty
                <div class="p-3 bg-[#FFE3E3] border-2 border-black rounded-lg text-xs text-rose-900 font-semibold">
                    Belum ada data guru aktif yang tersedia.
                </div>
            @endforelse
            @error('teacher_ids')
                <p id="teacher_ids_error" class="mt-1 text-[11px] font-bold text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>
    </div>

    <div class="flex justify-end">
        <button id="generateSubmitBtn"
                type="submit"
                class="min-h-[48px] px-5 py-2.5 bg-[#5294FF] hover:bg-blue-600 text-white text-xs font-black rounded-lg border-2 border-black shadow-[3px_3px_0px_0px_#000] cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black disabled:opacity-60 disabled:cursor-not-allowed">
            ⚡ Buat Pratinjau Jadwal
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('generateJadwalForm');
    const submitBtn = document.getElementById('generateSubmitBtn');
    if (!form || !submitBtn) return;

    const firstInvalid = form.querySelector('[aria-invalid="true"]');
    if (firstInvalid) {
        const focusTarget = firstInvalid.matches('input, select, textarea')
            ? firstInvalid
            : firstInvalid.querySelector('input, select, textarea');
        if (focusTarget) focusTarget.focus();
    }

    form.addEventListener('submit', function () {
        if (!form.checkValidity()) return;
        submitBtn.disabled = true;
        submitBtn.textContent = '⏳ Memproses Pratinjau...';
    });
});
</script>
@endsection
