@extends('layouts.cbt')

@section('title', 'Detail Bank Soal')
@section('heading', 'Detail Bank Soal CBT')

@php
    $canManage = auth()->user()->can('update', $bank);
    $typeMeta = [
        1 => ['label' => 'Pilihan Ganda', 'short' => 'PG', 'color' => 'bg-[#D0EBFF] text-slate-900'],
        2 => ['label' => 'PG Kompleks', 'short' => 'KPLS', 'color' => 'bg-[#E5DBFF] text-slate-900'],
        3 => ['label' => 'Menjodohkan', 'short' => 'JDK', 'color' => 'bg-[#D3F9D8] text-slate-900'],
        4 => ['label' => 'Isian Singkat', 'short' => 'ISN', 'color' => 'bg-[#FFF3BF] text-slate-900'],
        5 => ['label' => 'Esai / Uraian', 'short' => 'ESAI', 'color' => 'bg-[#F1F5F9] text-slate-900'],
    ];
    $interactiveBtn = 'inline-flex items-center justify-center min-h-[44px] border-2 border-black rounded-lg font-bold transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black active:translate-y-[1px] disabled:opacity-50 disabled:cursor-not-allowed';
@endphp

@section('content')
<div class="space-y-6 font-sans" id="bankSoalDetail">
    <div>
        <a href="{{ route('cbt.manage.bank-soal.index') }}"
           class="inline-flex items-center gap-1.5 min-h-[44px] px-2 text-sm font-bold text-slate-900 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black rounded">
            &larr; Kembali ke daftar bank soal
        </a>
    </div>

    {{-- 1. Kartu Header Terkonsolidasi (#ffffff) --}}
    <section class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-5 sm:p-6 space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 border-2 border-black rounded-md bg-[#FFD43B] text-slate-900 text-xs font-bold">{{ $bank->bank_code }}</span>
                    <span class="px-2.5 py-1 border-2 border-black rounded-md bg-[#F8FAFC] text-slate-900 text-xs font-bold">Tingkat {{ $bank->level }}</span>
                    @if($bank->is_questions_ready)
                        <span class="px-2.5 py-1 border-2 border-black rounded-md bg-[#D3F9D8] text-slate-900 text-xs font-bold">Siap Ujian</span>
                    @else
                        <span class="px-2.5 py-1 border-2 border-black rounded-md bg-[#FFF3BF] text-slate-900 text-xs font-bold">Draft</span>
                    @endif
                    <span class="px-2.5 py-1 border-2 border-black rounded-md {{ $bank->is_active ? 'bg-[#D3F9D8] text-slate-900' : 'bg-[#F1F5F9] text-slate-600' }} text-xs font-bold">
                        {{ $bank->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <h1 class="font-heading text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                    {{ $bank->subject?->name ?? 'Mata Pelajaran' }}
                </h1>

                <p class="text-sm font-normal text-slate-600">
                    {{ $bank->ujianJenis?->nama_jenis ?? '-' }}
                    &middot; {{ $bank->academicYear?->name ?? '-' }} ({{ ucfirst($bank->academicYear?->semester ?? '-') }})
                    &middot; Guru: <span class="font-bold text-slate-900">{{ $bank->teacher?->user?->name ?? '-' }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if($canManage)
                    <a href="{{ route('cbt.manage.bank-soal.questions.create', $bank) }}"
                       class="{{ $interactiveBtn }} bg-[#FFD43B] hover:bg-[#FCC419] text-slate-900 px-4 py-2 text-sm shadow-[3px_3px_0px_0px_#000]">
                        + Tambah Soal
                    </a>
                @endif
                <a href="{{ route('cbt.manage.bank-soal.template', $bank) }}"
                   class="{{ $interactiveBtn }} bg-white hover:bg-slate-100 text-slate-900 px-3.5 py-2 text-xs">
                    Template Excel
                </a>
                <a href="{{ route('cbt.manage.bank-soal.template-word', [$bank, 'variant' => 'lengkap']) }}"
                   class="{{ $interactiveBtn }} bg-white hover:bg-slate-100 text-slate-900 px-3.5 py-2 text-xs">
                    Template Word (5 Tipe)
                </a>
                <a href="{{ route('cbt.manage.bank-soal.template-word', [$bank, 'variant' => 'klasik']) }}"
                   class="{{ $interactiveBtn }} bg-white hover:bg-slate-100 text-slate-900 px-3.5 py-2 text-xs">
                    Template Word (PG/Esai)
                </a>
                @if($canManage)
                    <a href="{{ route('cbt.manage.bank-soal.import', $bank) }}"
                       class="{{ $interactiveBtn }} bg-white hover:bg-slate-100 text-slate-900 px-3.5 py-2 text-xs">
                        Import Soal
                    </a>
                    <a href="{{ route('cbt.manage.bank-soal.edit', $bank) }}"
                       class="{{ $interactiveBtn }} bg-white hover:bg-slate-100 text-slate-900 px-3.5 py-2 text-xs">
                        Edit Pengaturan
                    </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4 pt-4 border-t-2 border-black text-sm">
            <div>
                <div class="text-xs font-bold uppercase tracking-wide text-slate-600">KKM</div>
                <div class="font-bold text-slate-900 mt-0.5">{{ number_format((float) $bank->kkm, 2, ',', '.') }}</div>
            </div>
            <div>
                <div class="text-xs font-bold uppercase tracking-wide text-slate-600">Opsi PG</div>
                <div class="font-bold text-slate-900 mt-0.5">{{ $bank->option_count }} opsi</div>
            </div>
            <div>
                <div class="text-xs font-bold uppercase tracking-wide text-slate-600">Filter Agama</div>
                <div class="font-bold text-slate-900 mt-0.5">{{ $bank->religion_filter ?: 'Umum' }}</div>
            </div>
            <div>
                <div class="text-xs font-bold uppercase tracking-wide text-slate-600">Total Butir</div>
                <div class="font-bold text-slate-900 mt-0.5">{{ $bank->questions->count() }} butir</div>
            </div>
            <div class="col-span-2">
                <div class="text-xs font-bold uppercase tracking-wide text-slate-600">Kelas Tujuan</div>
                <div class="flex flex-wrap gap-1.5 mt-1">
                    @forelse($targetClasses as $targetClass)
                        <span class="px-2 py-0.5 border border-black rounded bg-[#F8FAFC] text-slate-900 text-xs font-bold">{{ $targetClass->name }}</span>
                    @empty
                        <span class="text-xs text-slate-600">Belum ada kelas tujuan.</span>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Status Publikasi Ringkas --}}
        <div class="pt-4 border-t-2 border-black flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            @if($requirements === [])
                <div class="flex items-center gap-2 text-sm text-slate-900">
                    <span class="px-2.5 py-0.5 border border-black rounded bg-[#D3F9D8] text-xs font-bold">Lengkap</span>
                    <span class="text-slate-600">Seluruh kuota tampil terpenuhi dan total bobot sudah 100%.</span>
                </div>
                @if(! $bank->is_questions_ready && $canManage)
                    <form action="{{ route('cbt.manage.bank-soal.publish', $bank) }}" method="POST"
                          data-confirm="Publikasikan bank soal ini? Pastikan seluruh butir sudah final." data-confirm-title="Publikasikan Bank Soal" data-confirm-ok="Ya, Publikasikan" data-confirm-tone="success">
                        @csrf
                        <button type="submit" class="{{ $interactiveBtn }} bg-[#D3F9D8] hover:bg-[#b2f2bb] text-slate-900 px-4 py-2 text-xs shadow-[2px_2px_0px_0px_#000]">
                            Publikasikan Bank Soal
                        </button>
                    </form>
                @endif
            @else
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 border border-black rounded bg-[#FFF3BF] text-slate-900 text-xs font-bold">{{ count($requirements) }} Syarat Belum Terpenuhi</span>
                    </div>
                    <ul class="list-disc pl-5 text-xs text-slate-600 space-y-0.5">
                        @foreach($requirements as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
                @if($canManage)
                    <a href="{{ route('cbt.manage.bank-soal.edit', $bank) }}"
                       class="{{ $interactiveBtn }} bg-white hover:bg-slate-100 text-slate-900 px-3.5 py-2 text-xs shrink-0">
                        Perbaiki Kuota &amp; Bobot
                    </a>
                @endif
            @endif
        </div>
    </section>

    {{-- 2. Matriks Kuota Horizontal 5 Kolom (#ffffff) --}}
    <section class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] overflow-hidden">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 divide-y-2 lg:divide-y-0 lg:divide-x-2 divide-black">
            @foreach($typeStats as $stat)
                @php
                    $meta = $typeMeta[$stat['type']];
                    $statusClass = 'bg-[#F1F5F9] text-slate-700';
                    $statusText = 'Kuota 0';
                    if ($stat['quota'] > 0 && $stat['displayed'] >= $stat['quota']) {
                        $statusClass = 'bg-[#D3F9D8] text-slate-900';
                        $statusText = 'Terpenuhi';
                    } elseif ($stat['quota'] > 0) {
                        $statusClass = 'bg-[#FFF3BF] text-slate-900';
                        $statusText = 'Kurang';
                    }
                @endphp
                <button type="button" data-filter-type="{{ $stat['type'] }}"
                        class="type-stat-card min-h-[44px] text-left p-4 bg-white hover:bg-[#F8FAFC] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-black active:bg-slate-100 transition-colors cursor-pointer">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 border border-black rounded text-xs font-bold {{ $meta['color'] }}">{{ $meta['short'] }}</span>
                        <span class="px-2 py-0.5 border border-black rounded text-[11px] font-bold {{ $statusClass }}">{{ $statusText }}</span>
                    </div>
                    <div class="font-bold text-sm text-slate-900 mt-2.5">{{ $meta['label'] }}</div>
                    <div class="flex items-baseline justify-between gap-2 mt-1 text-xs text-slate-600">
                        <span>Tampil: <strong class="text-slate-900">{{ $stat['displayed'] }}/{{ $stat['quota'] }}</strong></span>
                        <span>Bobot: <strong class="text-slate-900">{{ $stat['weight'] }}%</strong></span>
                    </div>
                    <div class="text-xs text-slate-600 mt-0.5">Tersedia: {{ $stat['total'] }} butir</div>
                </button>
            @endforeach
        </div>
    </section>

    {{-- 3. Daftar Butir Soal Content-First --}}
    <section class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] overflow-hidden">
        <div class="p-4 flex flex-wrap items-center justify-between gap-3 border-b-2 border-black bg-[#F8FAFC]">
            <div class="flex flex-wrap items-center gap-2" id="typeFilters" role="tablist" aria-label="Filter tipe soal">
                <button type="button" data-filter-type="all"
                        class="filter-chip min-h-[44px] px-3.5 py-2 border-2 border-black rounded-lg text-xs font-bold bg-[#0F172A] text-white hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black active:translate-y-[1px] cursor-pointer">
                    Semua ({{ $bank->questions->count() }})
                </button>
                @foreach($typeMeta as $type => $meta)
                    <button type="button" data-filter-type="{{ $type }}"
                            class="filter-chip min-h-[44px] px-3.5 py-2 border-2 border-black rounded-lg text-xs font-bold bg-white text-slate-900 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black active:translate-y-[1px] cursor-pointer">
                        {{ $meta['short'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="p-4 sm:p-5 space-y-5" id="questionList">
            @forelse($bank->questions as $question)
                @php
                    $meta = $typeMeta[$question->question_type] ?? $typeMeta[1];
                @endphp
                <article class="question-card border-2 border-black rounded-xl bg-white shadow-[3px_3px_0px_0px_#000] overflow-hidden"
                         data-question-type="{{ $question->question_type }}" data-question-id="{{ $question->id }}">
                    {{-- Header Bar #f8fafc --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-[#F8FAFC] border-b-2 border-black">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="min-w-[32px] h-8 px-2 rounded-md bg-[#0F172A] text-white text-xs font-bold flex items-center justify-center">
                                #{{ $question->question_number }}
                            </span>
                            <span class="px-2.5 py-1 border border-black rounded text-xs font-bold {{ $meta['color'] }}">{{ $meta['label'] }}</span>
                            <span class="px-2.5 py-1 border border-black rounded text-xs font-bold {{ $question->is_displayed ? 'bg-[#D3F9D8] text-slate-900' : 'bg-[#F1F5F9] text-slate-600' }}">
                                {{ $question->is_displayed ? 'Tampil' : 'Disembunyikan' }}
                            </span>
                            <span class="text-xs font-bold text-slate-600">Kesulitan {{ $question->difficulty }}/10</span>
                            @if($question->timer_enabled)
                                <span class="px-2.5 py-1 border border-black rounded bg-[#FFF3BF] text-slate-900 text-xs font-bold">
                                    Timer {{ $question->timer_minutes }} menit
                                </span>
                            @endif
                        </div>

                        @if($canManage)
                            <div class="flex items-center gap-2">
                                <a href="{{ route('cbt.manage.bank-soal.questions.edit', [$bank, $question]) }}"
                                   class="{{ $interactiveBtn }} bg-white hover:bg-[#FFD43B] text-slate-900 px-3.5 py-1.5 text-xs">
                                    Edit
                                </a>
                                <form action="{{ route('cbt.manage.bank-soal.questions.destroy', [$bank, $question]) }}" method="POST"
                                      data-confirm="Hapus soal ini beserta media dan kunci jawabannya?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="{{ $interactiveBtn }} bg-[#FF6B6B] hover:bg-[#fa5252] text-white px-3.5 py-1.5 text-xs cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                    {{-- Content-First Body --}}
                    <div class="p-4 sm:p-5 space-y-4">
                        <div class="overflow-x-auto">
                            <div class="cbt-prose font-sans text-[14px] leading-[22px] font-normal text-slate-900">{!! $question->question_html !!}</div>
                        </div>

                        @if($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_PG)
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                @foreach($question->options ?? [] as $key => $optionHtml)
                                    @php $isCorrect = ($question->answer_key['correct'] ?? '') === strtoupper((string) $key); @endphp
                                    <div class="flex items-start justify-between gap-2.5 px-3.5 py-2.5 rounded-lg border-2 {{ $isCorrect ? 'border-black bg-[#D3F9D8]' : 'border-slate-300 bg-white' }}">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            <span class="w-6 h-6 rounded-full border-2 border-black bg-white text-slate-900 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">{{ strtoupper($key) }}</span>
                                            <div class="overflow-x-auto min-w-0">
                                                <div class="cbt-prose font-sans text-[14px] leading-[22px] font-normal text-slate-900">{!! $optionHtml !!}</div>
                                            </div>
                                        </div>
                                        @if($isCorrect)
                                            <span class="px-2 py-0.5 border border-black rounded bg-black text-[#D3F9D8] text-[11px] font-bold shrink-0">KUNCI</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @elseif($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_PG_KOMPLEKS)
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                @foreach($question->options ?? [] as $key => $optionHtml)
                                    @php $isCorrect = in_array(strtolower((string) $key), $question->answer_key['correct'] ?? [], true); @endphp
                                    <div class="flex items-start justify-between gap-2.5 px-3.5 py-2.5 rounded-lg border-2 {{ $isCorrect ? 'border-black bg-[#D3F9D8]' : 'border-slate-300 bg-white' }}">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            <span class="w-6 h-6 rounded border-2 border-black bg-white text-slate-900 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">{{ strtoupper($key) }}</span>
                                            <div class="overflow-x-auto min-w-0">
                                                <div class="cbt-prose font-sans text-[14px] leading-[22px] font-normal text-slate-900">{!! $optionHtml !!}</div>
                                            </div>
                                        </div>
                                        @if($isCorrect)
                                            <span class="px-2 py-0.5 border border-black rounded bg-black text-[#D3F9D8] text-[11px] font-bold shrink-0">KUNCI</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @elseif($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_MENJODOHKAN)
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <div class="text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Baris</div>
                                    <ol class="space-y-1.5">
                                        @foreach($question->options['rows'] ?? [] as $row)
                                            <li class="flex gap-2 px-3 py-2 border-2 border-slate-300 rounded-lg bg-white">
                                                <span class="font-bold text-xs text-slate-600 shrink-0">{{ strtoupper($row['key']) }}</span>
                                                <div class="overflow-x-auto cbt-prose font-sans text-[14px] leading-[22px] font-normal text-slate-900">{!! $row['html'] !!}</div>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                                <div>
                                    <div class="text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Kolom</div>
                                    <ol class="space-y-1.5">
                                        @foreach($question->options['cols'] ?? [] as $col)
                                            <li class="flex gap-2 px-3 py-2 border-2 border-slate-300 rounded-lg bg-white">
                                                <span class="font-bold text-xs text-slate-600 shrink-0">{{ strtoupper($col['key']) }}</span>
                                                <div class="overflow-x-auto cbt-prose font-sans text-[14px] leading-[22px] font-normal text-slate-900">{!! $col['html'] !!}</div>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 px-3 py-2 border-2 border-black rounded-lg bg-[#D3F9D8] text-xs font-bold text-slate-900">
                                <span class="px-2 py-0.5 rounded bg-black text-[#D3F9D8] text-[11px]">KUNCI</span>
                                @foreach($question->answer_key['pairs'] ?? [] as $rowKey => $colKeys)
                                    <span>{{ strtoupper($rowKey) }} &rarr; {{ implode(', ', array_map('strtoupper', $colKeys)) }}</span>
                                @endforeach
                            </div>
                        @elseif($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_ISIAN)
                            <div class="flex flex-wrap items-center gap-2 px-3.5 py-2.5 border-2 border-black rounded-lg bg-[#D3F9D8] text-sm text-slate-900">
                                <span class="px-2 py-0.5 rounded bg-black text-[#D3F9D8] text-[11px] font-bold">KUNCI</span>
                                <span class="font-bold">{{ $question->answer_key['exact'] ?? '-' }}</span>
                                @if(! empty($question->answer_key['alternatives']))
                                    <span class="text-xs text-slate-700">(alternatif: {{ implode(', ', $question->answer_key['alternatives']) }})</span>
                                @endif
                                <span class="text-xs text-slate-700">&middot; {{ ! empty($question->answer_key['case_sensitive']) ? 'peka huruf besar/kecil' : 'tidak peka huruf besar/kecil' }}</span>
                            </div>
                        @elseif($question->question_type === \App\Models\Cbt\CbtQuestion::TYPE_ESAI)
                            @if(! empty($question->answer_key['rubric_html']))
                                <details class="border-2 border-slate-300 rounded-lg px-3.5 py-2.5 bg-[#F8FAFC]">
                                    <summary class="text-xs font-bold text-slate-900 cursor-pointer">Lihat rubrik penilaian</summary>
                                    <div class="overflow-x-auto mt-2">
                                        <div class="cbt-prose font-sans text-[14px] leading-[22px] font-normal text-slate-900">{!! $question->answer_key['rubric_html'] !!}</div>
                                    </div>
                                </details>
                            @endif
                        @endif

                        @if(! empty($question->attachments))
                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach($question->attachments as $attachment)
                                    <a href="{{ asset('storage/'.$attachment['path']) }}" target="_blank" rel="noopener"
                                       class="{{ $interactiveBtn }} bg-white hover:bg-slate-100 text-slate-900 px-3 py-1.5 text-xs">
                                        {{ $attachment['name'] ?? 'Lampiran' }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center py-12 px-4 border-2 border-dashed border-slate-300 rounded-xl bg-[#F8FAFC]">
                    <div class="text-base font-bold text-slate-900">Belum ada butir soal pada bank ini.</div>
                    <p class="text-sm text-slate-600 mt-1">Tambahkan soal satu per satu melalui editor penuh atau import dari Excel/Word.</p>
                    @if($canManage)
                        <div class="mt-4">
                            <a href="{{ route('cbt.manage.bank-soal.questions.create', $bank) }}"
                               class="{{ $interactiveBtn }} bg-[#FFD43B] hover:bg-[#FCC419] text-slate-900 px-5 py-2.5 text-sm shadow-[3px_3px_0px_0px_#000]">
                                + Tambah Soal
                            </a>
                        </div>
                    @endif
                </div>
            @endforelse

            <div id="filterEmpty" class="hidden text-center py-12 px-4 border-2 border-dashed border-slate-300 rounded-xl bg-[#F8FAFC]">
                <div class="text-base font-bold text-slate-900">Belum ada soal pada tipe yang dipilih.</div>
                <p class="text-sm text-slate-600 mt-1">Klik tombol di bawah untuk langsung membuat soal pada tipe ini.</p>
                @if($canManage)
                    <div class="mt-4">
                        <a id="filterEmptyCreateLink" href="{{ route('cbt.manage.bank-soal.questions.create', $bank) }}"
                           class="{{ $interactiveBtn }} bg-[#FFD43B] hover:bg-[#FCC419] text-slate-900 px-5 py-2.5 text-sm shadow-[3px_3px_0px_0px_#000]">
                            + Tambah Soal
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const filterButtons = Array.from(document.querySelectorAll('.filter-chip, .type-stat-card'));
    const cards = Array.from(document.querySelectorAll('.question-card'));
    const filterEmpty = document.getElementById('filterEmpty');
    const filterEmptyCreateLink = document.getElementById('filterEmptyCreateLink');
    const baseCreateUrl = @json(route('cbt.manage.bank-soal.questions.create', $bank));

    function applyFilter(type) {
        let visibleCount = 0;
        cards.forEach(function (card) {
            const match = type === 'all' || card.dataset.questionType === String(type);
            card.classList.toggle('hidden', !match);
            if (match) visibleCount++;
        });

        document.querySelectorAll('.filter-chip').forEach(function (chip) {
            const active = chip.dataset.filterType === String(type);
            chip.classList.toggle('bg-[#0F172A]', active);
            chip.classList.toggle('text-white', active);
            chip.classList.toggle('bg-white', !active);
            chip.classList.toggle('text-slate-900', !active);
        });

        if (filterEmptyCreateLink) {
            filterEmptyCreateLink.href = type !== 'all' ? `${baseCreateUrl}?type=${encodeURIComponent(type)}` : baseCreateUrl;
        }

        if (filterEmpty) {
            filterEmpty.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
        }
    }

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyFilter(btn.dataset.filterType || 'all');
        });
    });

    const initialType = new URLSearchParams(window.location.search).get('type');
    if (initialType && ['1', '2', '3', '4', '5'].includes(initialType)) {
        applyFilter(initialType);
    }
})();
</script>
@endpush
