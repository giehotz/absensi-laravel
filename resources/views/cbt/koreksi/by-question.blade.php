@extends('layouts.cbt')
@section('title', 'Koreksi Cepat per Nomor Soal')
@section('heading', 'Koreksi Cepat per Nomor Soal')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl font-black tracking-tight">Koreksi Cepat Esai &amp; Isian per Soal</h1>
            <p class="text-xs font-bold text-slate-600 mt-1">
                Mapel: {{ $schedule->questionBank?->subject?->name ?? '-' }} ·
                Progres Koreksi: <span class="text-emerald-700 font-black">{{ $gradedManualAll }}/{{ $totalManualAll }} Selesai</span>
            </p>
        </div>
        <a href="{{ route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id]) }}" class="neo-btn bg-white text-black text-xs px-3 py-2">
            &larr; Kembali ke Nilai
        </a>
    </div>

    @include('cbt.partials._recap_lock_banner', [
        'schedule' => $schedule,
        'lockContext' => $lockContext ?? [],
    ])

    <form method="GET" action="{{ route('cbt.manage.koreksi.by-question', $schedule) }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-wrap items-end gap-4">
        <div class="min-w-[260px] flex-1">
            <label for="cbt_question_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Pilih Nomor Soal (Isian / Esai)</label>
            <select id="cbt_question_id" name="cbt_question_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                @forelse($manualQuestions as $mq)
                    <option value="{{ $mq->id }}" @selected($selectedQuestion && (int) $selectedQuestion->id === (int) $mq->id)>
                        {{ (int) $mq->question_type === 4 ? 'Isian' : 'Esai' }} #{{ $mq->question_number }} — {{ mb_strimwidth(trim(strip_tags((string) $mq->question_html)), 0, 70, '...') }}
                    </option>
                @empty
                    <option value="">Tidak ada soal isian/esai pada bank soal ini</option>
                @endforelse
            </select>
        </div>

        <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
            <input type="checkbox" name="ungraded_only" value="1" onchange="this.form.submit()" @checked($ungradedOnly) class="w-4 h-4 accent-black">
            <span>Hanya Belum Dikoreksi</span>
        </label>

        <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
            <input type="checkbox" name="blind" value="1" onchange="this.form.submit()" @checked($blindMode) class="w-4 h-4 accent-black">
            <span>Mode Anonim (Blind Grading)</span>
        </label>
    </form>

    @if($selectedQuestion)
        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="px-2.5 py-0.5 text-[11px] font-black rounded border border-black bg-[#E7F5FF] text-blue-950">
                    {{ (int) $selectedQuestion->question_type === 4 ? 'Isian Singkat' : 'Esai / Uraian' }} #{{ $selectedQuestion->question_number }}
                </span>
                <span class="text-xs font-black text-slate-700">Bobot Maksimal: {{ number_format($maxPoint, 2) }}</span>
            </div>
            <div class="prose prose-sm max-w-none text-slate-900">
                {!! $selectedQuestion->question_html !!}
            </div>
        </div>

        @if($smartGroups->isNotEmpty() && $canWrite)
            <div class="bg-[#E7F5FF] border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 space-y-3">
                <div class="text-xs font-black uppercase text-blue-950">Smart Grouping Jawaban Isian Serupa</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    @foreach($smartGroups as $grp)
                        <form method="POST" action="{{ route('cbt.manage.koreksi.by-question.store', $schedule) }}" class="bg-white border-2 border-black rounded-lg p-3 flex items-center justify-between gap-2">
                            @csrf
                            <input type="hidden" name="cbt_question_id" value="{{ $selectedQuestion->id }}">
                            <input type="hidden" name="ungraded_only" value="{{ $ungradedOnly ? 1 : 0 }}">
                            <input type="hidden" name="blind" value="{{ $blindMode ? 1 : 0 }}">
                            <input type="hidden" name="group_sq_ids" value="{{ implode(',', $grp['sq_ids']) }}">
                            <input type="hidden" name="group_score" value="{{ $maxPoint }}">
                            <div class="min-w-0">
                                <div class="text-xs font-black text-black truncate">"{{ $grp['sample'] }}"</div>
                                <div class="text-[11px] font-bold text-slate-500">{{ $grp['count'] }} siswa ({{ $grp['ungraded_count'] }} belum dikoreksi)</div>
                            </div>
                            <button type="submit" class="px-2.5 py-1.5 bg-[#20C997] hover:brightness-95 border-2 border-black rounded text-[11px] font-black shrink-0 cursor-pointer">
                                Tandai Benar ({{ $maxPoint }})
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('cbt.manage.koreksi.by-question.store', $schedule) }}" class="space-y-3">
            @csrf
            <input type="hidden" name="cbt_question_id" value="{{ $selectedQuestion->id }}">
            <input type="hidden" name="ungraded_only" value="{{ $ungradedOnly ? 1 : 0 }}">
            <input type="hidden" name="blind" value="{{ $blindMode ? 1 : 0 }}">

            @forelse($answers as $idx => $sq)
                @php
                    $ansText = $sq->student_answer['text'] ?? $sq->student_answer['value'] ?? '-';
                    $ansText = is_scalar($ansText) && trim((string) $ansText) !== '' ? (string) $ansText : '-';
                @endphp
                <div class="bg-white border-2 border-black rounded-lg shadow-[3px_3px_0px_0px_#000] p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-black text-black">
                            @if($blindMode)
                                Peserta #{{ $idx + 1 }} (Anonim)
                            @else
                                {{ $sq->student?->user?->name ?? '-' }} <span class="text-slate-500 font-bold">({{ $sq->student?->schoolClass?->name ?? '-' }})</span>
                            @endif
                        </div>
                        <span class="px-2 py-0.5 text-[10px] font-black border border-black rounded {{ $sq->is_manual_graded ? 'bg-emerald-200 text-emerald-950' : 'bg-amber-100 text-amber-950' }}">
                            {{ $sq->is_manual_graded ? 'Sudah Dikoreksi' : 'Belum Dikoreksi' }}
                        </span>
                    </div>

                    <div class="p-3 bg-slate-50 border border-slate-300 rounded text-xs font-semibold text-slate-900 whitespace-pre-wrap">{{ $ansText }}</div>

                    @if($canWrite)
                        <div class="flex flex-wrap items-center gap-2">
                            <input id="bq_score_{{ $sq->id }}"
                                   type="number"
                                   step="0.01"
                                   min="0"
                                   max="100"
                                   name="scores[{{ $sq->id }}]"
                                   value="{{ old('scores.' . $sq->id, $sq->corrected_score) }}"
                                   placeholder="Skor (maks {{ $maxPoint }})"
                                   class="neo-input w-32 text-xs bg-white">
                            @foreach([0, 25, 50, 75, 100] as $pct)
                                @php $presetVal = round(($maxPoint * $pct) / 100, 2); @endphp
                                <button type="button"
                                        onclick="document.getElementById('bq_score_{{ $sq->id }}').value = '{{ $presetVal }}'"
                                        class="px-2 py-1 text-[10px] font-black bg-slate-100 hover:bg-[#FFD43B] border border-black rounded cursor-pointer">
                                    {{ $pct }}% ({{ $presetVal }})
                                </button>
                            @endforeach
                            <input type="text"
                                   name="notes[{{ $sq->id }}]"
                                   value="{{ old('notes.' . $sq->id, $sq->grader_note) }}"
                                   placeholder="Catatan korektor..."
                                   class="neo-input flex-1 min-w-[180px] text-xs bg-white">
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white border-2 border-black rounded-lg p-8 text-center text-slate-500 font-bold">
                    Tidak ada jawaban siswa yang cocok dengan filter saat ini.
                </div>
            @endforelse

            @if($canWrite && $answers->isNotEmpty())
                <div class="flex justify-end">
                    <button type="submit" class="neo-btn bg-[#FFD43B] text-black text-sm px-6 py-2.5 font-black">
                        Simpan Semua Skor &amp; Hitung Ulang
                    </button>
                </div>
            @endif
        </form>
    @endif
</div>
@endsection
