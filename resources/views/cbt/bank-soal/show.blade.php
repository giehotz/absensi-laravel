@extends('layouts.cbt')

@section('title', 'Detail Bank Soal')
@section('heading', 'Detail Bank Soal CBT')

@php
    $canManage = auth()->user()->can('update', $bank);
    $typeMeta = [
        1 => ['label' => 'Pilihan Ganda', 'short' => 'PG', 'color' => 'bg-[#D0EBFF] text-blue-950'],
        2 => ['label' => 'PG Kompleks', 'short' => 'KPLS', 'color' => 'bg-[#E5DBFF] text-purple-950'],
        3 => ['label' => 'Menjodohkan', 'short' => 'JDK', 'color' => 'bg-[#D3F9D8] text-emerald-950'],
        4 => ['label' => 'Isian Singkat', 'short' => 'ISN', 'color' => 'bg-[#FFF3BF] text-amber-950'],
        5 => ['label' => 'Esai / Uraian', 'short' => 'ESAI', 'color' => 'bg-[#FFE3E3] text-red-950'],
    ];
    $barColors = [1 => 'bg-blue-500', 2 => 'bg-purple-500', 3 => 'bg-emerald-500', 4 => 'bg-amber-400', 5 => 'bg-red-500'];
@endphp

@section('content')
<div class="space-y-6" id="bankSoalDetail">
    <div>
        <a href="{{ route('cbt.manage.bank-soal.index') }}" class="text-xs font-bold text-blue-700 hover:underline">&larr; Kembali ke daftar bank soal</a>
    </div>

    <section class="bg-[#0F172A] text-white border-2 border-black rounded-lg shadow-[6px_6px_0px_0px_#000] p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="neo-badge bg-[#FFD43B] text-black">{{ $bank->level }}</span>
                    <span class="neo-badge bg-white text-slate-900">{{ $bank->bank_code }}</span>
                    @if($bank->is_questions_ready)
                        <span class="neo-badge bg-[#20C997] text-white">Siap Ujian</span>
                    @else
                        <span class="neo-badge bg-[#FFF3BF] text-amber-950">Draft</span>
                    @endif
                </div>
                <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight mt-3">{{ $bank->subject?->name ?? 'Mata Pelajaran' }}</h1>
                <p class="text-sm font-semibold text-slate-300 mt-1">
                    {{ $bank->ujianJenis?->nama_jenis ?? '-' }} · {{ $bank->academicYear?->name }} ({{ ucfirst($bank->academicYear?->semester ?? '-') }}) · Guru: {{ $bank->teacher?->user?->name ?? '-' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('cbt.manage.bank-soal.template', $bank) }}"
                   class="neo-btn bg-white px-3 py-2 text-xs">
                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Template Excel
                </a>
                @if($canManage)
                    <a href="{{ route('cbt.manage.bank-soal.import', $bank) }}"
                       class="neo-btn bg-[#845EF7] text-white px-3 py-2 text-xs">Import Soal</a>
                    <a href="{{ route('cbt.manage.bank-soal.edit', $bank) }}"
                       class="neo-btn bg-[#5294FF] text-white px-3 py-2 text-xs">Edit Pengaturan</a>
                @endif
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <section class="xl:col-span-2 bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 space-y-4">
            <h2 class="font-heading font-black text-sm uppercase tracking-wide">Informasi Bank Soal</h2>
            <dl class="grid grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-[10px] font-black uppercase tracking-wider text-slate-500">Tahun Ajaran</dt>
                    <dd class="font-bold text-slate-800">{{ $bank->academicYear?->name ?? '-' }} ({{ ucfirst($bank->academicYear?->semester ?? '-') }})</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-black uppercase tracking-wider text-slate-500">KKM</dt>
                    <dd class="font-bold text-slate-800">{{ number_format((float) $bank->kkm, 2, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-black uppercase tracking-wider text-slate-500">Jumlah Opsi PG</dt>
                    <dd class="font-bold text-slate-800">{{ $bank->option_count }} opsi</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-black uppercase tracking-wider text-slate-500">Filter Agama</dt>
                    <dd class="font-bold text-slate-800">{{ $bank->religion_filter ?: 'Umum' }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-black uppercase tracking-wider text-slate-500">Status Aktif</dt>
                    <dd class="font-bold {{ $bank->is_active ? 'text-emerald-700' : 'text-slate-500' }}">{{ $bank->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-black uppercase tracking-wider text-slate-500">Total Butir</dt>
                    <dd class="font-bold text-slate-800">{{ $bank->questions->count() }} butir</dd>
                </div>
            </dl>
            <div>
                <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 mb-2">Kelas Tujuan</div>
                <div class="flex flex-wrap gap-2">
                    @forelse($targetClasses as $class)
                        <span class="neo-badge bg-slate-100 text-slate-900">{{ $class->name }}</span>
                    @empty
                        <span class="text-xs font-semibold text-slate-500">Belum ada kelas tujuan.</span>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-heading font-black text-sm uppercase tracking-wide">Syarat Publikasi</h2>
                @if($requirements === [])
                    <span class="neo-badge bg-[#D3F9D8] text-emerald-950">Lengkap</span>
                @else
                    <span class="neo-badge bg-[#FFE3E3] text-red-950">{{ count($requirements) }} kendala</span>
                @endif
            </div>

            @if($requirements === [])
                <p class="text-xs font-semibold text-slate-600">Seluruh kuota tampil terpenuhi dan total bobot sudah 100%.</p>
                @if(! $bank->is_questions_ready && $canManage)
                    <form action="{{ route('cbt.manage.bank-soal.publish', $bank) }}" method="POST"
                          onsubmit="return confirm('Publikasikan bank soal ini? Pastikan seluruh butir sudah final.');">
                        @csrf
                        <button type="submit" class="neo-btn w-full bg-[#20C997] text-white px-4 py-2.5 text-sm">Publikasikan Bank Soal</button>
                    </form>
                @elseif($bank->is_questions_ready)
                    <div class="text-xs font-bold text-emerald-700 bg-[#D3F9D8] border-2 border-black rounded-md px-3 py-2">Bank soal sudah dipublikasikan.</div>
                @endif
            @else
                <ul class="space-y-2">
                    @foreach($requirements as $message)
                        <li class="flex gap-2 text-xs font-semibold text-red-800 bg-[#FFE3E3] border-2 border-black rounded-md px-3 py-2">
                            <span class="font-black">!</span>
                            <span>{{ $message }}</span>
                        </li>
                    @endforeach
                </ul>
                @if($canManage)
                    <a href="{{ route('cbt.manage.bank-soal.edit', $bank) }}" class="block text-center neo-btn bg-[#FFD43B] px-4 py-2 text-xs">Perbaiki Kuota &amp; Bobot</a>
                @endif
            @endif
        </section>
    </div>

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3">
        @foreach($typeStats as $stat)
            @php
                $meta = $typeMeta[$stat['type']];
                $percent = $stat['quota'] > 0 ? min(100, (int) round(($stat['displayed'] / $stat['quota']) * 100)) : 0;
            @endphp
            <button type="button" data-filter-type="{{ $stat['type'] }}"
                    class="type-stat-card text-left bg-white border-2 border-black rounded-lg shadow-[3px_3px_0px_0px_#000] p-3 hover:bg-[#FFFBEB] transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <span class="neo-badge {{ $meta['color'] }}">{{ $meta['short'] }}</span>
                    <span class="text-[10px] font-black text-slate-500">{{ $stat['weight'] }}%</span>
                </div>
                <div class="font-heading font-black text-sm mt-2">{{ $meta['label'] }}</div>
                <div class="text-[11px] font-semibold text-slate-500 mt-0.5">{{ $stat['displayed'] }} tampil / kuota {{ $stat['quota'] }}</div>
                <div class="h-2 border-2 border-black rounded-full bg-slate-100 overflow-hidden mt-2">
                    <div class="h-full {{ $barColors[$stat['type']] }}" style="width: {{ $percent }}%"></div>
                </div>
                <div class="text-[10px] font-bold text-slate-500 mt-1">Total tersedia: {{ $stat['total'] }} butir</div>
            </button>
        @endforeach
    </section>

    <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
        <div class="p-4 flex flex-wrap items-center justify-between gap-3 border-b-2 border-black bg-slate-50">
            <div class="flex flex-wrap items-center gap-2" id="typeFilters">
                <button type="button" data-filter-type="all" class="filter-chip neo-badge bg-[#0F172A] text-white">Semua</button>
                @foreach($typeMeta as $type => $meta)
                    <button type="button" data-filter-type="{{ $type }}" class="filter-chip neo-badge bg-white text-slate-800">{{ $meta['short'] }}</button>
                @endforeach
            </div>
            @if($canManage)
                <button type="button" id="addQuestionButton"
                        class="neo-btn bg-[#20C997] text-white px-4 py-2 text-sm">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    Tambah Soal
                </button>
            @endif
        </div>

        <div class="p-4 space-y-4" id="questionList">
            @forelse($bank->questions as $question)
                @php
                    $meta = $typeMeta[$question->question_type] ?? $typeMeta[1];
                    $letters = ['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E', 'f' => 'F', 'g' => 'G', 'h' => 'H'];
                @endphp
                <article class="question-card border-2 border-black rounded-lg bg-white shadow-[3px_3px_0px_0px_#000] overflow-hidden"
                         data-question-type="{{ $question->question_type }}" data-question-id="{{ $question->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-[#F8FAFC] border-b-2 border-black">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="w-7 h-7 rounded-md bg-[#0F172A] text-white text-xs font-black flex items-center justify-center">{{ $question->question_number }}</span>
                            <span class="neo-badge {{ $meta['color'] }}">{{ $meta['label'] }}</span>
                            <span class="neo-badge bg-slate-100 text-slate-700">Kesulitan {{ $question->difficulty }}/10</span>
                            @if($question->timer_enabled)
                                <span class="neo-badge bg-[#FFF3BF] text-amber-950">Timer {{ $question->timer_minutes }} menit</span>
                            @endif
                            @if(! $question->is_displayed)
                                <span class="neo-badge bg-slate-200 text-slate-700">Tidak tampil</span>
                            @endif
                        </div>
                        @if($canManage)
                            <div class="flex items-center gap-2">
                                <button type="button" class="edit-question-button neo-btn bg-[#FFD43B] px-3 py-1.5 text-xs" data-question-id="{{ $question->id }}">Edit</button>
                                <form action="{{ route('cbt.manage.bank-soal.questions.destroy', [$bank, $question]) }}" method="POST"
                                      onsubmit="return confirm('Hapus soal ini beserta media dan kunci jawabannya?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="neo-btn bg-[#FF6B6B] text-white px-3 py-1.5 text-xs">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 space-y-3">
                        <div class="cbt-prose text-sm text-slate-900">{!! $question->question_html !!}</div>

                        @if($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_PG)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($question->options ?? [] as $key => $optionHtml)
                                    <div class="flex gap-2 items-start px-3 py-2 border-2 rounded-md text-sm
                                        {{ ($question->answer_key['correct'] ?? '') === strtoupper($key) ? 'border-emerald-600 bg-[#D3F9D8]' : 'border-slate-300 bg-white' }}">
                                        <span class="w-5 h-5 rounded-full border-2 border-black text-[10px] font-black flex items-center justify-center shrink-0">{{ strtoupper($key) }}</span>
                                        <div class="cbt-prose">{!! $optionHtml !!}</div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="text-xs font-bold text-emerald-800">Kunci: {{ $question->answer_key['correct'] ?? '-' }}</div>
                        @elseif($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_PG_KOMPLEKS)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($question->options ?? [] as $key => $optionHtml)
                                    @php $isCorrect = in_array(strtolower((string) $key), $question->answer_key['correct'] ?? [], true); @endphp
                                    <div class="flex gap-2 items-start px-3 py-2 border-2 rounded-md text-sm
                                        {{ $isCorrect ? 'border-emerald-600 bg-[#D3F9D8]' : 'border-slate-300 bg-white' }}">
                                        <span class="w-5 h-5 rounded border-2 border-black text-[10px] font-black flex items-center justify-center shrink-0">{{ strtoupper($key) }}</span>
                                        <div class="cbt-prose">{!! $optionHtml !!}</div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="text-xs font-bold text-emerald-800">Kunci: {{ implode(', ', array_map('strtoupper', $question->answer_key['correct'] ?? [])) }}</div>
                        @elseif($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_MENJODOHKAN)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Baris</div>
                                    <ol class="space-y-1">
                                        @foreach($question->options['rows'] ?? [] as $row)
                                            <li class="flex gap-2 text-xs px-2 py-1.5 border-2 border-slate-300 rounded">
                                                <span class="font-black text-slate-500">{{ strtoupper($row['key']) }}</span>
                                                <span class="cbt-prose">{!! $row['html'] !!}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                                <div>
                                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Kolom</div>
                                    <ol class="space-y-1">
                                        @foreach($question->options['cols'] ?? [] as $col)
                                            <li class="flex gap-2 text-xs px-2 py-1.5 border-2 border-slate-300 rounded">
                                                <span class="font-black text-slate-500">{{ strtoupper($col['key']) }}</span>
                                                <span class="cbt-prose">{!! $col['html'] !!}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>
                            <div class="text-xs font-bold text-emerald-800">
                                Kunci:
                                @foreach($question->answer_key['pairs'] ?? [] as $rowKey => $colKeys)
                                    <span class="inline-block mr-2">{{ strtoupper($rowKey) }} &rarr; {{ implode(', ', array_map('strtoupper', $colKeys)) }}</span>
                                @endforeach
                            </div>
                        @elseif($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_ISIAN)
                            <div class="text-xs font-bold text-emerald-800">
                                Kunci: {{ $question->answer_key['exact'] ?? '-' }}
                                @if(! empty($question->answer_key['alternatives']))
                                    <span class="text-slate-500 font-semibold">(alternatif: {{ implode(', ', $question->answer_key['alternatives']) }})</span>
                                @endif
                                <span class="text-slate-500 font-semibold">· {{ ! empty($question->answer_key['case_sensitive']) ? 'peka huruf besar/kecil' : 'tidak peka huruf besar/kecil' }}</span>
                            </div>
                        @elseif($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_ESAI)
                            @if(! empty($question->answer_key['rubric_html']))
                                <details class="border-2 border-slate-300 rounded-md px-3 py-2">
                                    <summary class="text-xs font-bold text-slate-700 cursor-pointer">Lihat rubrik penilaian</summary>
                                    <div class="cbt-prose text-sm mt-2">{!! $question->answer_key['rubric_html'] !!}</div>
                                </details>
                            @endif
                        @endif

                        @if(! empty($question->attachments))
                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach($question->attachments as $attachment)
                                    <a href="{{ asset('storage/'.$attachment['path']) }}" target="_blank" rel="noopener"
                                       class="neo-btn bg-white px-2.5 py-1 text-[11px]">{{ $attachment['name'] ?? 'Lampiran' }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center py-12">
                    <div class="text-sm font-bold text-slate-600">Belum ada butir soal pada bank ini.</div>
                    <div class="text-xs font-medium text-slate-500 mt-1">Tambahkan soal satu per satu atau import dari Excel/Word.</div>
                </div>
            @endforelse
            <div id="filterEmpty" class="hidden text-center py-10 text-sm font-bold text-slate-500">Tidak ada soal pada tipe yang dipilih.</div>
        </div>
    </section>
</div>

@if($canManage)
<div id="questionModal" class="fixed inset-0 z-[70] hidden">
    <div class="absolute inset-0 bg-black/60" data-close-question-modal></div>
    <div class="relative mx-auto my-4 sm:my-8 w-[calc(100%-1.5rem)] max-w-4xl max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] bg-white border-2 border-black rounded-lg shadow-[6px_6px_0px_0px_#000] flex flex-col">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b-2 border-black bg-[#FFD43B] shrink-0">
            <h2 id="questionModalTitle" class="font-heading font-black text-sm uppercase tracking-wide">Tambah Soal</h2>
            <button type="button" class="w-8 h-8 border-2 border-black rounded-md bg-white font-black hover:bg-red-100" data-close-question-modal>&times;</button>
        </div>

        <form id="questionForm" method="POST" action="{{ route('cbt.manage.bank-soal.questions.store', $bank) }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-4 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="questionMethod" value="POST">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label for="questionType" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Tipe Soal</label>
                    <select id="questionType" name="question_type" class="neo-input w-full text-sm bg-white" required>
                        @foreach($typeMeta as $type => $meta)
                            <option value="{{ $type }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                    <p id="questionTypeLockedNote" class="hidden text-[10px] font-semibold text-slate-500 mt-1">Tipe soal tidak dapat diubah saat mengedit. Hapus lalu buat ulang bila perlu.</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="questionDifficulty" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Kesulitan (1-10)</label>
                        <input type="number" id="questionDifficulty" name="difficulty" min="1" max="10" required value="5" class="neo-input w-full text-sm">
                    </div>
                    <label class="flex items-center gap-2 self-end px-3 py-2 border-2 border-black rounded-lg bg-[#F8FAFC] shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                        <input type="checkbox" name="is_displayed" value="1" id="questionDisplayed" checked class="w-4 h-4 accent-emerald-600">
                        <span class="text-xs font-bold text-slate-700">Tampilkan</span>
                    </label>
                </div>
            </div>

            <div>
                <label for="questionHtml" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Teks Soal (HTML / LaTeX) <span class="text-red-600">*</span></label>
                <textarea id="questionHtml" name="question_html" rows="6" required class="neo-input w-full text-sm font-mono" placeholder="Tulis pertanyaan. Rumus dapat ditulis di antara $...$ atau $$...$$"></textarea>
                <div class="mt-2">
                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Pratinjau Soal</div>
                    <div id="questionPreview" class="cbt-prose min-h-16 text-sm border-2 border-dashed border-slate-400 rounded-md p-3 bg-slate-50"></div>
                </div>
            </div>

            <div id="singleChoiceFields" class="type-fields hidden">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-600">Opsi Jawaban &amp; Kunci</span>
                    <span class="text-[10px] font-semibold text-slate-500">Pilih satu kunci benar.</span>
                </div>
                <div id="singleOptionEditor" class="space-y-2"></div>
            </div>

            <div id="complexChoiceFields" class="type-fields hidden">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-600">Opsi Jawaban &amp; Kunci</span>
                    <button type="button" id="addComplexOption" class="neo-btn bg-white px-2.5 py-1 text-[11px]">+ Opsi</button>
                </div>
                <div id="complexOptionEditor" class="space-y-2"></div>
            </div>

            <div id="matchingFields" class="type-fields hidden space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Model Tampilan</label>
                        <select name="options[model]" id="matchingModel" class="neo-input w-full text-sm bg-white">
                            <option value="2">Satu kolom</option>
                            <option value="1">Dua kolom</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Aturan Pasangan</label>
                        <select name="options[type]" id="matchingType" class="neo-input w-full text-sm bg-white">
                            <option value="2">Satu jawaban per baris</option>
                            <option value="1">Banyak jawaban per baris</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[11px] font-black uppercase tracking-wider text-slate-600">Baris (Kiri)</span>
                            <button type="button" id="addMatchRow" class="neo-btn bg-white px-2 py-0.5 text-[11px]">+ Baris</button>
                        </div>
                        <div id="matchRowEditor" class="space-y-2"></div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[11px] font-black uppercase tracking-wider text-slate-600">Kolom (Kanan)</span>
                            <button type="button" id="addMatchCol" class="neo-btn bg-white px-2 py-0.5 text-[11px]">+ Kolom</button>
                        </div>
                        <div id="matchColEditor" class="space-y-2"></div>
                    </div>
                </div>

                <div>
                    <div class="text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Kunci Pasangan</div>
                    <div id="matchPairsEditor" class="space-y-2"></div>
                </div>
            </div>

            <div id="shortAnswerFields" class="type-fields hidden space-y-3">
                <div>
                    <label for="shortAnswerExact" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Kunci Jawaban <span class="text-red-600">*</span></label>
                    <input type="text" id="shortAnswerExact" name="answer_key[exact]" class="neo-input w-full text-sm" maxlength="1000">
                </div>
                <div>
                    <label for="shortAnswerAlternatives" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Alternatif Jawaban <span class="text-slate-400">(pisahkan koma / baris baru)</span></label>
                    <textarea id="shortAnswerAlternatives" name="answer_key[alternatives]" rows="2" class="neo-input w-full text-sm"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                    <input type="checkbox" name="answer_key[case_sensitive]" value="1" id="shortAnswerCaseSensitive" class="w-4 h-4 accent-blue-600">
                    Peka huruf besar/kecil
                </label>
            </div>

            <div id="essayFields" class="type-fields hidden">
                <label for="essayRubric" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Rubrik / Jawaban Acuan <span class="text-slate-400">(opsional, HTML)</span></label>
                <textarea id="essayRubric" name="answer_key[rubric_html]" rows="4" class="neo-input w-full text-sm font-mono"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-t-2 border-dashed border-slate-300 pt-4">
                <div class="space-y-2">
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                        <input type="checkbox" name="timer_enabled" value="1" id="timerEnabled" class="w-4 h-4 accent-amber-500">
                        Aktifkan timer soal
                    </label>
                    <input type="number" name="timer_minutes" id="timerMinutes" min="0" max="600" placeholder="Menit" class="neo-input w-full text-sm">
                </div>
                <div class="space-y-2">
                    <div class="text-[11px] font-black uppercase tracking-wider text-slate-600">Lampiran Baru</div>
                    <input type="file" name="attachments[]" multiple accept=".mp3,.wav,.ogg,.m4a,.mp4,.webm,.png,.jpg,.jpeg,.gif,.webp,.pdf" class="neo-input w-full text-xs bg-white">
                    <div id="existingAttachments" class="space-y-1"></div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t-2 border-black pt-4">
                <button type="button" class="neo-btn bg-white px-4 py-2 text-sm" data-close-question-modal>Batal</button>
                <button type="submit" class="neo-btn bg-[#5294FF] text-white px-5 py-2 text-sm">Simpan Soal</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    window.CBT_BANK_SOAL = {
        optionCount: {{ (int) $bank->option_count }},
        canManage: @json($canManage),
        questions: @json($questionsData),
        storeUrl: @json(route('cbt.manage.bank-soal.questions.store', $bank)),
        bankUrl: @json(route('cbt.manage.bank-soal.show', $bank)),
    };
</script>
@vite('resources/js/cbt-bank-soal.js')
@endpush
