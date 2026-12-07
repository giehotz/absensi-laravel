@props([
    'student',
    'setting' => null,
    'side' => 'both', // 'front', 'back', 'both'
    'orientation' => 'auto', // 'landscape', 'portrait', 'auto'
    'template' => null, // 'modern_landscape', 'lanyard_portrait', 'minimalist'
    'size' => 'standard', // 'standard', 'compact', 'print'
    'interactive' => false,
    'cardId' => null,
    'showCutGuides' => false,
])

@php
    $cardService = app(\App\Services\StudentCardService::class);
    $setting = $setting ?? $cardService->getSetting();

    if (empty($student->front_qr_data_uri) || empty($student->back_qr_data_uri)) {
        $student = $cardService->prepareStudent($student);
    }

    $uniqueId = $cardId ?? 'card_' . $student->id . '_' . \Illuminate\Support\Str::random(4);

    $schoolName = $setting->resolved_card_school_name;
    $cardTitle = $setting->resolved_card_title;
    $validityText = $setting->resolved_card_validity_text;
    $backInstructions = $setting->resolved_card_back_instructions;
    $themeColor = $setting->card_theme_color ?: '#047857';
    $cardLogoUrl = $setting->card_logo_url;

    $resolvedTemplate = $template ?: $setting->resolved_card_template;
    if (! in_array($resolvedTemplate, ['modern_landscape', 'lanyard_portrait', 'minimalist'], true)) {
        $resolvedTemplate = 'modern_landscape';
    }

    $resolvedOrientation = ($orientation && $orientation !== 'auto')
        ? $orientation
        : $setting->resolved_card_orientation;
    if ($resolvedTemplate === 'lanyard_portrait') {
        $resolvedOrientation = 'portrait';
    }
    $isPortrait = $resolvedOrientation === 'portrait';

    $rawWidth = (float) ($setting->card_width_cm ?: 8.56);
    $rawHeight = (float) ($setting->card_height_cm ?: 5.40);
    $longSideCm = max($rawWidth, $rawHeight);
    $shortSideCm = min($rawWidth, $rawHeight);

    $cardWidthCm = $isPortrait ? $shortSideCm : $longSideCm;
    $cardHeightCm = $isPortrait ? $longSideCm : $shortSideCm;

    $studentName = strtoupper($student->user?->name ?? 'NAMA SISWA');
    $genderLabel = match ($student->gender) {
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
        default => '-',
    };
    $ttl = trim(($student->birth_place ?? '') . ($student->birth_date ? ', ' . $student->birth_date->format('d-m-Y') : ''), ', ');
    $ttl = $ttl !== '' ? $ttl : '-';
    $address = ! empty($student->address) ? \Illuminate\Support\Str::limit($student->address, 52) : '-';
    $isMinimalist = $resolvedTemplate === 'minimalist';
    $cardBoxStyle = "width: {$cardWidthCm}cm; min-width: {$cardWidthCm}cm; height: {$cardHeightCm}cm; min-height: {$cardHeightCm}cm; max-width: 100%; box-sizing: border-box; border-radius: 3.18mm;";
@endphp

