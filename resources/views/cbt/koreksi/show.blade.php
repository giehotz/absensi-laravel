@extends('layouts.cbt')
@section('title', 'Koreksi Jawaban Siswa')
@section('heading', 'Koreksi Jawaban Siswa')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Koreksi Jawaban: {{ $student->user?->name ?? '-' }}</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">
                Kelas: <span class="font-bold text-slate-900">{{ $student->schoolClass?->name ?? '-' }}</span> ·
                Mapel: <span class="font-bold text-slate-900">{{ $schedule->questionBank?->subject?->name ?? '-' }}</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id]) }}" class="neo-btn bg-white text-black text-xs px-3 py-2">
                &larr; Kembali ke Nilai
            </a>
            <a href="{{ route('cbt.manage.cetak.koreksi', ['schedule' => $schedule->id, 'student' => $student->id]) }}" target="_blank" class="neo-btn bg-[#FFD43B] text-black text-xs px-3 py-2">
                Cetak Lembar Koreksi
            </a>
        </div>
    </div>

    @if(isset($forensic))
        <div class="bg-slate-50 border-2 border-black rounded-lg p-3.5 shadow-[3px_3px_0px_0px_#000] grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
            <div>
                <div class="text-[10px] font-black uppercase text-slate-500">Mulai Ujian</div>
                <div class="font-bold text-slate-900">{{ $forensic['started_at']?->format('d/m H:i:s') ?? '-' }}</div>
            </div>
            <div>
                <div class="text-[10px] font-black uppercase text-slate-500">Selesai Ujian</div>
                <div class="font-bold text-slate-900">{{ $forensic['finished_at']?->format('d/m H:i:s') ?? '-' }}</div>
            </div>
            <div>
                <div class="text-[10px] font-black uppercase text-slate-500">Durasi Efektif</div>
                <div class="font-bold text-slate-900 font-mono">{{ $forensic['elapsed_time'] }}</div>
            </div>
            <div>
                <div class="text-[10px] font-black uppercase text-slate-500">Reset / Keluar Tab</div>
                <div class="font-black {{ ($forensic['leave_count'] > 0 || $forensic['reset_count'] > 0) ? 'text-rose-700' : 'text-emerald-700' }}">
                    {{ $forensic['reset_count'] }} Reset · {{ $forensic['leave_count'] }} Keluar Tab
                </div>
            </div>
            <div>
                <div class="text-[10px] font-black uppercase text-slate-500">Kode Receipt</div>
                <div class="font-mono font-bold text-slate-800 truncate">{{ $forensic['receipt_code'] ?? '-' }}</div>
            </div>
        </div>
    @endif

    @if($score)
        <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
            <div class="bg-white border-2 border-black rounded-lg p-3 shadow-[3px_3px_0px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-slate-500">PG</div>
                <div class="text-lg font-black">{{ number_format((float) $score->pg_score, 2) }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-3 shadow-[3px_3px_0px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-slate-500">Kompleks</div>
                <div class="text-lg font-black">{{ number_format((float) $score->kompleks_score, 2) }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-3 shadow-[3px_3px_0px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-slate-500">Menjodohkan</div>
                <div class="text-lg font-black">{{ number_format((float) $score->jodohkan_score, 2) }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-3 shadow-[3px_3px_0px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-slate-500">Isian</div>
                <div class="text-lg font-black">{{ number_format((float) $score->isian_score, 2) }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-3 shadow-[3px_3px_0px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-slate-500">Esai</div>
                <div class="text-lg font-black">{{ number_format((float) $score->esai_score, 2) }}</div>
            </div>
            <div class="bg-[#FFD43B] border-2 border-black rounded-lg p-3 shadow-[3px_3px_0px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-slate-800">Total Nilai</div>
                <div class="text-xl font-black">{{ number_format((float) $score->total_score, 2) }}</div>
            </div>
        </div>
    @endif

    @include('cbt.partials._recap_lock_banner', [
        'schedule' => $schedule,
        'lockContext' => $lockContext ?? [],
    ])

    <form method="POST" action="{{ route('cbt.manage.koreksi.store', ['schedule' => $schedule->id, 'student' => $student->id]) }}" class="space-y-4">
        @csrf

        @php
            $typeLabels = [
                1 => 'Pilihan Ganda',
                2 => 'PG Kompleks',
                3 => 'Menjodohkan',
                4 => 'Isian Singkat',
                5 => 'Esai / Uraian',
            ];

            $formatAnswer = function (int $type, ?array $payload, $question, ?string $alias = null): array {
                if ($payload === null || $payload === []) {
                    return $alias ? [$alias] : ['-'];
                }

                if ($type === 1) {
                    $choice = $alias ?: ($payload['choice'] ?? $payload['correct'] ?? $payload['value'] ?? $payload['text'] ?? null);

                    return [is_scalar($choice) && trim((string) $choice) !== '' ? strtoupper((string) $choice) : '-'];
                }

                if ($type === 2) {
                    $list = $payload['choices'] ?? $payload['correct'] ?? $payload['selected'] ?? $payload['values'] ?? [];
                    if (! is_array($list) || $list === []) {
                        return ['-'];
                    }

                    return [implode(', ', array_map(fn ($v) => strtoupper((string) $v), $list))];
                }

                if ($type === 3) {
                    $pairs = (array) ($payload['pairs'] ?? []);
                    if ($pairs === []) {
                        return ['-'];
                    }

                    $extractLabel = static function (array $item): string {
                        $html = (string) ($item['html'] ?? '');
                        $text = trim(strip_tags($html));
                        if ($text !== '') {
                            return $text;
                        }

                        return str_contains($html, '<img') ? '[Gambar '.strtoupper((string) $item['key']).']' : strtoupper((string) $item['key']);
                    };

                    $rowLabels = collect((array) ($question?->options['rows'] ?? []))
                        ->mapWithKeys(fn ($r) => [$r['key'] => $extractLabel($r)]);
                    $colLabels = collect((array) ($question?->options['cols'] ?? []))
                        ->mapWithKeys(fn ($c) => [$c['key'] => $extractLabel($c)]);

                    $lines = [];
                    foreach ($pairs as $rowKey => $colKeys) {
                        $rText = $rowLabels->get($rowKey, strtoupper((string) $rowKey));
                        $cList = collect((array) $colKeys)
                            ->map(fn ($ck) => $colLabels->get($ck, strtoupper((string) $ck)))
                            ->implode(', ');
                        $lines[] = "{$rText} → {$cList}";
                    }

                    return $lines !== [] ? $lines : ['-'];
                }

                if ($type === 4) {
                    $text = $payload['exact'] ?? $payload['text'] ?? $payload['value'] ?? '-';
                    $alts = ! empty($payload['alternatives']) && is_array($payload['alternatives'])
                        ? ' (Alt: '.implode(', ', $payload['alternatives']).')'
                        : '';

                    return [(string) $text.$alts];
                }

                $essayText = $payload['rubric_html'] ?? $payload['text'] ?? $payload['html'] ?? $payload['value'] ?? '-';

                return [trim(strip_tags((string) $essayText)) ?: '-'];
            };
        @endphp

        @forelse($studentQuestions as $sq)
            @php
                $qType = (int) $sq->question_type;
                $isManualType = in_array($qType, [4, 5], true);
                $maxPoint = $maxPointsByType[$qType] ?? 0.0;
                $studentAnsLines = $formatAnswer($qType, is_array($sq->student_answer) ? $sq->student_answer : null, $sq->question);
                $answerKeyLines = $formatAnswer($qType, is_array($sq->answer_key) ? $sq->answer_key : null, $sq->question, $sq->answer_alias);
            @endphp
            <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 bg-slate-900 text-white text-[11px] font-black rounded">
                            No. {{ $sq->original_number }}
                        </span>
                        <span class="px-2 py-0.5 bg-amber-100 border border-black text-[11px] font-bold rounded">
                            {{ $typeLabels[(int) $sq->question_type] ?? 'Soal' }}
                        </span>
                        @if($sq->is_manual_graded)
                            <span class="px-2 py-0.5 bg-emerald-100 border border-emerald-700 text-emerald-800 text-[11px] font-bold rounded">
                                Sudah Dikoreksi Manual
                            </span>
                        @endif
                    </div>
                    <div class="text-xs font-bold text-slate-600">
                        Maks. Bobot/Butir: <span class="text-black">{{ number_format($maxPoint, 2) }}</span>
                    </div>
                </div>

                <div class="prose prose-sm max-w-none text-slate-800">
                    {!! $sq->question?->question_html ?? '<em>Teks soal tidak ditemukan.</em>' !!}
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div class="bg-slate-50 border border-slate-300 rounded p-3">
                        <div class="font-black uppercase text-[10px] text-slate-500 mb-1">Jawaban Siswa</div>
                        <div class="space-y-1 font-semibold text-slate-900">
                            @foreach($studentAnsLines as $line)
                                <div class="break-words">{{ $line }}</div>
                            @endforeach
                        </div>
                    </div>
                    <div class="bg-emerald-50 border border-emerald-300 rounded p-3">
                        <div class="font-black uppercase text-[10px] text-emerald-700 mb-1">Kunci Jawaban</div>
                        <div class="space-y-1 font-semibold text-emerald-950">
                            @foreach($answerKeyLines as $line)
                                <div class="break-words">{{ $line }}</div>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if($canWrite && ($isManualType || $sq->is_manual_graded))
                    <div class="space-y-2 pt-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="score_{{ $sq->id }}" class="text-xs font-black uppercase text-slate-700">Skor Koreksi Manual:</label>
                            <input id="score_{{ $sq->id }}"
                                   type="number"
                                   step="0.01"
                                   min="0"
                                   max="100"
                                   name="scores[{{ $sq->id }}]"
                                   value="{{ old('scores.' . $sq->id, $sq->corrected_score) }}"
                                   placeholder="0.00"
                                   class="neo-input w-28 text-xs bg-white">
                            @foreach([0, 25, 50, 75, 100] as $pct)
                                @php $presetVal = round(($maxPoint * $pct) / 100, 2); @endphp
                                <button type="button"
                                        onclick="document.getElementById('score_{{ $sq->id }}').value = '{{ $presetVal }}'"
                                        class="px-2 py-1 text-[10px] font-black bg-slate-100 hover:bg-[#FFD43B] border border-black rounded cursor-pointer">
                                    {{ $pct }}% ({{ $presetVal }})
                                </button>
                            @endforeach
                        </div>
                        <div>
                            <input type="text"
                                   name="notes[{{ $sq->id }}]"
                                   value="{{ old('notes.' . $sq->id, $sq->grader_note) }}"
                                   placeholder="Catatan korektor (opsional)..."
                                   class="neo-input w-full text-xs bg-white">
                        </div>
                    </div>
                @elseif($canWrite)
                    <div class="flex items-center gap-3 pt-1">
                        <label for="score_{{ $sq->id }}" class="text-xs font-bold text-slate-500">Override Skor Manual (opsional):</label>
                        <input id="score_{{ $sq->id }}"
                               type="number"
                               step="0.01"
                               min="0"
                               max="100"
                               name="scores[{{ $sq->id }}]"
                               value="{{ old('scores.' . $sq->id, $sq->corrected_score) }}"
                               placeholder="Otomatis"
                               class="neo-input w-32 text-xs bg-white">
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-8 text-center text-slate-500 font-bold">
                Belum ada butir soal yang dikerjakan oleh siswa ini pada jadwal tersebut.
            </div>
        @endforelse

        @if($canWrite && $studentQuestions->isNotEmpty())
            <div class="flex justify-end">
                <button type="submit" class="neo-btn bg-[#FFD43B] text-black text-sm px-6 py-2.5 font-black">
                    Simpan Koreksi &amp; Hitung Ulang Nilai
                </button>
            </div>
        @endif
    </form>
</div>
@endsection
