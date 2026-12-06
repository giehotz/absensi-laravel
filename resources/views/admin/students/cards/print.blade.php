@php
    $mode = $printMode ?? 'both';
    $isPortrait = $setting->resolved_card_orientation === 'portrait';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Siswa (Format A4) - {{ $setting->school_name ?? 'Absensi Siswa' }}</title>
    @vite(['resources/css/app.css'])

    <style>
        body {
            background-color: #F0F3F8;
            background-image: radial-gradient(#CBD5E1 1.5px, transparent 1.5px);
            background-size: 24px 24px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .a4-sheet {
            page-break-after: always;
            break-after: page;
        }
        .a4-sheet:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        .student-card-side {
            box-sizing: border-box;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .fold-crease {
            border-left: 1.5px dashed #64748b;
            height: {{ $isPortrait ? max((float) $setting->card_width_cm, (float) $setting->card_height_cm) : min((float) $setting->card_width_cm, (float) $setting->card_height_cm) }}cm;
            margin: 0 2mm;
        }

        .hide-crop-marks .cr80-crop-mark {
            display: none !important;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 6mm;
            }

            body {
                background-color: #ffffff !important;
                background-image: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .print\:hidden {
                display: none !important;
            }

            .a4-sheet {
                padding: 0 !important;
                margin: 0 !important;
                box-shadow: none !important;
                border: none !important;
                max-width: 100% !important;
            }

            .student-card-side {
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="min-h-screen text-slate-900 antialiased p-4 sm:p-6">

    <!-- Top Action Bar -->
    <div class="max-w-5xl mx-auto mb-6 bg-white border-2 border-black p-4 rounded-xl shadow-[4px_4px_0px_#000] flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="font-heading font-black text-lg text-black flex items-center gap-2">
                <span>🖨️</span> Pratinjau Cetak A4 ({{ count($students) }} Kartu)
            </h1>
            <p class="text-xs text-slate-600 mt-0.5">
                @if($mode === 'both')
                    Mode <strong>Lipat Berdampingan</strong> (4 pasang/halaman) — potong sekeliling pasangan, lipat di garis tengah, lalu laminating.
                @elseif($mode === 'back')
                    Mode <strong>Belakang Saja (Mirror Duplex)</strong> (8 kartu/halaman) — urutan kiri-kanan dibalik otomatis agar presisi saat kertas dibalik.
                @else
                    Mode <strong>Depan Saja</strong> (8 kartu/halaman) — grid 2 × 4 presisi standar CR80.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form id="switchModeForm" method="POST" action="{{ route('admin.students.cards.print') }}" class="flex items-center gap-1.5">
                @csrf
                @foreach($students as $st)
                    <input type="hidden" name="student_ids[]" value="{{ $st->id }}">
                @endforeach
                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Mode:</span>
                <select id="printSideSelector" name="print_mode" onchange="this.form.submit()" class="neo-input px-2.5 py-1.5 text-xs font-bold bg-slate-50 focus:bg-white cursor-pointer border-2 border-black rounded-lg">
                    <option value="both" @selected($mode === 'both')>Lipat Berdampingan (Depan + Belakang)</option>
                    <option value="front" @selected($mode === 'front')>Depan Saja (Grid 2×4)</option>
                    <option value="back" @selected($mode === 'back')>Belakang Saja (Mirror Duplex 2×4)</option>
                </select>
            </form>

            <button type="button"
                    onclick="toggleCutGuides()"
                    id="cutGuidesBtn"
                    class="neo-btn bg-[#FFD43B] text-black px-2.5 py-1.5 text-xs font-black border-2 border-black rounded-lg cursor-pointer"
                    title="Tampilkan / sembunyikan crop marks sudut">
                ✂️ Crop Marks
            </button>

            <button type="button" onclick="window.close()" class="neo-btn bg-white hover:bg-slate-100 text-black px-3.5 py-1.5 text-xs font-bold border-2 border-black rounded-lg cursor-pointer">
                Tutup
            </button>
            <button type="button" onclick="window.print()" class="neo-btn bg-[#20C997] hover:bg-[#1bb386] text-black px-4 py-1.5 text-xs font-black border-2 border-black rounded-lg cursor-pointer">
                🖨️ Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Lembar Kerja A4 -->
    <div id="printCardsContainer" class="space-y-6 print:space-y-0">
        @if($mode === 'both')
            @foreach($students->chunk(4) as $pageStudents)
                <section class="a4-sheet max-w-[210mm] mx-auto bg-white p-4 rounded-xl shadow-[4px_4px_0px_#000] border-2 border-black space-y-4">
                    @foreach($pageStudents as $student)
                        <div class="flex items-center justify-center">
                            <x-student-card :student="$student" :setting="$setting" side="front" orientation="auto" size="print" :showCutGuides="true" :cardId="'print_f_' . $student->id" />
                            <div class="fold-crease" aria-hidden="true"></div>
                            <x-student-card :student="$student" :setting="$setting" side="back" orientation="auto" size="print" :showCutGuides="true" :cardId="'print_b_' . $student->id" />
                        </div>
                    @endforeach
                </section>
            @endforeach
        @elseif($mode === 'back')
            @foreach($students->chunk(8) as $pageStudents)
                <section class="a4-sheet max-w-[210mm] mx-auto bg-white p-4 rounded-xl shadow-[4px_4px_0px_#000] border-2 border-black">
                    <div class="space-y-3">
                        @foreach($pageStudents->chunk(2) as $rowStudents)
                            @php
                                $rowItems = $rowStudents->values();
                                $mirroredRow = $rowItems->count() === 2 ? collect([$rowItems[1], $rowItems[0]]) : $rowItems;
                            @endphp
                            <div class="grid grid-cols-2 justify-items-center gap-3">
                                @if($rowItems->count() === 1)
                                    <div></div>
                                @endif
                                @foreach($mirroredRow as $student)
                                    <x-student-card :student="$student" :setting="$setting" side="back" orientation="auto" size="print" :showCutGuides="true" :cardId="'print_mb_' . $student->id" />
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        @else
            @foreach($students->chunk(8) as $pageStudents)
                <section class="a4-sheet max-w-[210mm] mx-auto bg-white p-4 rounded-xl shadow-[4px_4px_0px_#000] border-2 border-black">
                    <div class="grid grid-cols-2 justify-items-center gap-3">
                        @foreach($pageStudents as $student)
                            <x-student-card :student="$student" :setting="$setting" side="front" orientation="auto" size="print" :showCutGuides="true" :cardId="'print_sf_' . $student->id" />
                        @endforeach
                    </div>
                </section>
            @endforeach
        @endif
    </div>

    <script>
        let cutGuidesActive = true;
        function toggleCutGuides() {
            cutGuidesActive = !cutGuidesActive;
            const container = document.getElementById('printCardsContainer');
            const btn = document.getElementById('cutGuidesBtn');
            if (!container || !btn) return;

            container.classList.toggle('hide-crop-marks', !cutGuidesActive);
            btn.classList.toggle('bg-[#FFD43B]', cutGuidesActive);
            btn.classList.toggle('bg-white', !cutGuidesActive);
        }
    </script>
</body>
</html>