@once
<style>
    .cr80-card-side {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        position: relative;
    }
    .cr80-crop-mark {
        position: absolute;
        width: 3.5mm;
        height: 3.5mm;
        pointer-events: none;
        z-index: 20;
    }
    .cr80-crop-tl { top: -1px; left: -1px; border-top: 1.5px solid #475569; border-left: 1.5px solid #475569; }
    .cr80-crop-tr { top: -1px; right: -1px; border-top: 1.5px solid #475569; border-right: 1.5px solid #475569; }
    .cr80-crop-bl { bottom: -1px; left: -1px; border-bottom: 1.5px solid #475569; border-left: 1.5px solid #475569; }
    .cr80-crop-br { bottom: -1px; right: -1px; border-bottom: 1.5px solid #475569; border-right: 1.5px solid #475569; }

    @media print {
        .cr80-card-side {
            box-shadow: none !important;
            border-color: #cbd5e1 !important;
        }
    }
</style>
@endonce

<div class="student-card-wrapper inline-block text-slate-900 font-sans select-none max-w-full" id="{{ $uniqueId }}">
    @if($interactive)
        <div class="flex items-center justify-between gap-2 mb-2.5 print:hidden">
            <span class="text-[11px] font-bold text-slate-600 flex items-center gap-1.5 tabular-nums">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span data-card-size-label>{{ number_format($cardWidthCm, 2) }} × {{ number_format($cardHeightCm, 2) }} cm</span>
            </span>
            <div class="inline-flex p-0.5 bg-slate-100 border border-slate-300 rounded-lg">
                <button type="button"
                        onclick="setCardSide('{{ $uniqueId }}', 'front')"
                        id="{{ $uniqueId }}_tab_front"
                        class="px-2.5 py-0.5 text-xs font-bold rounded-md transition-all bg-white text-slate-900 shadow-xs cursor-pointer">
                    Depan
                </button>
                <button type="button"
                        onclick="setCardSide('{{ $uniqueId }}', 'back')"
                        id="{{ $uniqueId }}_tab_back"
                        class="px-2.5 py-0.5 text-xs font-bold rounded-md transition-all text-slate-600 hover:text-slate-900 cursor-pointer">
                    Belakang
                </button>
            </div>
        </div>
    @endif

    <div class="flex flex-wrap items-start justify-center gap-3.5 max-w-full">
        {{-- ===================================================================== --}}
        {{-- SISI DEPAN                                                            --}}
        {{-- ===================================================================== --}}
        @if($side === 'front' || $side === 'both' || $interactive)
            <div id="{{ $uniqueId }}_front"
                 data-card-box="{{ $isPortrait ? 'portrait' : 'landscape' }}"
                 class="student-card-side cr80-card-side card-front bg-white border border-slate-300 shadow-md overflow-hidden flex flex-col justify-between transition-all duration-200"
                 style="{{ $cardBoxStyle }}">
                @if($showCutGuides)
                    <span class="cr80-crop-mark cr80-crop-tl" aria-hidden="true"></span>
                    <span class="cr80-crop-mark cr80-crop-tr" aria-hidden="true"></span>
                    <span class="cr80-crop-mark cr80-crop-bl" aria-hidden="true"></span>
                    <span class="cr80-crop-mark cr80-crop-br" aria-hidden="true"></span>
                @endif

                @if($isPortrait)
                    {{-- PRESET B / PORTRAIT (54mm x 85.6mm) --}}
                    @if(! $isMinimalist)
                        {{-- Header Lanyard dengan Zona Aman Slot Punch di atas --}}
                        <div data-card-theme-gradient class="px-[3mm] pt-[4.5mm] pb-[2.5mm] text-white relative shrink-0"
                             style="background: linear-gradient(135deg, {{ $themeColor }}, {{ $themeColor }}dd);">
                            <div class="mx-auto w-[10mm] h-[1.6mm] rounded-full bg-white/30 mb-1.5" aria-hidden="true"></div>
                            <div class="grid @if($cardLogoUrl) grid-cols-[8.5mm_1fr] gap-[1.8mm] text-left @else grid-cols-1 justify-items-center text-center @endif items-center">
                                @if($cardLogoUrl)
                                    <img data-card-logo-img src="{{ $cardLogoUrl }}" alt="Logo" class="w-[8.5mm] h-[8.5mm] rounded-md bg-white p-0.5 object-contain shrink-0">
                                @endif
                                <div class="min-w-0 leading-tight">
                                    <div data-card-school-name class="font-heading font-extrabold text-[7.5pt] uppercase tracking-tight line-clamp-2">{{ $schoolName }}</div>
                                    <div data-card-title class="text-[5.8pt] font-bold uppercase tracking-widest opacity-90 truncate">{{ $cardTitle }}</div>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- Minimalist Portrait Header (Hemat Tinta) --}}
                        <div data-card-theme-border class="px-[3mm] pt-[4mm] pb-[2mm] border-b-2 bg-white shrink-0" style="border-color: {{ $themeColor }};">
                            <div class="grid @if($cardLogoUrl) grid-cols-[8.5mm_1fr] gap-[1.8mm] text-left @else grid-cols-1 justify-items-center text-center @endif items-center">
                                @if($cardLogoUrl)
                                    <img data-card-logo-img src="{{ $cardLogoUrl }}" alt="Logo" class="w-[8.5mm] h-[8.5mm] object-contain shrink-0">
                                @endif
                                <div class="min-w-0 leading-tight">
                                    <div data-card-school-name class="font-heading font-black text-[7.5pt] uppercase text-slate-900 line-clamp-2">{{ $schoolName }}</div>
                                    <div data-card-title data-card-theme-text class="text-[5.8pt] font-extrabold uppercase tracking-widest truncate" style="color: {{ $themeColor }};">{{ $cardTitle }}</div>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Body Portrait: Grid Terpusat --}}
                    <div class="px-[3mm] py-[2mm] flex-1 grid grid-cols-1 content-center justify-items-center gap-1.5 text-center min-h-0 overflow-hidden">
                        <div class="w-[22mm] h-[28mm] rounded-lg border border-slate-300 overflow-hidden bg-slate-100 shrink-0 shadow-xs">
                            @if($student->photo_url)
                                <img src="{{ $student->photo_url }}" alt="{{ $studentName }}" class="w-full h-full object-cover object-top">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-slate-400">
                                    <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                                    </svg>
                                    <span class="text-[5.5pt] font-bold uppercase tracking-wider mt-0.5">Foto 3×4</span>
                                </div>
                            @endif
                        </div>

                        <div class="w-full min-w-0 px-1">
                            <div class="font-heading font-black text-[8.5pt] leading-tight uppercase text-slate-900 line-clamp-2 break-words">
                                {{ $studentName }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-1 text-[6.3pt] font-mono tabular-nums">
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-bold text-slate-800">
                                NIS: {{ $student->nis ?? '-' }}
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-bold text-slate-800">
                                NISN: {{ $student->nisn ?? '-' }}
                            </span>
                        </div>

                        <div class="text-[6pt] text-slate-600 leading-snug grid grid-cols-1 gap-0.5 w-full min-w-0 px-1">
                            <div class="truncate">{{ $ttl }}</div>
                            <div class="font-semibold text-slate-700">{{ $genderLabel }}</div>
                        </div>
                    </div>

                    {{-- Footer Portrait --}}
                    <div data-card-validity
                         @if($isMinimalist) data-card-theme-border @else data-card-theme-bg @endif
                         class="px-[3mm] py-[1.5mm] text-center text-[5.8pt] font-bold uppercase tracking-wider shrink-0 truncate {{ $isMinimalist ? 'bg-slate-50 border-t text-slate-700' : 'text-white' }}"
                         style="{{ $isMinimalist ? 'border-color: ' . $themeColor . ';' : 'background-color: ' . $themeColor . ';' }}">
                        {{ $validityText }}
                    </div>
                @else
                    {{-- PRESET A / MINIMALIST LANDSCAPE (85.6mm x 54mm) --}}
                    @if($isMinimalist)
                        {{-- Pita Aksen Tipis Kiri (Hemat Tinta) --}}
                        <div data-card-theme-bg class="absolute inset-y-0 left-0 w-[2.5mm]" style="background-color: {{ $themeColor }};"></div>
                        <div class="pl-[5mm] pr-[3mm] pt-[2.2mm] pb-[1.5mm] border-b border-slate-200 grid @if($cardLogoUrl) grid-cols-[9.5mm_1fr_auto] @else grid-cols-[1fr_auto] @endif items-center gap-2 shrink-0">
                            @if($cardLogoUrl)
                                <img data-card-logo-img src="{{ $cardLogoUrl }}" alt="Logo" class="w-[9.5mm] h-[9.5mm] object-contain shrink-0">
                            @endif
                            <div class="min-w-0 leading-tight">
                                <div data-card-school-name class="font-heading font-black text-[8.5pt] uppercase text-slate-900 truncate">{{ $schoolName }}</div>
                                <div data-card-title data-card-theme-text class="text-[6.2pt] font-extrabold uppercase tracking-wider truncate" style="color: {{ $themeColor }};">{{ $cardTitle }}</div>
                            </div>
                            <span class="text-[5.5pt] font-mono font-bold px-1.5 py-0.5 rounded border border-slate-300 text-slate-700 uppercase shrink-0">RESMI</span>
                        </div>
                    @else
                        {{-- Modern Institutional Header Pita Warna (Grid 3 Kolom: Logo | Teks | Badge) --}}
                        <div data-card-theme-gradient class="px-[3mm] py-[1.8mm] text-white grid grid-cols-[10mm_1fr_auto] items-center gap-2 shrink-0 relative overflow-hidden"
                             style="background: linear-gradient(135deg, {{ $themeColor }}, {{ $themeColor }}dd);">
                            @if($cardLogoUrl)
                                <div class="w-[10mm] h-[10mm] rounded-md bg-white p-0.5 flex items-center justify-center shrink-0">
                                    <img data-card-logo-img src="{{ $cardLogoUrl }}" alt="Logo" class="w-full h-full object-contain">
                                </div>
                            @else
                                <div class="w-[10mm] h-[10mm] rounded-md bg-white/20 border border-white/40 flex items-center justify-center font-heading font-black text-[8pt] text-white shrink-0">
                                    ID
                                </div>
                            @endif
                            <div class="min-w-0 leading-tight">
                                <div data-card-school-name class="font-heading font-black text-[8.5pt] uppercase tracking-tight truncate text-white">{{ $schoolName }}</div>
                                <div data-card-title class="text-[6pt] font-bold uppercase tracking-widest text-white/90 truncate">{{ $cardTitle }}</div>
                            </div>
                            <span class="text-[5.5pt] font-mono font-bold bg-white/20 border border-white/40 text-white px-1.5 py-0.5 rounded uppercase shrink-0">
                                RESMI
                            </span>
                        </div>
                    @endif

                    {{-- Konten Utama Landscape: Grid 2 Kolom (Pasfoto 20mm | Biodata + QR Validasi) --}}
                    <div class="{{ $isMinimalist ? 'pl-[5mm] pr-[3mm]' : 'px-[3mm]' }} py-[2mm] flex-1 grid grid-cols-[20mm_1fr] gap-[2.5mm] items-start min-h-0 overflow-hidden">
                        {{-- Kolom 1: Pasfoto 3:4 (20mm x 26mm) --}}
                        <div class="w-[20mm] h-[26mm] rounded-md border border-slate-300 bg-slate-100 overflow-hidden shrink-0">
                            @if($student->photo_url)
                                <img src="{{ $student->photo_url }}" alt="{{ $studentName }}" class="w-full h-full object-cover object-top">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-slate-400">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                                    </svg>
                                    <span class="text-[5.2pt] font-bold uppercase mt-0.5">Foto 3×4</span>
                                </div>
                            @endif
                        </div>

                        {{-- Kolom 2: Sub-grid Atas (Nama+NIS+NISN | QR Validasi) + Biodata Lebar Penuh --}}
                        <div class="min-w-0 grid grid-cols-1 gap-1">
                            <div class="grid grid-cols-[1fr_16.5mm] gap-1.5 items-start">
                                <div class="min-w-0 grid grid-cols-1 gap-0.5">
                                    <div class="pb-0.5 border-b border-slate-200">
                                        <div class="font-heading font-black text-[8.2pt] leading-[1.15] uppercase text-slate-900 line-clamp-2 break-words">
                                            {{ $studentName }}
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-[26px_1fr] gap-x-1 gap-y-[1px] text-[6.1pt] leading-tight text-slate-700">
                                        <span class="font-semibold text-slate-500">NIS</span>
                                        <span class="font-mono font-bold text-slate-900 truncate tabular-nums">: {{ $student->nis ?? '-' }}</span>

                                        <span class="font-semibold text-slate-500">NISN</span>
                                        <span class="font-mono font-bold text-slate-900 truncate tabular-nums">: {{ $student->nisn ?? '-' }}</span>
                                    </div>
                                </div>

                                {{-- QR Validasi Depan dengan Quiet Zone 1.2mm --}}
                                <div class="flex flex-col items-center text-center shrink-0">
                                    <div class="bg-white p-[1.2mm] border border-slate-300 rounded">
                                        <img src="{{ $student->front_qr_data_uri }}"
                                             alt="QR Validasi"
                                             class="w-[13.5mm] h-[13.5mm] object-contain">
                                    </div>
                                    <span class="text-[4.5pt] font-mono font-bold text-slate-500 uppercase mt-0.5">VALIDASI</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-[30px_1fr] gap-x-1 gap-y-[1px] text-[6.1pt] leading-tight text-slate-700 min-w-0">
                                <span class="font-semibold text-slate-500">JK</span>
                                <span class="text-slate-900 truncate">: {{ $genderLabel }}</span>

                                <span class="font-semibold text-slate-500">TTL</span>
                                <span class="text-slate-900 leading-tight line-clamp-1">: {{ $ttl }}</span>

                                <span class="font-semibold text-slate-500">Alamat</span>
                                <span class="text-slate-900 line-clamp-2 break-words" title="{{ $student->address }}">: {{ $address }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Footer Strip --}}
                    <div data-card-theme-bottom-border class="{{ $isMinimalist ? 'pl-[5mm] pr-[3mm]' : 'px-[3mm]' }} py-[1.4mm] bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2 text-[5.8pt] shrink-0"
                         style="border-bottom: 2px solid {{ $themeColor }};">
                        <span data-card-validity class="font-bold uppercase tracking-wider text-slate-700 truncate">{{ $validityText }}</span>
                        <span data-card-school-name class="font-mono font-bold uppercase text-slate-500 truncate max-w-[30mm] shrink-0">{{ $schoolName }}</span>
                    </div>
                @endif
            </div>
        @endif

        {{-- ===================================================================== --}}
        {{-- SISI BELAKANG (FOKUS QR PRESENSI BESAR + QUIET ZONE >= 2.5mm)          --}}
        {{-- ===================================================================== --}}
        @if($side === 'back' || $side === 'both' || $interactive)
            <div id="{{ $uniqueId }}_back"
                 data-card-box="{{ $isPortrait ? 'portrait' : 'landscape' }}"
                 class="student-card-side cr80-card-side card-back bg-white border border-slate-300 shadow-md overflow-hidden flex flex-col justify-between transition-all duration-200 {{ $interactive ? 'hidden' : '' }}"
                 style="{{ $cardBoxStyle }}">
                @if($showCutGuides)
                    <span class="cr80-crop-mark cr80-crop-tl" aria-hidden="true"></span>
                    <span class="cr80-crop-mark cr80-crop-tr" aria-hidden="true"></span>
                    <span class="cr80-crop-mark cr80-crop-bl" aria-hidden="true"></span>
                    <span class="cr80-crop-mark cr80-crop-br" aria-hidden="true"></span>
                @endif

                @if($isPortrait)
                    {{-- Sisi Belakang Portrait: QR Ekstra Besar 34mm --}}
                    <div class="p-[3mm] flex flex-col items-center justify-between text-center h-full">
                        <div class="w-full pt-[2mm]">
                            <div class="font-heading font-black text-[8pt] uppercase text-slate-900 truncate">{{ $studentName }}</div>
                            <div class="text-[6.5pt] font-mono font-bold text-slate-600 tabular-nums">NIS: {{ $student->nis ?? '-' }}</div>
                        </div>

                        <div class="my-auto flex flex-col items-center">
                            <div class="bg-white p-[3mm] border border-slate-300 rounded-lg">
                                <img src="{{ $student->back_qr_data_uri }}"
                                     alt="QR Presensi Masuk"
                                     class="w-[33mm] h-[33mm] object-contain">
                            </div>
                            <div data-card-theme-text class="mt-1 text-[6pt] font-black uppercase tracking-widest" style="color: {{ $themeColor }};">
                                SCAN PRESENSI
                            </div>
                            <div data-card-token-box class="mt-0.5 px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[6.5pt] font-mono font-bold text-slate-800 tabular-nums {{ $setting->card_show_back_token ? '' : 'hidden' }}">
                                {{ $student->qr_code_identifier }}
                            </div>
                        </div>

                        <div class="w-full border-t border-slate-200 pt-1.5 space-y-1">
                            <p data-card-instructions class="text-[5.8pt] leading-tight text-slate-600 line-clamp-2">{{ $backInstructions }}</p>
                            <div data-card-signature-box class="text-[5.5pt] text-slate-700 leading-tight {{ ($setting->card_show_signature && ! empty($setting->card_principal_name)) ? '' : 'hidden' }}">
                                <span data-card-principal-name class="font-bold underline">{{ $setting->card_principal_name ?: '-' }}</span>
                                <span data-card-principal-nip class="font-mono {{ ! empty($setting->card_principal_nip) ? '' : 'hidden' }}"> · NIP {{ $setting->card_principal_nip }}</span>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- Sisi Belakang Landscape: Grid 2 Kolom (QR 35.5mm | Petunjuk & TTD) --}}
                    <div data-card-theme-top-border class="p-[3mm] grid grid-cols-[35.5mm_1fr] gap-[3mm] items-center h-full overflow-hidden"
                         style="border-top: 2.5px solid {{ $themeColor }};">
                        {{-- Kolom 1: Kotak Putih QR Besar + Quiet Zone 2.5mm --}}
                        <div class="flex flex-col items-center justify-center shrink-0">
                            <div class="bg-white p-[2.5mm] border border-slate-300 rounded-lg">
                                <img src="{{ $student->back_qr_data_uri }}"
                                     alt="QR Presensi Masuk"
                                     class="w-[29mm] h-[29mm] object-contain">
                            </div>
                            <span data-card-theme-text class="text-[5.8pt] font-black uppercase tracking-widest mt-1" style="color: {{ $themeColor }};">
                                SCAN PRESENSI
                            </span>
                            <span data-card-token-box class="mt-0.5 px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded text-[6pt] font-mono font-bold text-slate-800 tabular-nums {{ $setting->card_show_back_token ? '' : 'hidden' }}">
                                {{ $student->qr_code_identifier }}
                            </span>
                        </div>

                        {{-- Kolom 2: Identitas, Instruksi, & Tanda Tangan --}}
                        <div class="min-w-0 h-full grid grid-rows-[1fr_auto] gap-1">
                            <div class="min-w-0">
                                <div class="font-heading font-black text-[8pt] uppercase text-slate-900 truncate border-b border-slate-200 pb-0.5">
                                    {{ $studentName }}
                                </div>
                                <div class="text-[6.5pt] font-mono font-bold text-slate-600 mt-0.5 tabular-nums">
                                    NIS: {{ $student->nis ?? '-' }}
                                </div>
                                <div data-card-instructions class="mt-1.5 bg-slate-50 border border-slate-200 rounded p-1.5 text-[6.2pt] leading-snug text-slate-700 line-clamp-3">
                                    {{ $backInstructions }}
                                </div>
                            </div>

                            <div data-card-signature-box class="text-[6pt] leading-tight text-right pt-1 {{ ($setting->card_show_signature && ! empty($setting->card_principal_name)) ? '' : 'hidden' }}">
                                <div class="text-slate-600">Kepala Madrasah</div>
                                @if($setting->card_signature_url)
                                    <div class="h-[6mm] flex justify-end items-center my-0.5">
                                        <img data-card-signature-img src="{{ $setting->card_signature_url }}" alt="TTD" class="h-full object-contain">
                                    </div>
                                @else
                                    <div class="h-[3.5mm]"></div>
                                @endif
                                <div data-card-principal-name class="font-bold underline text-slate-900">{{ $setting->card_principal_name ?: '-' }}</div>
                                <div data-card-principal-nip class="text-[5.2pt] font-mono text-slate-600 {{ ! empty($setting->card_principal_nip) ? '' : 'hidden' }}">NIP. {{ $setting->card_principal_nip }}</div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

