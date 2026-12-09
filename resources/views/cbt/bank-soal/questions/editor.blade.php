@extends('layouts.cbt')

@php
    $isEdit = $question !== null;
    $currentNumber = $isEdit ? (int) $question->question_number : (int) $nextNumber;
    $activeMeta = $typeMeta[$activeType] ?? $typeMeta[1];
    $quotaCount = (int) ($bank->{$activeMeta['quota_field']} ?? 0);
    $optionCount = max(2, min(5, (int) $bank->option_count));
    $pgLetters = array_slice(['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E'], 0, $optionCount, true);

    $existingOptions = old('options', $question?->options ?? []);
    $existingAnswerKey = old('answer_key', $question?->answer_key ?? []);
@endphp

@section('title', ($isEdit ? 'Edit Soal #'.$currentNumber : 'Tambah Soal #'.$currentNumber).' - '.$bank->bank_code)
@section('heading', $isEdit ? "Edit Soal #{$currentNumber}" : "Tambah Soal #{$currentNumber}")

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-lite.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/summernote/plugin/summernote-audio.css') }}">
@endpush

@section('content')
<div class="space-y-5">
    {{-- Header Ringkas --}}
    <header class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#111] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="neo-badge bg-[#FFD43B] text-[#1f2d3d]">{{ $bank->bank_code }}</span>
                <span class="neo-badge {{ $activeMeta['color'] }}">{{ $activeMeta['label'] }}</span>
                <span class="text-xs font-bold text-[#444]">Kuota Tampil: {{ $quotaCount }} butir</span>
            </div>
            <h1 class="font-heading text-xl sm:text-2xl font-black text-[#1f2d3d] mt-2">
                {{ $isEdit ? "Edit Soal Nomor {$currentNumber}" : "Buat Soal Baru Nomor {$currentNumber}" }} — {{ $bank->subject?->name ?? 'Mapel' }}
            </h1>
        </div>
        <a href="{{ route('cbt.manage.bank-soal.show', [$bank, 'type' => $activeType]) }}"
           class="dirty-guard-link neo-btn bg-white text-[#1f2d3d] px-4 py-2 text-xs font-black min-h-[44px] shrink-0">
            &larr; Kembali ke Detail Soal
        </a>
    </header>

    {{-- Tab 5 Tipe Soal --}}
    <nav aria-label="Pilih tipe soal" class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#111] p-3 flex flex-wrap gap-2">
        @foreach($typeMeta as $typeId => $meta)
            @php $isTabActive = (int) $typeId === (int) $activeType; @endphp
            <a href="{{ route('cbt.manage.bank-soal.questions.create', [$bank, 'type' => $typeId]) }}"
               class="dirty-guard-link inline-flex items-center gap-2 px-3.5 py-2 min-h-[44px] text-xs font-black border-2 border-black rounded-lg transition-all
               {{ $isTabActive ? 'bg-[#0F172A] text-white shadow-[2px_2px_0px_0px_#111]' : 'bg-[#f1f5f9] text-[#1f2d3d] hover:bg-[#fff9db]' }}">
                <span>{{ $typeId }}. {{ $meta['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Strip Navigasi Nomor Soal (Adaptasi GarudaCBT soal.php) --}}
    <section aria-labelledby="number-strip-heading" class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#111] p-4 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="number-strip-heading" class="text-xs font-black uppercase tracking-wider text-[#1f2d3d]">
                Navigasi Nomor Soal ({{ $activeMeta['label'] }})
            </h2>
            <div class="flex items-center gap-3 text-[11px] font-bold text-[#444]">
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded border border-black bg-[#d3f9d8]"></span> Lengkap</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded border border-black bg-[#ffe3e3]"></span> Draft</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded border border-black bg-[#ffd43b]"></span> Aktif</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @foreach($existingQuestions as $eq)
                @php
                    $isCurrent = $isEdit && (int) $eq->id === (int) $question->id;
                    $hasAnswer = ! empty($eq->answer_key);
                    $pillClass = $isCurrent
                        ? 'bg-[#ffd43b] text-[#1f2d3d] shadow-[2px_2px_0px_0px_#111]'
                        : ($hasAnswer ? 'bg-[#d3f9d8] text-[#1f2d3d] hover:bg-emerald-200' : 'bg-[#ffe3e3] text-[#1f2d3d] hover:bg-rose-200');
                @endphp
                <a href="{{ route('cbt.manage.bank-soal.questions.edit', [$bank, $eq]) }}"
                   class="dirty-guard-link inline-flex items-center justify-center min-w-[44px] min-h-[44px] px-2.5 border-2 border-black rounded-lg text-xs font-black transition-all {{ $pillClass }}">
                    {{ $eq->question_number }}
                </a>
            @endforeach

            <a href="{{ route('cbt.manage.bank-soal.questions.create', [$bank, 'type' => $activeType]) }}"
               class="dirty-guard-link inline-flex items-center gap-1.5 min-h-[44px] px-3.5 border-2 border-black rounded-lg text-xs font-black transition-all
               {{ ! $isEdit ? 'bg-[#ffd43b] text-[#1f2d3d] shadow-[2px_2px_0px_0px_#111]' : 'bg-[#5294ff] text-white hover:bg-blue-600' }}">
                <span>+ Tambah Nomor (#{{ $nextNumber }})</span>
            </a>
        </div>
    </section>

    {{-- Form Full-Page Editor --}}
    <form id="questionEditorForm"
          method="POST"
          enctype="multipart/form-data"
          action="{{ $isEdit ? route('cbt.manage.bank-soal.questions.update', [$bank, $question]) : route('cbt.manage.bank-soal.questions.store', $bank) }}"
          class="space-y-5">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="question_type" value="{{ $activeType }}">
        <input type="hidden" id="saveActionInput" name="save_action" value="save">

        {{-- Editor Pertanyaan + Gambar Base64 + Pratinjau KaTeX --}}
        <section class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#111] p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b-2 border-black">
                <label for="questionHtml" class="font-heading text-sm font-black uppercase text-[#1f2d3d]">
                    Isi Pertanyaan <span class="text-rose-600">*</span>
                </label>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="neo-btn bg-[#f1f5f9] text-[#1f2d3d] px-3 py-1.5 text-xs cursor-pointer">
                        <span>🖼️ Sisipkan Gambar</span>
                        <input type="file" id="insertImageInput" accept="image/png,image/jpeg,image/gif,image/webp" class="hidden">
                    </label>
                    <button type="button" id="togglePreviewBtn" class="neo-btn bg-[#ffd43b] text-[#1f2d3d] px-3 py-1.5 text-xs cursor-pointer">
                        👁️ Pratinjau KaTeX
                    </button>
                </div>
            </div>

            <textarea id="questionHtml" name="question_html" rows="6" required
                      class="neo-input w-full text-sm font-mono bg-white"
                      placeholder="Tulis teks pertanyaan (mendukung HTML & rumus KaTeX seperti $x^2 + y^2 = z^2$)...">{{ old('question_html', $question?->question_html) }}</textarea>

            <div id="questionPreviewBox" class="hidden p-4 bg-[#f1f5f9] border-2 border-black rounded-lg">
                <div class="text-[11px] font-black uppercase text-[#444] mb-2">Pratinjau Tampilan Siswa</div>
                <div id="questionPreviewContent" class="cbt-prose text-sm text-[#1f2d3d]"></div>
            </div>
        </section>

        {{-- Panel Jawaban Dinamis per Tipe --}}
        <section class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#111] p-5 space-y-4">
            <h2 class="font-heading text-sm font-black uppercase text-[#1f2d3d] pb-2 border-b-2 border-black">
                Opsi &amp; Kunci Jawaban ({{ $activeMeta['label'] }})
            </h2>

            @if($activeType === \App\Models\Cbt\CbtQuestion::TYPE_PG)
                @php $selectedCorrect = strtoupper((string) ($existingAnswerKey['correct'] ?? 'A')); @endphp
                <div class="space-y-3">
                    @foreach($pgLetters as $key => $label)
                        <div class="flex items-start gap-3">
                            <label class="flex items-center gap-2 px-3 py-2.5 min-h-[44px] border-2 border-black rounded-lg bg-[#f1f5f9] text-xs font-black cursor-pointer shrink-0">
                                <input type="radio" name="answer_key[correct]" value="{{ $label }}" @checked($selectedCorrect === $label) class="w-4 h-4 accent-emerald-600">
                                <span>{{ $label }}</span>
                            </label>
                            <div class="flex-1 min-w-0">
                                <textarea name="options[{{ $key }}]" rows="2" required
                                          placeholder="Teks pilihan {{ $label }}..."
                                          class="textjawaban neo-input w-full text-sm bg-white">{{ $existingOptions[$key] ?? '' }}</textarea>
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif($activeType === \App\Models\Cbt\CbtQuestion::TYPE_PG_KOMPLEKS)
                @php
                    $kompleksOpts = is_array($existingOptions) && ! empty($existingOptions)
                        ? $existingOptions
                        : ['a' => '', 'b' => '', 'c' => '', 'd' => '', 'e' => ''];
                    $kompleksCorrect = array_map('strtolower', (array) ($existingAnswerKey['correct'] ?? []));
                @endphp
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-[#444]">Centang satu atau lebih kunci jawaban benar (minimal 2 opsi).</span>
                        <button type="button" id="addKompleksOptionBtn" class="neo-btn bg-[#ffd43b] text-[#1f2d3d] px-3 py-1.5 text-xs cursor-pointer">
                            + Tambah Opsi
                        </button>
                    </div>
                    <div id="kompleksOptionsContainer" class="space-y-2.5">
                        @foreach($kompleksOpts as $key => $val)
                            @php $lowerKey = strtolower((string) $key); @endphp
                            <div class="kompleks-row flex items-start gap-2.5">
                                <label class="flex items-center gap-2 px-3 py-2 min-h-[44px] border-2 border-black rounded-lg bg-[#fff9db] text-xs font-black cursor-pointer shrink-0">
                                    <input type="checkbox" name="answer_key[correct][]" value="{{ $lowerKey }}" @checked(in_array($lowerKey, $kompleksCorrect, true)) class="w-4 h-4 accent-emerald-600">
                                    <span class="kompleks-label">{{ strtoupper($lowerKey) }}</span>
                                </label>
                                <div class="flex-1 min-w-0">
                                    <textarea name="options[{{ $lowerKey }}]" rows="2" required
                                              placeholder="Teks opsi {{ strtoupper($lowerKey) }}..." class="textjawaban neo-input w-full text-sm bg-white">{{ $val }}</textarea>
                                </div>
                                <button type="button" class="remove-kompleks-btn neo-btn bg-[#ff6b6b] text-white px-3 py-2 text-xs shrink-0 cursor-pointer" title="Hapus opsi">✕</button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif($activeType === \App\Models\Cbt\CbtQuestion::TYPE_MENJODOHKAN)
                @php
                    $matchModel = (string) ($existingOptions['model'] ?? '1');
                    $matchType = (string) ($existingOptions['type'] ?? '2');
                    $matchRows = ! empty($existingOptions['rows'])
                        ? array_values($existingOptions['rows'])
                        : [['key' => 'r1', 'html' => 'Pernyataan 1'], ['key' => 'r2', 'html' => 'Pernyataan 2']];
                    $matchCols = ! empty($existingOptions['cols'])
                        ? array_values($existingOptions['cols'])
                        : [['key' => 'c1', 'html' => 'Pilihan A'], ['key' => 'c2', 'html' => 'Pilihan B']];
                    $matchPairs = (array) ($existingAnswerKey['pairs'] ?? []);
                @endphp
                <div class="space-y-4" id="menjodohkanEditorRoot">
                    {{-- Hidden synced inputs for Laravel form submission --}}
                    <div id="matchHiddenInputs" class="hidden"></div>

                    {{-- Top Bar Ala GarudaCBT: [≡ List | ⊞ Tabel] + [1 baris 1 jawaban v] ---- [✎ Edit / ✓ Selesai] --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b-2 border-black">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="inline-flex border-2 border-black rounded-lg overflow-hidden shadow-[2px_2px_0px_0px_#111]" role="group" aria-label="Model Tampilan">
                                <button type="button" id="btnModelList" data-model="1"
                                        class="match-model-btn px-3 py-2 text-xs font-black flex items-center gap-1.5 cursor-pointer transition-colors {{ $matchModel === '1' ? 'bg-[#0F172A] text-white' : 'bg-white text-[#1f2d3d] hover:bg-slate-100' }}"
                                        title="Model 1: List Garis Penghubung">
                                    <span>&#9776;</span>
                                    <span>List Garis</span>
                                </button>
                                <button type="button" id="btnModelTable" data-model="2"
                                        class="match-model-btn px-3 py-2 text-xs font-black border-l-2 border-black flex items-center gap-1.5 cursor-pointer transition-colors {{ $matchModel === '2' ? 'bg-[#0F172A] text-white' : 'bg-white text-[#1f2d3d] hover:bg-slate-100' }}"
                                        title="Model 2: Tabel Matriks">
                                    <span>&#9638;</span>
                                    <span>Tabel</span>
                                </button>
                            </div>

                            <select id="matchTypeSelect" class="neo-input text-xs font-bold bg-white min-h-[38px]">
                                <option value="2" @selected($matchType === '2')>1 baris 1 jawaban</option>
                                <option value="1" @selected($matchType === '1')>1 baris banyak jawaban</option>
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" id="btnToggleMatchEdit"
                                    class="neo-btn bg-white hover:bg-[#ffd43b] text-[#1f2d3d] px-3.5 py-2 text-xs font-black cursor-pointer">
                                &#9998; Edit Isi Baris/Kolom
                            </button>
                            <button type="button" id="btnDoneMatchEdit"
                                    class="hidden neo-btn bg-[#20c997] text-[#1f2d3d] px-3.5 py-2 text-xs font-black cursor-pointer">
                                &#10003; Selesai Edit
                            </button>
                        </div>
                    </div>

                    {{-- Mode 1 / 2: Interactive Linking / Matrix View --}}
                    <div id="matchInteractiveView" class="space-y-3">
                        <div id="matchLinkerArea" class="hidden relative">
                            <div class="grid grid-cols-[1fr_90px_1fr] sm:grid-cols-[1fr_140px_1fr] items-stretch gap-0 relative" id="matchLinkerGrid">
                                <div id="matchLeftList" class="space-y-3 z-10"></div>
                                <div class="relative z-0">
                                    <svg id="matchLinesSvg" class="w-full h-full overflow-visible pointer-events-none"></svg>
                                </div>
                                <div id="matchRightList" class="space-y-3 z-10"></div>
                            </div>
                        </div>

                        <div id="matchTableViewArea" class="hidden overflow-x-auto border-2 border-black rounded-xl bg-white shadow-[3px_3px_0px_0px_#111]">
                            <table id="matchMatrixTable" class="w-full border-collapse text-xs no-responsive-table">
                                <thead id="matchMatrixHead"></thead>
                                <tbody id="matchMatrixBody"></tbody>
                            </table>
                        </div>

                        <div class="px-3.5 py-2 bg-[#fff3bf] border-2 border-black rounded-lg text-[11px] font-bold text-[#1f2d3d]">
                            <span id="matchHintText">Klik item di sebelah kiri lalu klik pasangannya di sebelah kanan untuk menarik garis kunci jawaban.</span>
                            <span class="ml-1 text-slate-600">(Maksimal 20 KOLOM dan 20 BARIS)</span>
                        </div>
                    </div>

                    {{-- Edit Mode: Edit Baris & Kolom (+ Tambah Baris / + Tambah Kolom / KaTeX / Gambar) --}}
                    <div id="matchEditView" class="hidden space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-[#fff9db] border-2 border-black rounded-xl">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" id="addMatchRowBtn" class="neo-btn bg-white hover:bg-slate-100 text-[#1f2d3d] px-3 py-2 text-xs font-black cursor-pointer">
                                    + Tambah Baris
                                </button>
                                <button type="button" id="addMatchColBtn" class="neo-btn bg-white hover:bg-slate-100 text-[#1f2d3d] px-3 py-2 text-xs font-black cursor-pointer">
                                    + Tambah Kolom
                                </button>
                            </div>
                            <span class="text-[11px] font-bold text-slate-700">Mendukung KaTeX <code class="px-1 bg-white border border-black rounded">$...$</code> &amp; sisip gambar kecil.</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="p-3 bg-[#f8fafc] border-2 border-black rounded-xl space-y-2.5">
                                <div class="text-xs font-black uppercase text-[#1f2d3d]">Daftar Baris (Kolom Kiri)</div>
                                <div id="matchEditRowsContainer" class="space-y-2.5"></div>
                            </div>
                            <div class="p-3 bg-[#f8fafc] border-2 border-black rounded-xl space-y-2.5">
                                <div class="text-xs font-black uppercase text-[#1f2d3d]">Daftar Kolom (Kolom Kanan)</div>
                                <div id="matchEditColsContainer" class="space-y-2.5"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @elseif($activeType === \App\Models\Cbt\CbtQuestion::TYPE_ISIAN)
                @php
                    $altRaw = $existingAnswerKey['alternatives'] ?? [];
                    $altStr = is_array($altRaw) ? implode(', ', $altRaw) : (string) $altRaw;
                @endphp
                <div class="space-y-3">
                    <div>
                        <label for="shortExact" class="block text-xs font-black uppercase text-[#444] mb-1">Kunci Jawaban Utama <span class="text-rose-600">*</span></label>
                        <input id="shortExact" type="text" name="answer_key[exact]" required maxlength="1000"
                               value="{{ $existingAnswerKey['exact'] ?? '' }}" class="neo-input w-full text-sm bg-white">
                    </div>
                    <div>
                        <label for="shortAlts" class="block text-xs font-black uppercase text-[#444] mb-1">Alternatif Jawaban (pisahkan dengan koma)</label>
                        <textarea id="shortAlts" name="answer_key[alternatives]" rows="2" class="neo-input w-full text-sm bg-white">{{ $altStr }}</textarea>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-[#1f2d3d] cursor-pointer">
                        <input type="checkbox" name="answer_key[case_sensitive]" value="1" @checked(! empty($existingAnswerKey['case_sensitive'])) class="w-4 h-4 accent-blue-600">
                        <span>Peka huruf besar/kecil (Case Sensitive)</span>
                    </label>
                </div>
            @elseif($activeType === \App\Models\Cbt\CbtQuestion::TYPE_ESAI)
                <div>
                    <label for="essayRubric" class="block text-xs font-black uppercase text-[#444] mb-1">Rubrik / Jawaban Acuan (Opsional)</label>
                    <textarea id="essayRubric" name="answer_key[rubric_html]" rows="4" class="neo-input w-full text-sm font-mono bg-white">{{ $existingAnswerKey['rubric_html'] ?? '' }}</textarea>
                </div>
            @endif
        </section>

        {{-- Pengaturan Butir & Lampiran --}}
        <section class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#111] p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="difficulty" class="block text-xs font-black uppercase text-[#444] mb-1">Tingkat Kesulitan (1–10)</label>
                <input id="difficulty" type="number" name="difficulty" min="1" max="10" required
                       value="{{ old('difficulty', $question?->difficulty ?? 5) }}" class="neo-input w-full text-sm font-bold bg-white">
                <label class="mt-3 inline-flex items-center gap-2 text-xs font-bold text-[#1f2d3d] cursor-pointer">
                    <input type="checkbox" name="is_displayed" value="1" @checked(old('is_displayed', $question?->is_displayed ?? true)) class="w-4 h-4 accent-blue-600">
                    <span>Tampilkan saat ujian</span>
                </label>
            </div>

            <div>
                <label class="inline-flex items-center gap-2 text-xs font-bold text-[#1f2d3d] cursor-pointer mb-2">
                    <input type="checkbox" name="timer_enabled" value="1" @checked(old('timer_enabled', $question?->timer_enabled ?? false)) class="w-4 h-4 accent-amber-500">
                    <span>Aktifkan Timer Khusus Soal</span>
                </label>
                <input type="number" name="timer_minutes" min="0" max="600" placeholder="Durasi (menit)"
                       value="{{ old('timer_minutes', $question?->timer_minutes ?? 0) }}" class="neo-input w-full text-sm bg-white">
            </div>

            <div class="space-y-2">
                <label for="newAttachments" class="block text-xs font-black uppercase text-[#444]">Lampiran Audio / Dokumen</label>
                <input id="newAttachments" type="file" name="attachments[]" multiple
                       accept=".mp3,.wav,.ogg,.m4a,.mp4,.webm,.png,.jpg,.jpeg,.gif,.webp,.pdf"
                       class="neo-input w-full text-xs bg-white">

                @if($isEdit && ! empty($question->attachments))
                    <input type="hidden" name="existing_attachments_present" value="1">
                    <div class="space-y-1 pt-1">
                        <div class="text-[11px] font-black text-[#444]">Lampiran Tersimpan (hapus centang untuk menghapus):</div>
                        @foreach($question->attachments as $att)
                            <label class="flex items-center gap-2 text-xs font-bold text-[#1f2d3d] bg-[#f1f5f9] px-2.5 py-1.5 border border-black rounded cursor-pointer">
                                <input type="checkbox" name="existing_attachments[]" value="{{ $att['path'] ?? '' }}" checked class="w-3.5 h-3.5 accent-emerald-600">
                                <span class="truncate">{{ $att['name'] ?? basename((string) ($att['path'] ?? 'File')) }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Sticky Action Bar --}}
        <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#111] p-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('cbt.manage.bank-soal.show', [$bank, 'type' => $activeType]) }}"
               class="dirty-guard-link neo-btn bg-white text-[#1f2d3d] px-4 py-2.5 text-xs font-black min-h-[44px]">
                Batal
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="submit" data-save-action="save"
                        class="submit-editor-btn neo-btn bg-[#20c997] text-[#1f2d3d] px-5 py-2.5 text-xs font-black min-h-[44px] cursor-pointer">
                    💾 Simpan Soal
                </button>
                <button type="submit" data-save-action="save_and_next"
                        class="submit-editor-btn neo-btn bg-[#5294ff] text-white px-5 py-2.5 text-xs font-black min-h-[44px] cursor-pointer">
                    Simpan &amp; Tambah Berikutnya &rarr;
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/summernote/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/summernote/summernote-lite.min.js') }}"></script>
<script src="{{ asset('vendor/summernote/plugin/summernote-math.js') }}"></script>
<script src="{{ asset('vendor/summernote/plugin/summernote-audio.js') }}"></script>
<script src="{{ asset('vendor/summernote/plugin/summernote-cleaner.js') }}"></script>
<script>
(function () {
    const form = document.getElementById('questionEditorForm');
    const saveActionInput = document.getElementById('saveActionInput');
    const questionHtml = document.getElementById('questionHtml');
    const insertImageInput = document.getElementById('insertImageInput');
    const togglePreviewBtn = document.getElementById('togglePreviewBtn');
    const previewBox = document.getElementById('questionPreviewBox');
    const previewContent = document.getElementById('questionPreviewContent');

    let isDirty = false;
    let isSubmitting = false;

    function initOptionSummernote($el) {
        if (!window.jQuery || !$.fn.summernote) return;
        $el.summernote({
            placeholder: 'Tulis opsi jawaban...',
            tabsize: 2,
            minHeight: 65,
            fontNames: ['Poppins', 'Plus Jakarta Sans', 'Arial', 'Times New Roman', 'Courier New'],
            fontNamesIgnoreCheck: ['Poppins', 'Plus Jakarta Sans'],
            fontSizes: ['10', '12', '14', '16', '18', '20', '24'],
            toolbar: [
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['fontsize', ['fontsize']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['picture', 'math']],
                ['view', ['codeview']]
            ],
            callbacks: {
                onInit: function () {
                    $(this).next('.note-editor').find('.note-editable').css({ 'font-family': 'Poppins, sans-serif', 'font-size': '14px' });
                },
                onChange: function (contents) {
                    $(this).val(contents);
                    isDirty = true;
                }
            }
        });
    }

    if (window.jQuery && $.fn.summernote) {
        $('#questionHtml').summernote({
            placeholder: 'Tulis soal di sini (mendukung gambar paste/upload, tabel, audio, & equation KaTeX)...',
            tabsize: 2,
            minHeight: 160,
            fontNames: ['Poppins', 'Plus Jakarta Sans', 'Arial', 'Times New Roman', 'Courier New'],
            fontNamesIgnoreCheck: ['Poppins', 'Plus Jakarta Sans'],
            fontSizes: ['10', '12', '14', '16', '18', '20', '24', '28', '36'],
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['fontname', ['fontname']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video', 'audio', 'math']],
                ['view', ['fullscreen', 'codeview', 'help']],
                ['cleaner', ['cleaner']]
            ],
            callbacks: {
                onInit: function () {
                    $(this).next('.note-editor').find('.note-editable').css({ 'font-family': 'Poppins, sans-serif', 'font-size': '14px' });
                },
                onChange: function (contents) {
                    $('#questionHtml').val(contents);
                    isDirty = true;
                }
            }
        });

        initOptionSummernote($('.textjawaban'));

        if ($('#essayRubric').length) {
            $('#essayRubric').summernote({
                placeholder: 'Tulis rubrik / jawaban acuan...',
                tabsize: 2,
                minHeight: 100,
                toolbar: [
                    ['font', ['bold', 'underline', 'clear']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['math']]
                ],
                callbacks: {
                    onInit: function () {
                        $(this).next('.note-editor').find('.note-editable').css({ 'font-family': 'Poppins, sans-serif', 'font-size': '14px' });
                    },
                    onChange: function (contents) {
                        $('#essayRubric').val(contents);
                        isDirty = true;
                    }
                }
            });
        }
    }

    if (form) {
        form.addEventListener('input', () => { isDirty = true; });
        form.addEventListener('change', () => { isDirty = true; });
        form.addEventListener('submit', () => {
            isSubmitting = true;
            if (window.jQuery && $.fn.summernote) {
                $('#questionHtml').val($('#questionHtml').summernote('code'));
                $('.textjawaban').each(function () {
                    if ($(this).next('.note-editor').length) {
                        $(this).val($(this).summernote('code'));
                    }
                });
                if ($('#essayRubric').length && $('#essayRubric').next('.note-editor').length) {
                    $('#essayRubric').val($('#essayRubric').summernote('code'));
                }
            }
            document.querySelectorAll('.submit-editor-btn').forEach(btn => {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            });
        });
    }

    document.querySelectorAll('.submit-editor-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (saveActionInput) {
                saveActionInput.value = btn.dataset.saveAction || 'save';
            }
        });
    });

    window.addEventListener('beforeunload', function (e) {
        if (isDirty && !isSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    document.querySelectorAll('.dirty-guard-link').forEach(link => {
        link.addEventListener('click', async function (e) {
            if (isDirty && !isSubmitting) {
                e.preventDefault();
                const ok = await neoConfirm({
                    title: 'Perubahan Belum Disimpan',
                    text: 'Ada perubahan yang belum disimpan. Yakin ingin meninggalkan halaman ini?',
                    confirmText: 'Ya, Tinggalkan',
                    tone: 'warning',
                });
                if (ok) {
                    isDirty = false;
                    window.location.href = link.href;
                }
            }
        });
    });

    // Sisipkan gambar base64 ke Summernote / textarea
    if (insertImageInput && questionHtml) {
        insertImageInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (ev) {
                const imgTag = `<img src="${ev.target.result}" alt="Gambar Soal" />`;
                if (window.jQuery && $.fn.summernote && $('#questionHtml').next('.note-editor').length) {
                    $('#questionHtml').summernote('pasteHTML', imgTag);
                } else {
                    questionHtml.value += (questionHtml.value ? '\n' : '') + imgTag;
                }
                isDirty = true;
            };
            reader.readAsDataURL(file);
            this.value = '';
        });
    }

    // Pratinjau KaTeX Live
    if (togglePreviewBtn && previewBox && previewContent && questionHtml) {
        togglePreviewBtn.addEventListener('click', function () {
            previewBox.classList.toggle('hidden');
            if (!previewBox.classList.contains('hidden')) {
                const html = (window.jQuery && $.fn.summernote && $('#questionHtml').next('.note-editor').length)
                    ? $('#questionHtml').summernote('code')
                    : questionHtml.value;
                previewContent.innerHTML = html;
                if (typeof renderCbtMath === 'function') {
                    renderCbtMath(previewContent);
                }
            }
        });
    }

    // Dinamis PG Kompleks (+ Tambah Opsi & Hapus)
    const kompleksContainer = document.getElementById('kompleksOptionsContainer');
    const addKompleksBtn = document.getElementById('addKompleksOptionBtn');
    if (kompleksContainer && addKompleksBtn) {
        function reindexKompleks() {
            const rows = Array.from(kompleksContainer.querySelectorAll('.kompleks-row'));
            rows.forEach((row, idx) => {
                const letter = String.fromCharCode(97 + idx);
                const cb = row.querySelector('input[type="checkbox"]');
                const label = row.querySelector('.kompleks-label');
                const input = row.querySelector('.textjawaban');
                if (cb) cb.value = letter;
                if (label) label.textContent = letter.toUpperCase();
                if (input) {
                    input.name = `options[${letter}]`;
                    input.placeholder = `Teks opsi ${letter.toUpperCase()}...`;
                }
            });
        }

        addKompleksBtn.addEventListener('click', function () {
            const count = kompleksContainer.querySelectorAll('.kompleks-row').length;
            if (count >= 26) return;
            const letter = String.fromCharCode(97 + count);
            const div = document.createElement('div');
            div.className = 'kompleks-row flex items-start gap-2.5';
            div.innerHTML = `
                <label class="flex items-center gap-2 px-3 py-2 min-h-[44px] border-2 border-black rounded-lg bg-[#fff9db] text-xs font-black cursor-pointer shrink-0">
                    <input type="checkbox" name="answer_key[correct][]" value="${letter}" class="w-4 h-4 accent-emerald-600">
                    <span class="kompleks-label">${letter.toUpperCase()}</span>
                </label>
                <div class="flex-1 min-w-0">
                    <textarea name="options[${letter}]" rows="2" required placeholder="Teks opsi ${letter.toUpperCase()}..." class="textjawaban neo-input w-full text-sm bg-white"></textarea>
                </div>
                <button type="button" class="remove-kompleks-btn neo-btn bg-[#ff6b6b] text-white px-3 py-2 text-xs shrink-0 cursor-pointer" title="Hapus opsi">✕</button>
            `;
            kompleksContainer.appendChild(div);
            if (window.jQuery) {
                initOptionSummernote($(div).find('.textjawaban'));
            }
            isDirty = true;
        });

        kompleksContainer.addEventListener('click', function (e) {
            const btn = e.target.closest('.remove-kompleks-btn');
            if (!btn) return;
            if (kompleksContainer.querySelectorAll('.kompleks-row').length <= 2) {
                neoAlert('Minimal harus terdapat 2 opsi jawaban.');
                return;
            }
            const row = btn.closest('.kompleks-row');
            if (window.jQuery && $.fn.summernote) {
                const $ta = $(row).find('.textjawaban');
                if ($ta.length && $ta.next('.note-editor').length) {
                    $ta.summernote('destroy');
                }
            }
            row.remove();
            reindexKompleks();
            isDirty = true;
        });
    }

    // Dinamis Menjodohkan (GarudaCBT LinkerList + Tabel Matriks + Edit Mode)
    const matchRoot = document.getElementById('menjodohkanEditorRoot');
    if (matchRoot) {
        const hiddenInputsEl = document.getElementById('matchHiddenInputs');
        const btnModelList = document.getElementById('btnModelList');
        const btnModelTable = document.getElementById('btnModelTable');
        const matchTypeSelect = document.getElementById('matchTypeSelect');
        const btnToggleEdit = document.getElementById('btnToggleMatchEdit');
        const btnDoneEdit = document.getElementById('btnDoneMatchEdit');

        const interactiveView = document.getElementById('matchInteractiveView');
        const linkerArea = document.getElementById('matchLinkerArea');
        const linkerGrid = document.getElementById('matchLinkerGrid');
        const leftListEl = document.getElementById('matchLeftList');
        const rightListEl = document.getElementById('matchRightList');
        const linesSvg = document.getElementById('matchLinesSvg');
        const tableViewArea = document.getElementById('matchTableViewArea');
        const matrixHead = document.getElementById('matchMatrixHead');
        const matrixBody = document.getElementById('matchMatrixBody');
        const hintText = document.getElementById('matchHintText');

        const editView = document.getElementById('matchEditView');
        const editRowsContainer = document.getElementById('matchEditRowsContainer');
        const editColsContainer = document.getElementById('matchEditColsContainer');
        const addRowBtn = document.getElementById('addMatchRowBtn');
        const addColBtn = document.getElementById('addMatchColBtn');

        const lineColors = ['#C62828', '#283593', '#00695C', '#9E9D24', '#6A1B9A', '#E65100', '#0277BD', '#2E7D32'];
        const bgColors = ['#fff5f5', '#eef2ff', '#ecfdf5', '#fefce8', '#faf5ff', '#fff7ed', '#f0f9ff', '#f0fdf4'];

        const matchState = {
            model: @json($activeType === 3 ? ($matchModel ?? '1') : '1'),
            type: @json($activeType === 3 ? ($matchType ?? '2') : '2'),
            rows: @json($activeType === 3 ? ($matchRows ?? []) : []),
            cols: @json($activeType === 3 ? ($matchCols ?? []) : []),
            pairs: @json($activeType === 3 ? ($matchPairs ?? (object) []) : (object) []),
            editMode: false,
            activeLeftKey: null,
        };

        if (Array.isArray(matchState.pairs)) {
            matchState.pairs = {};
        }

        function escapeAttr(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function nextKey(list, prefix) {
            let n = list.length + 1;
            const existing = new Set(list.map(item => String(item.key)));
            while (existing.has(`${prefix}${n}`)) n++;
            return `${prefix}${n}`;
        }

        function enforceSinglePerRowIfNeeded() {
            if (matchState.type !== '2') return;
            Object.keys(matchState.pairs).forEach(rowKey => {
                const arr = Array.isArray(matchState.pairs[rowKey]) ? matchState.pairs[rowKey] : [];
                if (arr.length > 1) matchState.pairs[rowKey] = [arr[0]];
            });
        }

        function syncHiddenInputs() {
            if (!hiddenInputsEl) return;
            let html = `<input type="hidden" name="options[model]" value="${escapeAttr(matchState.model)}">`;
            html += `<input type="hidden" name="options[type]" value="${escapeAttr(matchState.type)}">`;

            matchState.rows.forEach((r, idx) => {
                html += `<input type="hidden" name="options[rows][${idx}][key]" value="${escapeAttr(r.key)}">`;
                html += `<input type="hidden" name="options[rows][${idx}][html]" value="${escapeAttr(r.html)}">`;
            });

            matchState.cols.forEach((c, idx) => {
                html += `<input type="hidden" name="options[cols][${idx}][key]" value="${escapeAttr(c.key)}">`;
                html += `<input type="hidden" name="options[cols][${idx}][html]" value="${escapeAttr(c.html)}">`;
            });

            Object.keys(matchState.pairs).forEach(rk => {
                (matchState.pairs[rk] || []).forEach(ck => {
                    html += `<input type="hidden" name="answer_key[pairs][${escapeAttr(rk)}][]" value="${escapeAttr(ck)}">`;
                });
            });

            hiddenInputsEl.innerHTML = html;
        }

        function drawLinkerLines() {
            if (!linesSvg || !linkerGrid || matchState.editMode || matchState.model !== '1') return;
            const gridRect = linkerGrid.getBoundingClientRect();
            const svgRect = linesSvg.getBoundingClientRect();
            let paths = '';

            matchState.rows.forEach((row, rowIdx) => {
                const color = lineColors[rowIdx % lineColors.length];
                const leftDot = leftListEl.querySelector(`[data-left-dot="${row.key}"]`);
                if (!leftDot) return;
                const lRect = leftDot.getBoundingClientRect();
                const x1 = (lRect.left + lRect.width / 2) - svgRect.left;
                const y1 = (lRect.top + lRect.height / 2) - svgRect.top;

                const paired = Array.isArray(matchState.pairs[row.key]) ? matchState.pairs[row.key] : [];
                paired.forEach(colKey => {
                    const rightDot = rightListEl.querySelector(`[data-right-dot="${colKey}"]`);
                    if (!rightDot) return;
                    const rRect = rightDot.getBoundingClientRect();
                    const x2 = (rRect.left + rRect.width / 2) - svgRect.left;
                    const y2 = (rRect.top + rRect.height / 2) - svgRect.top;
                    paths += `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${color}" stroke-width="2.5" stroke-linecap="round" />`;
                });
            });

            linesSvg.setAttribute('viewBox', `0 0 ${Math.max(1, svgRect.width)} ${Math.max(1, gridRect.height)}`);
            linesSvg.innerHTML = paths;
        }

        function renderLinkerView() {
            let leftHtml = '';
            matchState.rows.forEach((row, idx) => {
                const color = lineColors[idx % lineColors.length];
                const bg = bgColors[idx % bgColors.length];
                const paired = Array.isArray(matchState.pairs[row.key]) ? matchState.pairs[row.key] : [];
                const isActive = matchState.activeLeftKey === row.key;
                const borderStyle = isActive
                    ? `border-color:#000; background:#ffd43b;`
                    : (paired.length ? `border-color:${color}; background:${bg};` : 'border-color:#cbd5e1; background:#fff;');

                leftHtml += `
                    <button type="button" data-left-key="${escapeAttr(row.key)}"
                            style="${borderStyle}"
                            class="match-left-item w-full text-left px-3.5 py-2.5 border-2 rounded-lg relative flex items-center justify-between gap-2 cursor-pointer transition-all hover:border-black">
                        <div class="cbt-prose text-xs font-medium text-[#1f2d3d] min-w-0">${row.html || '<span class="text-slate-400 italic">(Kosong)</span>'}</div>
                        <span data-left-dot="${escapeAttr(row.key)}"
                              style="background:${paired.length || isActive ? color : '#94a3b8'}"
                              class="w-3 h-3 rounded-sm shrink-0 border border-black"></span>
                    </button>
                `;
            });
            leftListEl.innerHTML = leftHtml;

            let rightHtml = '';
            matchState.cols.forEach(col => {
                // Find first row linked to this col for tinting
                let matchedIdx = -1;
                matchState.rows.forEach((r, rIdx) => {
                    if (matchedIdx === -1 && Array.isArray(matchState.pairs[r.key]) && matchState.pairs[r.key].includes(col.key)) {
                        matchedIdx = rIdx;
                    }
                });
                const color = matchedIdx >= 0 ? lineColors[matchedIdx % lineColors.length] : '#94a3b8';
                const bg = matchedIdx >= 0 ? bgColors[matchedIdx % bgColors.length] : '#fff';
                const borderStyle = matchedIdx >= 0 ? `border-color:${color}; background:${bg};` : 'border-color:#cbd5e1; background:#fff;';

                rightHtml += `
                    <button type="button" data-right-key="${escapeAttr(col.key)}"
                            style="${borderStyle}"
                            class="match-right-item w-full text-left px-3.5 py-2.5 border-2 rounded-lg relative flex items-center gap-2.5 cursor-pointer transition-all hover:border-black">
                        <span data-right-dot="${escapeAttr(col.key)}"
                              style="background:${color}"
                              class="w-3 h-3 rounded-sm shrink-0 border border-black"></span>
                        <div class="cbt-prose text-xs font-medium text-[#1f2d3d] min-w-0">${col.html || '<span class="text-slate-400 italic">(Kosong)</span>'}</div>
                    </button>
                `;
            });
            rightListEl.innerHTML = rightHtml;

            if (typeof renderCbtMath === 'function') {
                renderCbtMath(linkerArea);
            }
            requestAnimationFrame(drawLinkerLines);
        }

        function renderTableView() {
            const inputType = matchState.type === '2' ? 'radio' : 'checkbox';
            let headHtml = '<tr class="bg-[#f8fafc] border-b-2 border-black"><th class="p-3 border-r-2 border-black text-left text-xs font-black text-[#1f2d3d]"></th>';
            matchState.cols.forEach(col => {
                headHtml += `<th class="p-3 border-r-2 last:border-r-0 border-black text-center cbt-prose text-xs font-black text-[#1f2d3d]">${col.html || col.key}</th>`;
            });
            headHtml += '</tr>';
            matrixHead.innerHTML = headHtml;

            let bodyHtml = '';
            matchState.rows.forEach(row => {
                const rowPairs = Array.isArray(matchState.pairs[row.key]) ? matchState.pairs[row.key] : [];
                bodyHtml += '<tr class="border-b last:border-b-0 border-slate-300">';
                bodyHtml += `<td class="p-3 border-r-2 border-black font-bold cbt-prose text-xs text-[#1f2d3d] bg-white">${row.html || row.key}</td>`;
                matchState.cols.forEach(col => {
                    const isChecked = rowPairs.includes(col.key);
                    bodyHtml += `
                        <td class="p-3 border-r-2 last:border-r-0 border-slate-300 text-center cursor-pointer transition-colors ${isChecked ? 'bg-[#d3f9d8]' : 'bg-white hover:bg-slate-50'}"
                            data-cell-row="${escapeAttr(row.key)}" data-cell-col="${escapeAttr(col.key)}">
                            <input type="${inputType}"
                                   name="ui_match_${escapeAttr(row.key)}"
                                   value="${escapeAttr(col.key)}"
                                   ${isChecked ? 'checked' : ''}
                                   class="w-4 h-4 accent-blue-600 cursor-pointer pointer-events-none">
                        </td>
                    `;
                });
                bodyHtml += '</tr>';
            });
            matrixBody.innerHTML = bodyHtml;

            if (typeof renderCbtMath === 'function') {
                renderCbtMath(tableViewArea);
            }
        }

        function renderEditView() {
            let rowsHtml = '';
            matchState.rows.forEach((row, idx) => {
                rowsHtml += `
                    <div class="p-2.5 bg-white border-2 border-black rounded-lg space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 border border-black rounded bg-[#ffd43b] text-[11px] font-black">${escapeAttr(row.key.toUpperCase())}</span>
                            <div class="flex items-center gap-1.5">
                                <label class="px-2 py-0.5 border border-black rounded bg-white hover:bg-slate-100 text-[10px] font-bold cursor-pointer">
                                    &#128444; Gambar
                                    <input type="file" accept="image/*" class="hidden match-cell-img-input" data-target-kind="row" data-target-idx="${idx}">
                                </label>
                                <button type="button" class="remove-match-row px-2 py-0.5 border border-black rounded bg-[#ff6b6b] text-white text-[10px] font-black cursor-pointer" data-row-idx="${idx}">✕</button>
                            </div>
                        </div>
                        <textarea rows="2" data-target-kind="row" data-target-idx="${idx}" class="match-cell-text neo-input w-full text-xs bg-white" placeholder="Teks pernyataan baris...">${escapeAttr(row.html)}</textarea>
                    </div>
                `;
            });
            editRowsContainer.innerHTML = rowsHtml;

            let colsHtml = '';
            matchState.cols.forEach((col, idx) => {
                colsHtml += `
                    <div class="p-2.5 bg-white border-2 border-black rounded-lg space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 border border-black rounded bg-[#d0ebff] text-[11px] font-black">${escapeAttr(col.key.toUpperCase())}</span>
                            <div class="flex items-center gap-1.5">
                                <label class="px-2 py-0.5 border border-black rounded bg-white hover:bg-slate-100 text-[10px] font-bold cursor-pointer">
                                    &#128444; Gambar
                                    <input type="file" accept="image/*" class="hidden match-cell-img-input" data-target-kind="col" data-target-idx="${idx}">
                                </label>
                                <button type="button" class="remove-match-col px-2 py-0.5 border border-black rounded bg-[#ff6b6b] text-white text-[10px] font-black cursor-pointer" data-col-idx="${idx}">✕</button>
                            </div>
                        </div>
                        <textarea rows="2" data-target-kind="col" data-target-idx="${idx}" class="match-cell-text neo-input w-full text-xs bg-white" placeholder="Teks pilihan kolom...">${escapeAttr(col.html)}</textarea>
                    </div>
                `;
            });
            editColsContainer.innerHTML = colsHtml;
        }

        function renderAll() {
            syncHiddenInputs();

            [btnModelList, btnModelTable].forEach(btn => {
                if (!btn) return;
                const active = btn.dataset.model === matchState.model;
                btn.classList.toggle('bg-[#0F172A]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('bg-white', !active);
                btn.classList.toggle('text-[#1f2d3d]', !active);
            });

            btnToggleEdit?.classList.toggle('hidden', matchState.editMode);
            btnDoneEdit?.classList.toggle('hidden', !matchState.editMode);
            interactiveView?.classList.toggle('hidden', matchState.editMode);
            editView?.classList.toggle('hidden', !matchState.editMode);

            if (matchState.editMode) {
                renderEditView();
            } else {
                linkerArea?.classList.toggle('hidden', matchState.model !== '1');
                tableViewArea?.classList.toggle('hidden', matchState.model !== '2');
                if (matchState.model === '1') {
                    if (hintText) hintText.textContent = 'Klik item di sebelah kiri lalu klik pasangannya di sebelah kanan untuk menarik garis kunci jawaban.';
                    renderLinkerView();
                } else {
                    if (hintText) hintText.textContent = 'Klik sel perpotongan baris dan kolom untuk menandai kunci jawaban yang benar.';
                    renderTableView();
                }
            }
        }

        function togglePair(rowKey, colKey) {
            if (matchState.type === '2') {
                const current = Array.isArray(matchState.pairs[rowKey]) ? matchState.pairs[rowKey] : [];
                matchState.pairs[rowKey] = (current.length === 1 && current[0] === colKey) ? [] : [colKey];
            } else {
                const current = Array.isArray(matchState.pairs[rowKey]) ? [...matchState.pairs[rowKey]] : [];
                const idx = current.indexOf(colKey);
                if (idx === -1) current.push(colKey);
                else current.splice(idx, 1);
                matchState.pairs[rowKey] = current;
            }
            isDirty = true;
            renderAll();
        }

        btnModelList?.addEventListener('click', () => { matchState.model = '1'; isDirty = true; renderAll(); });
        btnModelTable?.addEventListener('click', () => { matchState.model = '2'; isDirty = true; renderAll(); });
        matchTypeSelect?.addEventListener('change', () => {
            matchState.type = matchTypeSelect.value;
            enforceSinglePerRowIfNeeded();
            isDirty = true;
            renderAll();
        });
        btnToggleEdit?.addEventListener('click', () => { matchState.editMode = true; matchState.activeLeftKey = null; renderAll(); });
        btnDoneEdit?.addEventListener('click', () => { matchState.editMode = false; renderAll(); });

        leftListEl?.addEventListener('click', (e) => {
            const btn = e.target.closest('.match-left-item');
            if (!btn) return;
            const key = btn.dataset.leftKey;
            matchState.activeLeftKey = matchState.activeLeftKey === key ? null : key;
            renderLinkerView();
        });

        rightListEl?.addEventListener('click', (e) => {
            const btn = e.target.closest('.match-right-item');
            if (!btn || !matchState.activeLeftKey) return;
            togglePair(matchState.activeLeftKey, btn.dataset.rightKey);
        });

        matrixBody?.addEventListener('click', (e) => {
            const td = e.target.closest('td[data-cell-row][data-cell-col]');
            if (!td) return;
            togglePair(td.dataset.cellRow, td.dataset.cellCol);
        });

        addRowBtn?.addEventListener('click', () => {
            if (matchState.rows.length >= 20) { neoAlert('Maksimal 20 baris.'); return; }
            matchState.rows.push({ key: nextKey(matchState.rows, 'r'), html: '' });
            isDirty = true;
            renderAll();
        });

        addColBtn?.addEventListener('click', () => {
            if (matchState.cols.length >= 20) { neoAlert('Maksimal 20 kolom.'); return; }
            matchState.cols.push({ key: nextKey(matchState.cols, 'c'), html: '' });
            isDirty = true;
            renderAll();
        });

        matchRoot.addEventListener('input', (e) => {
            if (!e.target.classList.contains('match-cell-text')) return;
            const kind = e.target.dataset.targetKind;
            const idx = parseInt(e.target.dataset.targetIdx, 10);
            if (kind === 'row' && matchState.rows[idx]) matchState.rows[idx].html = e.target.value;
            if (kind === 'col' && matchState.cols[idx]) matchState.cols[idx].html = e.target.value;
            syncHiddenInputs();
            isDirty = true;
        });

        matchRoot.addEventListener('change', (e) => {
            if (!e.target.classList.contains('match-cell-img-input')) return;
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const kind = e.target.dataset.targetKind;
            const idx = parseInt(e.target.dataset.targetIdx, 10);
            const reader = new FileReader();
            reader.onload = function (ev) {
                const imgHtml = `<img src="${ev.target.result}" alt="Media" />`;
                if (kind === 'row' && matchState.rows[idx]) matchState.rows[idx].html = (matchState.rows[idx].html ? matchState.rows[idx].html + ' ' : '') + imgHtml;
                if (kind === 'col' && matchState.cols[idx]) matchState.cols[idx].html = (matchState.cols[idx].html ? matchState.cols[idx].html + ' ' : '') + imgHtml;
                isDirty = true;
                renderAll();
            };
            reader.readAsDataURL(file);
            e.target.value = '';
        });

        matchRoot.addEventListener('click', (e) => {
            const rmRow = e.target.closest('.remove-match-row');
            if (rmRow) {
                if (matchState.rows.length <= 2) { neoAlert('Minimal harus terdapat 2 baris.'); return; }
                const idx = parseInt(rmRow.dataset.rowIdx, 10);
                const removed = matchState.rows.splice(idx, 1)[0];
                if (removed) delete matchState.pairs[removed.key];
                isDirty = true;
                renderAll();
                return;
            }
            const rmCol = e.target.closest('.remove-match-col');
            if (rmCol) {
                if (matchState.cols.length <= 2) { neoAlert('Minimal harus terdapat 2 kolom.'); return; }
                const idx = parseInt(rmCol.dataset.colIdx, 10);
                const removed = matchState.cols.splice(idx, 1)[0];
                if (removed) {
                    Object.keys(matchState.pairs).forEach(rk => {
                        matchState.pairs[rk] = (matchState.pairs[rk] || []).filter(ck => ck !== removed.key);
                    });
                }
                isDirty = true;
                renderAll();
            }
        });

        window.addEventListener('resize', drawLinkerLines);
        renderAll();
    }
})();
</script>
@endpush