@pushOnce('scripts')
<script>
    function setCardSide(cardId, side) {
        const front = document.getElementById(cardId + '_front');
        const back = document.getElementById(cardId + '_back');
        const tabFront = document.getElementById(cardId + '_tab_front');
        const tabBack = document.getElementById(cardId + '_tab_back');

        if (!front && !back) return;

        if (side === 'both') {
            if (front) front.classList.remove('hidden');
            if (back) back.classList.remove('hidden');
            if (tabFront) {
                tabFront.classList.remove('bg-white', 'text-slate-900', 'shadow-xs');
                tabFront.classList.add('text-slate-600');
            }
            if (tabBack) {
                tabBack.classList.remove('bg-white', 'text-slate-900', 'shadow-xs');
                tabBack.classList.add('text-slate-600');
            }
            return;
        }

        if (side === 'front') {
            if (front) front.classList.remove('hidden');
            if (back) back.classList.add('hidden');
            if (tabFront && tabBack) {
                tabFront.classList.add('bg-white', 'text-slate-900', 'shadow-xs');
                tabFront.classList.remove('text-slate-600');
                tabBack.classList.remove('bg-white', 'text-slate-900', 'shadow-xs');
                tabBack.classList.add('text-slate-600');
            }
        } else {
            if (front) front.classList.add('hidden');
            if (back) back.classList.remove('hidden');
            if (tabFront && tabBack) {
                tabBack.classList.add('bg-white', 'text-slate-900', 'shadow-xs');
                tabBack.classList.remove('text-slate-600');
                tabFront.classList.remove('bg-white', 'text-slate-900', 'shadow-xs');
                tabFront.classList.add('text-slate-600');
            }
        }
    }

    function toggleCardFlip(cardId) {
        const front = document.getElementById(cardId + '_front');
        if (!front) return;
        setCardSide(cardId, front.classList.contains('hidden') ? 'front' : 'back');
    }
</script>
@endPushOnce
